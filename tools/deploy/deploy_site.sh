#!/usr/bin/env bash
#
# tools/deploy/deploy_site.sh
# Deployment script for static site (AG-009 PR 6 / AG-014 Phase B)
# Location on server: /home/bamboore/_deploy/deploy_site.sh
# Mode: 700
#
# Usage:
#   ./deploy_site.sh <preview|production> <commit_sha|latest-main> [--dry-run]
#   ./deploy_site.sh rollback <preview|production>
#

set -euo pipefail

ACTION="${1:-}"

if [ -z "$ACTION" ]; then
    echo "Usage: $0 <preview|production> <commit_sha|latest-main> [--dry-run]"
    echo "       $0 rollback <preview|production>"
    exit 1
fi

REPO="thutniteso-eng/bamboorestaurant-website"
DEPLOY_DIR="/home/bamboore/_deploy"
TOKEN_FILE="${DEPLOY_DIR}/.github_token"
LOCK_FILE="${DEPLOY_DIR}/.site_deploy.lock"
PREVIEW_AUTH_FILE="${DEPLOY_DIR}/.preview_auth"
MIN_FREE_MB=150

# ------------------------------------------------------------------------------
# 1. CONCURRENCY LOCK (flock)
# ------------------------------------------------------------------------------
exec 200>"$LOCK_FILE"
if ! flock -n 200; then
    echo "FATAL: Another deployment is currently in progress (lock held on $LOCK_FILE). Aborting."
    exit 1
fi

# ------------------------------------------------------------------------------
# 2. DISK GUARD CHECK (min 150 MB free)
# ------------------------------------------------------------------------------
check_disk_space() {
    local free_mb=""
    if command -v uapi >/dev/null 2>&1; then
        local quota_info
        quota_info=$(uapi Quota get_local_quota_info 2>/dev/null || true)
        local byte_limit bytes_used
        byte_limit=$(echo "$quota_info" | awk '/byte_limit:/ {print $2}' | tr -cd '0-9')
        bytes_used=$(echo "$quota_info" | awk '/bytes_used:/ {print $2}' | tr -cd '0-9')
        if [ -n "$byte_limit" ] && [ -n "$bytes_used" ] && [ "$byte_limit" -gt 0 ] 2>/dev/null; then
            local free_bytes=$((byte_limit - bytes_used))
            free_mb=$((free_bytes / 1024 / 1024))
        fi
    fi
    if [ -z "$free_mb" ]; then
        free_mb=$(df -m /home/bamboore 2>/dev/null | awk 'NR==2 {print $4}')
    fi

    echo "$free_mb"
}

# ------------------------------------------------------------------------------
# ROLLBACK SUBCOMMAND
# ------------------------------------------------------------------------------
if [ "$ACTION" = "rollback" ]; then
    TARGET="${2:-}"
    if [ "$TARGET" != "preview" ] && [ "$TARGET" != "production" ]; then
        echo "ERROR: Invalid rollback target '$TARGET'. Must be 'preview' or 'production'."
        exit 1
    fi

    RELEASES_DIR="/home/bamboore/site_releases/${TARGET}"
    if [ "$TARGET" = "production" ]; then
        DOCROOT="/home/bamboore/public_html/site"
    else
        DOCROOT="/home/bamboore/preview.bamboorestaurant.vn"
    fi
    MARKER_FILE="/home/bamboore/.deployed_site_${TARGET}"

    # Find previous release (second newest)
    PREV_RELEASE=$(ls -dt "${RELEASES_DIR}"/*/ 2>/dev/null | sed -n '2p' || true)
    if [ -z "$PREV_RELEASE" ] || [ ! -d "$PREV_RELEASE" ]; then
        echo "ERROR: No previous release found in ${RELEASES_DIR} to roll back to."
        exit 1
    fi

    PREV_SHA=$(basename "$PREV_RELEASE")
    echo "=== ROLLING BACK ${TARGET} TO PREVIOUS RELEASE: ${PREV_SHA} ==="

    if command -v rsync >/dev/null 2>&1; then
        rsync -a --delete \
              --exclude='.htaccess' \
              --exclude='.htpasswd' \
              "${PREV_RELEASE}/" "${DOCROOT}/"
    else
        find "${DOCROOT}" -mindepth 1 -maxdepth 1 ! -name '.ht*' -exec rm -rf {} +
        cp -a "${PREV_RELEASE}/." "${DOCROOT}/"
    fi
    echo "$PREV_SHA" > "$MARKER_FILE"

    echo "Rollback to ${PREV_SHA} successful."
    exit 0
fi

# ------------------------------------------------------------------------------
# DEPLOYMENT
# ------------------------------------------------------------------------------
TARGET="$ACTION"
COMMIT_SHA="${2:-}"
DRY_RUN="${3:-}"

if [ "$TARGET" != "preview" ] && [ "$TARGET" != "production" ]; then
    echo "ERROR: Invalid target '$TARGET'. Must be 'preview' or 'production'."
    exit 1
fi

if [ "$COMMIT_SHA" = "latest-main" ]; then
    if [ "$TARGET" != "production" ]; then
        echo "ERROR: 'latest-main' is only valid for target 'production'."
        exit 1
    fi
elif ! [[ "$COMMIT_SHA" =~ ^[0-9a-f]{40}$ ]]; then
    echo "ERROR: commit SHA must be the full 40-character hex SHA or 'latest-main'."
    echo "Usage: $0 <preview|production> <commit_sha|latest-main> [--dry-run]"
    exit 1
fi

IS_DRY_RUN=0
if [ "$DRY_RUN" = "--dry-run" ]; then
    IS_DRY_RUN=1
    echo "=== RUNNING IN DRY-RUN MODE (No changes will be applied) ==="
fi

if [ "$TARGET" = "production" ]; then
    DOCROOT="/home/bamboore/public_html/site"
    SITE_URL="https://bamboorestaurant.vn"
    REQUIRED_BRANCH="main"
else
    DOCROOT="/home/bamboore/preview.bamboorestaurant.vn"
    SITE_URL="https://preview.bamboorestaurant.vn"
    REQUIRED_BRANCH="staging"
fi

RELEASES_DIR="/home/bamboore/site_releases/${TARGET}"
MARKER_FILE="/home/bamboore/.deployed_site_${TARGET}"

# Disk check
FREE_MB=$(check_disk_space)
if [ "$FREE_MB" -lt "$MIN_FREE_MB" ]; then
    echo "FATAL: Insufficient disk space (${FREE_MB} MB < ${MIN_FREE_MB} MB). Deployment aborted."
    exit 1
fi

# Token check
if [ ! -f "$TOKEN_FILE" ]; then
    echo "FATAL: GitHub token file not found at '$TOKEN_FILE'."
    exit 1
fi

TOKEN=$(head -n 1 "$TOKEN_FILE" | tr -d '\r\n[:space:]')
if [ -z "$TOKEN" ]; then
    echo "FATAL: GitHub token file is empty."
    exit 1
fi
# Keep secrets out of the process list: curl reads headers / credentials from 0600 temp files.
umask 077
HDR_FILE=$(mktemp "${DEPLOY_DIR}/.gh_hdr_XXXXXX")
NETRC_FILE=$(mktemp "${DEPLOY_DIR}/.netrc_XXXXXX")
TMP_ZIP=""
cleanup() { rm -f "$HDR_FILE" "$NETRC_FILE" ${TMP_ZIP:+"$TMP_ZIP"}; }
trap cleanup EXIT
printf 'Authorization: Bearer %s\nAccept: application/vnd.github+json\nUser-Agent: Bamboo-Deploy-Site\n' "$TOKEN" > "$HDR_FILE"
unset TOKEN
umask 022   # back to normal so the published files stay readable by the web server

# Resolve artifact
if [ "$COMMIT_SHA" = "latest-main" ]; then
    echo "Resolving latest successful artifact from 'main' branch..."
    API_URL="https://api.github.com/repos/${REPO}/actions/artifacts?per_page=50"
    RESP=$(curl -s -f -H @"$HDR_FILE" "$API_URL" || true)

    if [ -z "$RESP" ]; then
        echo "FATAL: Failed to query GitHub Actions API or token lacks 'Actions: read' permission."
        exit 1
    fi

    ARTIFACT_INFO=$(echo "$RESP" | python3 -c '
import sys, json
try:
    d = json.load(sys.stdin)
    arts = d.get("artifacts", [])
    for a in arts:
        name = a.get("name", "")
        if name.startswith("site-dist-") and not a.get("expired", False):
            wf = a.get("workflow_run") or {}
            branch = str(wf.get("head_branch", ""))
            if branch == "main":
                art_id = str(a.get("id", ""))
                sha = str(wf.get("head_sha", "")) or name.replace("site-dist-", "")
                print(f"{art_id}\t{branch}\t{sha}")
                break
except Exception:
    pass
' 2>/dev/null || true)

    ARTIFACT_ID=$(echo "$ARTIFACT_INFO" | cut -f1)
    WORKFLOW_BRANCH=$(echo "$ARTIFACT_INFO" | cut -f2)
    WORKFLOW_SHA=$(echo "$ARTIFACT_INFO" | cut -f3)

    if [ -z "$ARTIFACT_ID" ] || [ -z "$WORKFLOW_SHA" ]; then
        echo "FATAL: No valid 'site-dist-*' artifact found from 'main' branch."
        exit 1
    fi

    COMMIT_SHA="$WORKFLOW_SHA"
    ARTIFACT_NAME="site-dist-${COMMIT_SHA}"
    RELEASE_PATH="${RELEASES_DIR}/${COMMIT_SHA}"
    echo "Resolved latest-main: artifact ID ${ARTIFACT_ID}, commit ${COMMIT_SHA}"

    CURRENT_DEPLOYED=$(tr -d '\r\n[:space:]' < "$MARKER_FILE" 2>/dev/null || echo "")
    if [ "$CURRENT_DEPLOYED" = "$COMMIT_SHA" ]; then
        echo "Notice: Target environment ${TARGET} is already at latest commit ${COMMIT_SHA}. Nothing to deploy."
        exit 0
    fi
else
    ARTIFACT_NAME="site-dist-${COMMIT_SHA}"
    RELEASE_PATH="${RELEASES_DIR}/${COMMIT_SHA}"
    LOCAL_ZIP="${DEPLOY_DIR}/${ARTIFACT_NAME}.zip"

    if [ -f "$LOCAL_ZIP" ]; then
        echo "Found pre-staged local artifact: ${LOCAL_ZIP}"
        ARTIFACT_ID="local"
        WORKFLOW_BRANCH="${REQUIRED_BRANCH}"
        WORKFLOW_SHA="${COMMIT_SHA}"
    else
        echo "Querying GitHub Actions API for artifact matching '${ARTIFACT_NAME}'..."

        API_URL="https://api.github.com/repos/${REPO}/actions/artifacts?name=${ARTIFACT_NAME}&per_page=10"
        RESP=$(curl -s -f -H @"$HDR_FILE" "$API_URL" || true)

        if [ -z "$RESP" ]; then
            echo "FATAL: Failed to query GitHub Actions API or token lacks 'Actions: read' permission."
            echo "Please ensure the token on '${REPO}' has 'Actions: Read-only' repository permission."
            exit 1
        fi

        ARTIFACT_INFO=$(echo "$RESP" | python3 -c '
import sys, json
try:
    d = json.load(sys.stdin)
    arts = d.get("artifacts", [])
    target = "site-dist-'"${COMMIT_SHA}"'"
    for a in arts:
        name = a.get("name", "")
        if name == target and not a.get("expired", False):
            wf = a.get("workflow_run") or {}
            art_id = str(a.get("id", ""))
            branch = str(wf.get("head_branch", ""))
            sha = str(wf.get("head_sha", ""))
            print(f"{art_id}\t{branch}\t{sha}")
            break
except Exception:
    pass
' 2>/dev/null || true)

        ARTIFACT_ID=$(echo "$ARTIFACT_INFO" | cut -f1)
        WORKFLOW_BRANCH=$(echo "$ARTIFACT_INFO" | cut -f2)
        WORKFLOW_SHA=$(echo "$ARTIFACT_INFO" | cut -f3)

        if [ -z "$ARTIFACT_ID" ]; then
            echo "FATAL: Artifact matching '${ARTIFACT_NAME}' not found in GitHub Actions for repository '${REPO}'."
            echo "Verify that the GitHub Actions workflow for commit ${COMMIT_SHA} has completed successfully."
            exit 1
        fi
    fi
fi

echo "================================================================================"
echo " BAMBOO RESTAURANT - STATIC SITE DEPLOYMENT"
echo " Target Environment: ${TARGET} (${DOCROOT})"
echo " Required Branch:    ${REQUIRED_BRANCH}"
echo " Target Commit SHA:  ${COMMIT_SHA}"
echo " Found Artifact ID:  ${ARTIFACT_ID} (${ARTIFACT_NAME})"
echo " Workflow Branch:    ${WORKFLOW_BRANCH}"
echo " Free Disk Space:    ${FREE_MB} MB"
echo " Date & Time:        $(date -u '+%Y-%m-%d %H:%M:%S UTC')"
echo "================================================================================"

# Check: workflow_run commit sha match
if [ "$WORKFLOW_SHA" != "$COMMIT_SHA" ]; then
    echo "FATAL: Artifact workflow_run.head_sha '${WORKFLOW_SHA}' does not match target commit '${COMMIT_SHA}'."
    exit 1
fi

# Check: only deploy artifacts built from required branch (staging for preview, main for production)
if [ "$WORKFLOW_BRANCH" != "$REQUIRED_BRANCH" ]; then
    if [ "$IS_DRY_RUN" -eq 1 ]; then
        echo "WARNING [dry-run]: Artifact '${ARTIFACT_NAME}' was built from branch '${WORKFLOW_BRANCH}', not '${REQUIRED_BRANCH}'."
        echo "                  Real deployment requires branch '${REQUIRED_BRANCH}'."
    else
        echo "FATAL: Artifact '${ARTIFACT_NAME}' was built from branch '${WORKFLOW_BRANCH}', expected '${REQUIRED_BRANCH}'. Only artifacts built from ${REQUIRED_BRANCH} may be deployed."
        exit 1
    fi
fi

if [ "$IS_DRY_RUN" -eq 1 ]; then
    echo "Dry-run check: Artifact exists and can be fetched."
    echo "Dry-run check: Free space is ${FREE_MB} MB (>= ${MIN_FREE_MB} MB)."
    echo "Dry-run check: Target docroot is ${DOCROOT}."
    echo "=== DRY-RUN COMPLETED SUCCESSFULLY (No changes applied) ==="
    exit 0
fi

# Download artifact
if [ -f "${DEPLOY_DIR}/${ARTIFACT_NAME}.zip" ]; then
    TMP_ZIP="${DEPLOY_DIR}/${ARTIFACT_NAME}.zip"
    echo "Using pre-staged local artifact: ${TMP_ZIP}"
else
    TMP_ZIP=$(mktemp "/home/bamboore/_deploy/artifact_${COMMIT_SHA}_XXXXXX.zip")
    echo "Downloading artifact from GitHub Actions..."
    DOWNLOAD_URL="https://api.github.com/repos/${REPO}/actions/artifacts/${ARTIFACT_ID}/zip"
    curl -sL -f -H @"$HDR_FILE" "$DOWNLOAD_URL" -o "$TMP_ZIP"
fi

# Verify zip
if ! unzip -tq "$TMP_ZIP" >/dev/null 2>&1; then
    echo "FATAL: Downloaded artifact zip is corrupted or invalid."
    exit 1
fi

# Clean release dir before unpack (item 4)
rm -rf "$RELEASE_PATH"
mkdir -p "$RELEASE_PATH"
echo "Unpacking artifact to ${RELEASE_PATH}..."
unzip -q -o "$TMP_ZIP" -d "$RELEASE_PATH"

# Verify required files in release
if [ ! -f "${RELEASE_PATH}/index.html" ] || [ ! -f "${RELEASE_PATH}/robots.txt" ]; then
    echo "FATAL: Unpacked release is missing index.html or robots.txt."
    rm -rf "$RELEASE_PATH"
    exit 1
fi

# Refuse server-executable or config files in release (item 3)
FORBIDDEN_FILES=$(find "$RELEASE_PATH" -type f \( \
    -name '*.php' -o \
    -name '*.phtml' -o \
    -name '*.phar' -o \
    -name '*.cgi' -o \
    -name '*.pl' -o \
    -name '*.py' -o \
    -name '*.sh' -o \
    -name '.htaccess' -o \
    -name '.user.ini' \
\) 2>/dev/null || true)

if [ -n "$FORBIDDEN_FILES" ]; then
    echo "FATAL: Release contains forbidden server-executable or configuration files:"
    echo "$FORBIDDEN_FILES"
    rm -rf "$RELEASE_PATH"
    exit 1
fi

# Ensure docroot directory exists (mode 755)
mkdir -p "$DOCROOT"
chmod 755 "$DOCROOT"

# Sync release files to docroot (keeping .htaccess and .htpasswd if they exist in docroot)
echo "Deploying release to ${DOCROOT}..."
if command -v rsync >/dev/null 2>&1; then
    rsync -a --delete \
          --exclude='.htaccess' \
          --exclude='.htpasswd' \
          "${RELEASE_PATH}/" "${DOCROOT}/"
else
    find "${DOCROOT}" -mindepth 1 -maxdepth 1 ! -name '.ht*' -exec rm -rf {} +
    cp -a "${RELEASE_PATH}/." "${DOCROOT}/"
fi

# Record deployment marker
echo "$COMMIT_SHA" > "$MARKER_FILE"

# Keep last 2 releases and delete older ones
echo "Cleaning up old releases in ${RELEASES_DIR} (keeping last 2)..."
mkdir -p "${RELEASES_DIR}"
ls -dt "${RELEASES_DIR}"/*/ 2>/dev/null | tail -n +3 | while read -r old_rel; do
    echo "Removing old release: $old_rel"
    rm -rf "$old_rel"
done

# Disk space check after deployment
FREE_MB_AFTER=$(check_disk_space)
echo "Disk space after deployment: ${FREE_MB_AFTER} MB free."

# ------------------------------------------------------------------------------
# SMOKE TESTS
# ------------------------------------------------------------------------------
SMOKE_FAILED=0

if [ "$TARGET" = "production" ]; then
    echo "================================================================================"
    echo " RUNNING PRODUCTION SITE SMOKE TESTS (Direct /site/ check)"
    echo "================================================================================"

    # 1. Check direct /site/index.html (must return HTTP 200)
    direct_url="${SITE_URL}/site/index.html"
    status=$(curl -s -o /dev/null -w "%{http_code}" "$direct_url" || true)
    if [ "$status" = "200" ]; then
        echo "  PASS: ${direct_url} -> HTTP 200"
    else
        echo "  FAIL: ${direct_url} -> HTTP ${status} (expected 200)"
        SMOKE_FAILED=1
    fi

    # 2. Check /site/robots.txt directly
    robots_content=$(curl -s "${SITE_URL}/site/robots.txt" || true)
    if echo "$robots_content" | grep -q "Allow: /"; then
        echo "  PASS: /site/robots.txt contains 'Allow: /'"
    else
        echo "  FAIL: /site/robots.txt does not contain 'Allow: /'"
        SMOKE_FAILED=1
    fi
    if echo "$robots_content" | grep -q "Disallow: /"; then
        echo "  FAIL: /site/robots.txt contains 'Disallow: /' in production"
        SMOKE_FAILED=1
    else
        echo "  PASS: /site/robots.txt does not contain 'Disallow: /'"
    fi

    # 3. Verify no noindex in /site/index.html HTML
    site_html=$(curl -s "${direct_url}" || true)
    if echo "$site_html" | grep -i -q "noindex"; then
        echo "  FAIL: /site/index.html contains 'noindex'"
        SMOKE_FAILED=1
    else
        echo "  PASS: /site/index.html contains NO 'noindex'"
    fi

    # 4. Check canonical domain on bamboorestaurant.vn
    if echo "$site_html" | grep -q 'rel="canonical" href="https://bamboorestaurant.vn'; then
        echo "  PASS: Canonical link correctly points to https://bamboorestaurant.vn"
    else
        echo "  FAIL: Canonical link does not point to https://bamboorestaurant.vn"
        SMOKE_FAILED=1
    fi

else
    echo "================================================================================"
    echo " RUNNING PREVIEW SMOKE TESTS"
    echo "================================================================================"

    CURL_AUTH_OPTS=(-k)
    if [ -f "$PREVIEW_AUTH_FILE" ]; then
        AUTH_CRED=$(head -n 1 "$PREVIEW_AUTH_FILE" | tr -d '\r\n')
        if [ -n "$AUTH_CRED" ]; then
            # user:password -> netrc file (0600), so the password never appears on a command line
            printf 'machine preview.bamboorestaurant.vn login %s password %s\n' "${AUTH_CRED%%:*}" "${AUTH_CRED#*:}" > "$NETRC_FILE"
            CURL_AUTH_OPTS=(-k --netrc-file "$NETRC_FILE")
        fi
        unset AUTH_CRED
    fi

    # 1. Check endpoints 200
    for path in "/" "/menu/" "/book/" "/vi/"; do
        url="${SITE_URL}${path}"
        status=$(curl -s "${CURL_AUTH_OPTS[@]}" -o /dev/null -w "%{http_code}" "$url" || true)
        if [ "$status" = "200" ]; then
            echo "  PASS: ${url} -> HTTP 200"
        else
            echo "  FAIL: ${url} -> HTTP ${status} (expected 200)"
            SMOKE_FAILED=1
        fi
    done

    # 2. Check robots.txt
    robots_content=$(curl -s "${CURL_AUTH_OPTS[@]}" "${SITE_URL}/robots.txt" || true)
    if echo "$robots_content" | grep -q "Disallow: /"; then
        echo "  PASS: /robots.txt contains 'Disallow: /'"
    else
        echo "  FAIL: /robots.txt does not contain 'Disallow: /'"
        SMOKE_FAILED=1
    fi

    # 3. Check X-Robots-Tag header
    headers=$(curl -s -I "${CURL_AUTH_OPTS[@]}" "${SITE_URL}/" || true)
    if echo "$headers" | grep -i -q "X-Robots-Tag:.*noindex"; then
        echo "  PASS: X-Robots-Tag header contains 'noindex'"
    else
        echo "  FAIL: X-Robots-Tag header missing or does not contain 'noindex'"
        SMOKE_FAILED=1
    fi
fi

if [ "$SMOKE_FAILED" -ne 0 ]; then
    echo "================================================================================"
    echo " ERROR: One or more smoke tests failed!"
    echo "================================================================================"
    exit 1
fi

echo "================================================================================"
echo " DEPLOYMENT & SMOKE TESTS COMPLETED SUCCESSFULLY"
echo " Target: ${TARGET}"
echo " Commit: ${COMMIT_SHA}"
echo " Marker: $(cat "$MARKER_FILE")"
echo "================================================================================"
