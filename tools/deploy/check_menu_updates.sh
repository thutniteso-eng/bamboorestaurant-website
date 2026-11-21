#!/usr/bin/env bash
#
# tools/deploy/check_menu_updates.sh
# 30-minute automated cron check:
# 1. Compares live API ETags with last built/recorded ETags.
# 2. If ETags changed, triggers workflow_dispatch on 'main' via GitHub API using fine-grained token.
# 3. Also runs 'deploy_site.sh production latest-main' so any newly green build is deployed automatically.
#
# Location on server: /home/bamboore/_deploy/check_menu_updates.sh
# Mode: 700
#

set -euo pipefail

DEPLOY_DIR="/home/bamboore/_deploy"
LOCK_FILE="${DEPLOY_DIR}/.check_updates.lock"
DISPATCH_TOKEN_FILE="${DEPLOY_DIR}/.github_dispatch_token"
LAST_ETAGS_FILE="${DEPLOY_DIR}/.last_checked_etags"
DEPLOY_SCRIPT="${DEPLOY_DIR}/deploy_site.sh"
REPO="thutniteso-eng/bamboorestaurant-website"
WORKFLOW_FILE="site.yml"

exec 201>"$LOCK_FILE"
if ! flock -n 201; then
    exit 0
fi

echo "================================================================================"
echo " BAMBOO RESTAURANT - AUTO PUBLISH & MENU UPDATE CHECK"
echo " Date & Time: $(date -u '+%Y-%m-%d %H:%M:%S UTC')"
echo "================================================================================"

# 1. Check if there is a newer green build on main ready to deploy
if [ -x "$DEPLOY_SCRIPT" ]; then
    echo "Checking for newly verified main builds to deploy..."
    "$DEPLOY_SCRIPT" production latest-main || true
fi

# 2. Check for content updates via ETags
echo "Checking API content ETags..."
CURRENT_MENU_ETAG=$(curl -s -k -I "https://bamboorestaurant.vn/api/public/v1/menu?lang=en" | awk -F': ' '/[eE][tT]ag/ {print $2}' | tr -d '\r\n"' || echo "")
CURRENT_SITE_ETAG=$(curl -s -k -I "https://bamboorestaurant.vn/api/public/v1/site" | awk -F': ' '/[eE][tT]ag/ {print $2}' | tr -d '\r\n"' || echo "")

if [ -z "$CURRENT_MENU_ETAG" ] || [ -z "$CURRENT_SITE_ETAG" ]; then
    echo "Warning: Could not fetch API ETags from production. Skipping ETag check."
    exit 0
fi

LAST_MENU_ETAG=""
LAST_SITE_ETAG=""
if [ -f "$LAST_ETAGS_FILE" ]; then
    LAST_MENU_ETAG=$(head -n 1 "$LAST_ETAGS_FILE" | cut -f1 || echo "")
    LAST_SITE_ETAG=$(head -n 1 "$LAST_ETAGS_FILE" | cut -f2 || echo "")
elif [ -f "/home/bamboore/public_html/site/build-meta.json" ]; then
    LAST_MENU_ETAG=$(python3 -c "import json; print(json.load(open('/home/bamboore/public_html/site/build-meta.json')).get('menu_etag', '').strip('\"'))" 2>/dev/null || echo "")
    LAST_SITE_ETAG=$(python3 -c "import json; print(json.load(open('/home/bamboore/public_html/site/build-meta.json')).get('site_etag', '').strip('\"'))" 2>/dev/null || echo "")
fi

if [ -z "$LAST_MENU_ETAG" ] && [ -z "$LAST_SITE_ETAG" ]; then
    printf "%s\t%s\n" "$CURRENT_MENU_ETAG" "$CURRENT_SITE_ETAG" > "$LAST_ETAGS_FILE"
    echo "Initialized baseline ETags: menu=${CURRENT_MENU_ETAG}, site=${CURRENT_SITE_ETAG}"
    exit 0
fi

if [ "$CURRENT_MENU_ETAG" = "$LAST_MENU_ETAG" ] && [ "$CURRENT_SITE_ETAG" = "$LAST_SITE_ETAG" ]; then
    echo "ETags unchanged. No rebuild needed."
    exit 0
fi

echo "Detected API content change!"
echo "  Menu ETag: ${LAST_MENU_ETAG} -> ${CURRENT_MENU_ETAG}"
echo "  Site ETag: ${LAST_SITE_ETAG} -> ${CURRENT_SITE_ETAG}"

if [ ! -f "$DISPATCH_TOKEN_FILE" ]; then
    echo "Notice: Menu/site changed, but dispatch token file '${DISPATCH_TOKEN_FILE}' not found."
    echo "The owner must create a fine-grained token with 'Actions: Read and write' and save it to '${DISPATCH_TOKEN_FILE}'."
    exit 0
fi

DISPATCH_TOKEN=$(head -n 1 "$DISPATCH_TOKEN_FILE" | tr -d '\r\n[:space:]')
if [ -z "$DISPATCH_TOKEN" ]; then
    echo "Notice: '${DISPATCH_TOKEN_FILE}' is empty."
    exit 0
fi

echo "Dispatching GitHub Actions workflow on 'main'..."
umask 077
DISPATCH_HDR=$(mktemp "${DEPLOY_DIR}/.disp_hdr_XXXXXX")
cleanup_disp() { rm -f "$DISPATCH_HDR"; }
trap cleanup_disp EXIT
printf 'Authorization: Bearer %s\nAccept: application/vnd.github+json\nUser-Agent: Bamboo-Auto-Publish\n' "$DISPATCH_TOKEN" > "$DISPATCH_HDR"
unset DISPATCH_TOKEN

HTTP_STATUS=$(curl -s -o /dev/null -w "%{http_code}" -X POST \
    -H @"$DISPATCH_HDR" \
    "https://api.github.com/repos/${REPO}/actions/workflows/${WORKFLOW_FILE}/dispatches" \
    -d '{"ref": "main"}' || echo "000")

if [ "$HTTP_STATUS" = "204" ]; then
    echo "Workflow dispatch triggered successfully (HTTP 204)."
    printf "%s\t%s\n" "$CURRENT_MENU_ETAG" "$CURRENT_SITE_ETAG" > "$LAST_ETAGS_FILE"
else
    echo "Error: Failed to dispatch workflow (HTTP ${HTTP_STATUS}). Token may lack permission or be invalid."
fi
