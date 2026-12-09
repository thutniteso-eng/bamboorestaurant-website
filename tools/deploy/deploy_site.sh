#!/usr/bin/env bash
#
# tools/deploy/deploy_site.sh
# Deployment script for static site (AG-009 PR 6 / AG-014 Phase B / TLB mode AG-018)
# Location on server: /home/bamboore/_deploy/deploy_site.sh
# Mode: 700
#
# Usage:
#   ./deploy_site.sh <preview|production> <commit_sha|latest-main> [--dry-run]
#   ./deploy_site.sh <preview|production> <commit_sha> --local-zip <path> [--dry-run]
#   ./deploy_site.sh rollback <preview|production>
#

set -euo pipefail

ACTION="${1:-}"

if [ -z "$ACTION" ]; then
    echo "Usage: $0 <preview|production> <commit_sha|latest-main> [--dry-run]"
    echo "       $0 <preview|production> <commit_sha> --local-zip <path> [--dry-run]"
    echo "       $0 rollback <preview|production>"
    exit 1
fi

if [ "${FORCE_SMOKE_FAIL:-0}" = "1" ] && { [ "$ACTION" = "production" ] || [ "${2:-}" = "production" ]; }; then
    echo "FATAL: FORCE_SMOKE_FAIL is preview-only. It is strictly forbidden on production."
    exit 1
fi

REPO="thutniteso-eng/bamboorestaurant-website"
DEPLOY_DIR="/home/bamboore/_deploy"
TOKEN_FILE="${DEPLOY_DIR}/.github_token"
LOCK_FILE="${DEPLOY_DIR}/.site_deploy.lock"
PREVIEW_AUTH_FILE="${DEPLOY_DIR}/.preview_auth"
DEPLOY_CONFIG_FILE="${DEPLOY_CONFIG_FILE:-${DEPLOY_DIR}/.deploy_config}"
MIN_FREE_MB=150

# Load optional server IP from config file (never hardcoded in script)
if [ -z "${SITE_SERVER_IP:-}" ] && [ -f "$DEPLOY_CONFIG_FILE" ]; then
    SITE_SERVER_IP=$(awk -F= '/^[[:space:]]*(SITE_SERVER_IP|SERVER_IP)[[:space:]]*=/{print $2; exit}' "$DEPLOY_CONFIG_FILE" | sed 's/#.*//' | tr -d '\r\n"[:space:]' | tr -d "'")
fi
if [ -z "${SITE_SERVER_IP:-}" ] && [ -f "${DEPLOY_DIR}/.server_ip" ]; then
    SITE_SERVER_IP=$(head -n 1 "${DEPLOY_DIR}/.server_ip" | tr -d '\r\n[:space:]')
fi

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
# DEPLOYMENT ARGUMENT PARSING
# ------------------------------------------------------------------------------
TARGET="$ACTION"
COMMIT_SHA="${2:-}"

if [ "$TARGET" != "preview" ] && [ "$TARGET" != "production" ]; then
    echo "ERROR: Invalid target '$TARGET'. Must be 'preview' or 'production'."
    exit 1
fi

if [ "${FORCE_SMOKE_FAIL:-0}" = "1" ] && [ "$TARGET" = "production" ]; then
    echo "FATAL: FORCE_SMOKE_FAIL is preview-only. It is strictly forbidden on production."
    exit 1
fi

LOCAL_ZIP_PATH=""
IS_DRY_RUN=0

# Parse optional arguments starting from argument 3
shift 2 || true
while [ $# -gt 0 ]; do
    case "$1" in
        --local-zip)
            if [ -z "${2:-}" ]; then
                echo "FATAL: --local-zip requires a file path argument."
                exit 1
            fi
            LOCAL_ZIP_PATH="$2"
            shift 2
            ;;
        --dry-run)
            IS_DRY_RUN=1
            shift
            ;;
        *)
            echo "FATAL: Unknown option '$1'."
            echo "Usage: $0 <preview|production> <commit_sha|latest-main> [--dry-run]"
            echo "       $0 <preview|production> <commit_sha> --local-zip <path> [--dry-run]"
            exit 1
            ;;
    esac
done

if [ -n "$LOCAL_ZIP_PATH" ]; then
    if [ "$COMMIT_SHA" = "latest-main" ]; then
        echo "FATAL: --local-zip requires an explicit commit SHA, not 'latest-main'."
        exit 1
    elif ! [[ "$COMMIT_SHA" =~ ^[0-9a-f]{40}$ ]]; then
        echo "FATAL: In --local-zip mode, commit SHA must be the full 40-character hex SHA."
        exit 1
    fi
else
    if [ "$COMMIT_SHA" = "latest-main" ]; then
        if [ "$TARGET" != "production" ]; then
            echo "ERROR: 'latest-main' is only valid for target 'production'."
            exit 1
        fi
    elif ! [[ "$COMMIT_SHA" =~ ^[0-9a-f]{40}$ ]]; then
        echo "ERROR: commit SHA must be the full 40-character hex SHA or 'latest-main'."
        echo "Usage: $0 <preview|production> <commit_sha|latest-main> [--dry-run]"
        echo "       $0 <preview|production> <commit_sha> --local-zip <path> [--dry-run]"
        exit 1
    fi
fi

if [ "$IS_DRY_RUN" -eq 1 ]; then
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
TMP_DOWNLOAD_ZIP=""
cleanup() { rm -f "$HDR_FILE" "$NETRC_FILE" ${TMP_DOWNLOAD_ZIP:+"$TMP_DOWNLOAD_ZIP"}; }
trap cleanup EXIT
printf 'Authorization: Bearer %s\nAccept: application/vnd.github+json\nUser-Agent: Bamboo-Deploy-Site\n' "$TOKEN" > "$HDR_FILE"
unset TOKEN
umask 022   # back to normal so the published files stay readable by the web server

# ------------------------------------------------------------------------------
# RESOLVE ARTIFACT / VERIFY LOCAL ZIP
# ------------------------------------------------------------------------------
if [ -n "$LOCAL_ZIP_PATH" ]; then
    echo "================================================================================"
    echo " VERIFYING LOCAL BUILD (TLB)"
    echo "================================================================================"

    # 1. Verify local zip file exists
    if [ ! -f "$LOCAL_ZIP_PATH" ]; then
        echo "FATAL: Local zip file not found at '${LOCAL_ZIP_PATH}'."
        exit 1
    fi

    # 2. Checksum verification (<path>.sha256)
    SHA_FILE="${LOCAL_ZIP_PATH}.sha256"
    if [ ! -f "$SHA_FILE" ]; then
        echo "FATAL: Checksum file '${SHA_FILE}' not found next to local zip."
        exit 1
    fi

    EXPECTED_HASH=$(awk '{print $1}' "$SHA_FILE" | tr -d '\r\n[:space:]')
    if [ -z "$EXPECTED_HASH" ]; then
        echo "FATAL: Checksum file '${SHA_FILE}' is empty."
        exit 1
    fi

    ACTUAL_HASH=$(sha256sum "$LOCAL_ZIP_PATH" | awk '{print $1}' | tr -d '\r\n[:space:]')
    if [ "$EXPECTED_HASH" != "$ACTUAL_HASH" ]; then
        echo "FATAL: Checksum mismatch for local zip '${LOCAL_ZIP_PATH}'."
        echo "  Expected: ${EXPECTED_HASH}"
        echo "  Actual:   ${ACTUAL_HASH}"
        exit 1
    fi
    echo "Verified checksum of local zip matches ${SHA_FILE} (${ACTUAL_HASH})."

    # 3. Verify zip integrity and build-meta.json
    if ! unzip -tq "$LOCAL_ZIP_PATH" >/dev/null 2>&1; then
        echo "FATAL: Local zip file '${LOCAL_ZIP_PATH}' is corrupted or invalid."
        exit 1
    fi

    META_JSON=$(unzip -p "$LOCAL_ZIP_PATH" build-meta.json 2>/dev/null || true)
    if [ -z "$META_JSON" ]; then
        META_JSON=$(unzip -p "$LOCAL_ZIP_PATH" "./build-meta.json" 2>/dev/null || true)
    fi
    if [ -z "$META_JSON" ]; then
        echo "FATAL: build-meta.json not found inside '${LOCAL_ZIP_PATH}'."
        exit 1
    fi

    META_INFO=$(echo "$META_JSON" | python3 -c '
import sys, json
try:
    data = json.load(sys.stdin)
    commit = str(data.get("commit", "")).strip()
    builder = str(data.get("builder", "")).strip()
    env = str(data.get("env", "")).strip()
    print(f"{commit}\t{builder}\t{env}")
except Exception:
    pass
' 2>/dev/null || true)

    META_COMMIT=$(echo "$META_INFO" | cut -f1)
    META_BUILDER=$(echo "$META_INFO" | cut -f2)
    META_ENV=$(echo "$META_INFO" | cut -f3)

    if [ "$META_BUILDER" != "local-tlb" ]; then
        echo "FATAL: build-meta.json 'builder' must be 'local-tlb', got '${META_BUILDER}'."
        exit 1
    fi

    if [ "$META_COMMIT" != "$COMMIT_SHA" ]; then
        echo "FATAL: build-meta.json commit (${META_COMMIT}) differs from target argument (${COMMIT_SHA})."
        exit 1
    fi

    if [ "$TARGET" = "production" ] && [ "$META_ENV" != "production" ]; then
        echo "FATAL: Target is 'production' but build-meta.json 'env' is '${META_ENV}'. Refusing deployment."
        exit 1
    elif [ "$TARGET" = "preview" ] && [ "$META_ENV" != "preview" ]; then
        echo "FATAL: Target is 'preview' but build-meta.json 'env' is '${META_ENV}'. Refusing deployment."
        exit 1
    fi
    echo "Verified build-meta.json inside zip: commit ${META_COMMIT}, builder ${META_BUILDER}, env ${META_ENV}."

    # 4. GitHub API provenance check: verify commit is on required branch
    # One call only: base = COMMIT_SHA, head = REQUIRED_BRANCH
    # REQUIRED_BRANCH contains COMMIT_SHA if and only if status is "identical" or ("ahead" and behind_by == 0).
    echo "Checking GitHub API provenance: verifying commit ${COMMIT_SHA} is on '${REQUIRED_BRANCH}'..."
    COMPARE_URL="https://api.github.com/repos/${REPO}/compare/${COMMIT_SHA}...${REQUIRED_BRANCH}"
    COMPARE_RESP=$(curl -s -f -H @"$HDR_FILE" "$COMPARE_URL" || true)

    if [ -z "$COMPARE_RESP" ]; then
        echo "FATAL: Failed to query GitHub compare API at '${COMPARE_URL}'. Ensure GitHub token on '${REPO}' has read permissions and commit '${COMMIT_SHA}' exists."
        exit 1
    fi

    BRANCH_CHECK=$(echo "$COMPARE_RESP" | python3 -c '
import sys, json
try:
    data = json.load(sys.stdin)
    status = data.get("status", "")
    ahead = data.get("ahead_by", -1)
    behind = data.get("behind_by", -1)
    # base = COMMIT_SHA, head = REQUIRED_BRANCH
    # REQUIRED_BRANCH contains COMMIT_SHA if and only if:
    # 1) status is "identical" (branch head is exactly at this commit)
    # 2) status is "ahead" and behind_by == 0 (branch is ahead of this commit, commit is ancestor)
    is_valid = (status == "identical") or (status == "ahead" and behind == 0)
    print(f"{status}\t{ahead}\t{behind}\t{1 if is_valid else 0}")
except Exception:
    pass
' 2>/dev/null || true)

    COMPARE_STATUS=$(echo "$BRANCH_CHECK" | cut -f1)
    COMPARE_AHEAD=$(echo "$BRANCH_CHECK" | cut -f2)
    COMPARE_BEHIND=$(echo "$BRANCH_CHECK" | cut -f3)
    IS_VALID_BRANCH=$(echo "$BRANCH_CHECK" | cut -f4)

    if [ "$IS_VALID_BRANCH" != "1" ]; then
        echo "FATAL: Commit ${COMMIT_SHA} is NOT on branch '${REQUIRED_BRANCH}'!"
        echo "  GitHub compare (${COMMIT_SHA}...${REQUIRED_BRANCH}) status: '${COMPARE_STATUS}', ahead_by: ${COMPARE_AHEAD}, behind_by: ${COMPARE_BEHIND}"
        echo "  Only commits merged into '${REQUIRED_BRANCH}' may be deployed to '${TARGET}'."
        exit 1
    fi
    echo "GitHub provenance check passed: commit ${COMMIT_SHA} is verified on '${REQUIRED_BRANCH}' (status: ${COMPARE_STATUS}, ahead_by: ${COMPARE_AHEAD}, behind_by: ${COMPARE_BEHIND})."

    ARTIFACT_ID="local-tlb"
    ARTIFACT_NAME="local-zip"
    WORKFLOW_BRANCH="${REQUIRED_BRANCH}"
    WORKFLOW_SHA="${COMMIT_SHA}"
    RELEASE_PATH="${RELEASES_DIR}/${COMMIT_SHA}"

    CURRENT_DEPLOYED=$(tr -d '\r\n[:space:]' < "$MARKER_FILE" 2>/dev/null || echo "")
    if [ "$CURRENT_DEPLOYED" = "$COMMIT_SHA" ]; then
        echo "Notice: Target environment ${TARGET} is already at commit ${COMMIT_SHA}. Re-deploying release."
    fi

elif [ "$COMMIT_SHA" = "latest-main" ]; then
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

echo "================================================================================"
echo " BAMBOO RESTAURANT - STATIC SITE DEPLOYMENT"
if [ -n "$LOCAL_ZIP_PATH" ]; then
    echo " Mode:               LOCAL BUILD (TLB)"
    echo " Local Zip:          ${LOCAL_ZIP_PATH}"
    echo " Checksum SHA256:    ${ACTUAL_HASH}"
    echo " Builder:            ${META_BUILDER}"
else
    echo " Mode:               CI ARTIFACT"
    echo " Found Artifact ID:  ${ARTIFACT_ID} (${ARTIFACT_NAME})"
    echo " Workflow Branch:    ${WORKFLOW_BRANCH}"
fi
echo " Target Environment: ${TARGET} (${DOCROOT})"
echo " Required Branch:    ${REQUIRED_BRANCH}"
echo " Target Commit SHA:  ${COMMIT_SHA}"
echo " Free Disk Space:    ${FREE_MB} MB"
echo " Date & Time:        $(date -u '+%Y-%m-%d %H:%M:%S UTC')"
echo "================================================================================"

# Check: workflow_run commit sha match (for CI mode)
if [ -z "$LOCAL_ZIP_PATH" ]; then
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
fi

if [ "$IS_DRY_RUN" -eq 1 ]; then
    if [ -n "$LOCAL_ZIP_PATH" ]; then
        echo "Dry-run check: Local zip verified (checksum, build-meta.json and GitHub provenance match)."
    else
        echo "Dry-run check: Artifact exists and can be fetched."
    fi
    echo "Dry-run check: Free space is ${FREE_MB} MB (>= ${MIN_FREE_MB} MB)."
    echo "Dry-run check: Target docroot is ${DOCROOT}."
    if [ -n "${SITE_SERVER_IP:-}" ]; then
        echo "Dry-run check: Smoke curl --resolve ${SITE_URL#https://}:443:${SITE_SERVER_IP}."
    else
        echo "WARNING [dry-run]: SITE_SERVER_IP is not set (configure env SITE_SERVER_IP or ${DEPLOY_CONFIG_FILE})."
    fi
    echo "=== DRY-RUN COMPLETED SUCCESSFULLY (No changes applied) ==="
    exit 0
fi

# Obtain zip for release unpack
if [ -n "$LOCAL_ZIP_PATH" ]; then
    TMP_ZIP="$LOCAL_ZIP_PATH"
    echo "Using verified local artifact: ${TMP_ZIP}"
else
    TMP_DOWNLOAD_ZIP=$(mktemp "/home/bamboore/_deploy/artifact_${COMMIT_SHA}_XXXXXX.zip")
    TMP_ZIP="$TMP_DOWNLOAD_ZIP"
    echo "Downloading artifact from GitHub Actions..."
    DOWNLOAD_URL="https://api.github.com/repos/${REPO}/actions/artifacts/${ARTIFACT_ID}/zip"
    curl -sL -f -H @"$HDR_FILE" "$DOWNLOAD_URL" -o "$TMP_ZIP"

    # Verify zip
    if ! unzip -tq "$TMP_ZIP" >/dev/null 2>&1; then
        echo "FATAL: Downloaded artifact zip is corrupted or invalid."
        exit 1
    fi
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

if [ ! -f "${RELEASE_PATH}/build-meta.json" ]; then
    echo "FATAL: Unpacked release is missing build-meta.json."
    rm -rf "$RELEASE_PATH"
    exit 1
fi

# ------------------------------------------------------------------------------
# PRE-SWITCH UNPACK GUARDS
# Verify build environment, indexability, and API configuration before modifying docroot
# ------------------------------------------------------------------------------
RELEASE_ENV=$(python3 -c '
import sys, json
try:
    with open(sys.argv[1]) as f:
        data = json.load(f)
    print(str(data.get("env", "")).strip())
except Exception:
    pass
' "${RELEASE_PATH}/build-meta.json" 2>/dev/null || true)

if [ "$TARGET" = "production" ]; then
    # 1. Environment check
    if [ "$RELEASE_ENV" != "production" ]; then
        echo "FATAL: Target is 'production' but release build-meta.json 'env' is '${RELEASE_ENV}' (expected 'production'). Refusing switch."
        rm -rf "$RELEASE_PATH"
        exit 1
    fi

    # 2. Robots.txt indexability checks
    if ! grep -qE '^[[:space:]]*Allow:[[:space:]]*/[[:space:]]*$' "${RELEASE_PATH}/robots.txt"; then
        echo "FATAL: Production release robots.txt does not contain 'Allow: /'."
        rm -rf "$RELEASE_PATH"
        exit 1
    fi

    if grep -qE '^[[:space:]]*Disallow:[[:space:]]*/[[:space:]]*$' "${RELEASE_PATH}/robots.txt"; then
        echo "FATAL: Production release robots.txt contains root 'Disallow: /'."
        rm -rf "$RELEASE_PATH"
        exit 1
    fi

    if ! grep -qi "Sitemap:" "${RELEASE_PATH}/robots.txt"; then
        echo "FATAL: Production release robots.txt is missing 'Sitemap:' directive."
        rm -rf "$RELEASE_PATH"
        exit 1
    fi

    # 3. Index HTML indexability & canonical checks
    if grep -qi "noindex" "${RELEASE_PATH}/index.html"; then
        echo "FATAL: Production release index.html contains 'noindex'."
        rm -rf "$RELEASE_PATH"
        exit 1
    fi

    if ! grep -q 'rel="canonical" href="https://bamboorestaurant.vn' "${RELEASE_PATH}/index.html"; then
        echo "FATAL: Production release index.html canonical link does not point to https://bamboorestaurant.vn."
        rm -rf "$RELEASE_PATH"
        exit 1
    fi

    # 4. API endpoint checks (booking form and links)
    if [ ! -f "${RELEASE_PATH}/book/index.html" ]; then
        echo "FATAL: Production release is missing book/index.html."
        rm -rf "$RELEASE_PATH"
        exit 1
    fi

    if ! grep -q 'data-api-base="https://bamboorestaurant.vn/api/public/v1"' "${RELEASE_PATH}/book/index.html"; then
        echo "FATAL: Production release book/index.html does not point data-api-base to production API (https://bamboorestaurant.vn/api/public/v1)."
        rm -rf "$RELEASE_PATH"
        exit 1
    fi

    if grep -rq "staging\.bamboorestaurant\.vn/api" "${RELEASE_PATH}"; then
        echo "FATAL: Production release files contain references to staging API (staging.bamboorestaurant.vn/api)."
        rm -rf "$RELEASE_PATH"
        exit 1
    fi
    echo "Pre-switch production release guards passed (env=production, indexable, valid canonical, production API)."

else
    # Preview environment checks
    if [ "$RELEASE_ENV" != "preview" ]; then
        echo "FATAL: Target is 'preview' but release build-meta.json 'env' is '${RELEASE_ENV}' (expected 'preview'). Refusing switch."
        rm -rf "$RELEASE_PATH"
        exit 1
    fi

    if ! grep -qE '^[[:space:]]*Disallow:[[:space:]]*/[[:space:]]*$' "${RELEASE_PATH}/robots.txt"; then
        echo "FATAL: Preview release robots.txt does not contain root 'Disallow: /'."
        rm -rf "$RELEASE_PATH"
        exit 1
    fi

    if ! grep -qi "noindex" "${RELEASE_PATH}/index.html"; then
        echo "FATAL: Preview release index.html does not contain 'noindex'."
        rm -rf "$RELEASE_PATH"
        exit 1
    fi
    echo "Pre-switch preview release guards passed (env=preview, disallow root, noindex)."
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
SITE_HOST="${SITE_URL#https://}"
SITE_HOST="${SITE_HOST%%/*}"
CURL_RESOLVE_OPTS=()

if [ -n "${SITE_SERVER_IP:-}" ]; then
    if [[ "$SITE_SERVER_IP" =~ ^[0-9a-fA-F.:]+$ ]]; then
        CURL_RESOLVE_OPTS=(--resolve "${SITE_HOST}:443:${SITE_SERVER_IP}")
    else
        echo "  FAIL: Invalid SITE_SERVER_IP '${SITE_SERVER_IP}'"
        SMOKE_FAILED=1
    fi
elif [ "$TARGET" = "production" ]; then
    echo "  FAIL: SITE_SERVER_IP is not configured (set env SITE_SERVER_IP or ${DEPLOY_CONFIG_FILE}); refusing DNS-dependent production smoke test."
    SMOKE_FAILED=1
fi

if [ "$TARGET" = "production" ]; then
    echo "================================================================================"
    echo " RUNNING PRODUCTION SITE SMOKE TESTS (Clean URL + asset checks)"
    echo "================================================================================"
    if [ ${#CURL_RESOLVE_OPTS[@]} -gt 0 ]; then
        echo "  Using DNS-independent curl --resolve ${SITE_HOST}:443:${SITE_SERVER_IP}"
    fi

    # 1. Clean endpoint checks (HTTP 200)
    for path in "/" "/menu/" "/book/" "/vi/" "/festive-2026/" "/vi/festive-2026/" "/sitemap.xml"; do
        url="${SITE_URL}${path}"
        status=$(curl -s ${CURL_RESOLVE_OPTS[@]+"${CURL_RESOLVE_OPTS[@]}"} --max-time 15 -o /dev/null -w "%{http_code}" "$url" || true)
        if [ "$status" = "200" ]; then
            echo "  PASS: ${url} -> HTTP 200"
        else
            echo "  FAIL: ${url} -> HTTP ${status} (expected 200)"
            SMOKE_FAILED=1
        fi
    done

    # 2. Check /build-meta.json HTTP 200 and exact deployed commit match
    meta_url="${SITE_URL}/build-meta.json"
    meta_resp=$(curl -s ${CURL_RESOLVE_OPTS[@]+"${CURL_RESOLVE_OPTS[@]}"} --max-time 15 -w $'\n%{http_code}' "$meta_url" || true)
    meta_status="${meta_resp##*$'\n'}"
    meta_body="${meta_resp%$'\n'*}"
    if [ "$meta_status" = "200" ]; then
        meta_commit=$(printf '%s' "$meta_body" | python3 -c '
import sys, json
try:
    print(str(json.load(sys.stdin).get("commit", "")).strip())
except Exception:
    pass
' 2>/dev/null || true)
        if [ "$meta_commit" = "$COMMIT_SHA" ]; then
            echo "  PASS: ${meta_url} -> HTTP 200 (commit matches ${COMMIT_SHA})"
        else
            echo "  FAIL: ${meta_url} commit mismatch (got '${meta_commit}', expected '${COMMIT_SHA}')"
            SMOKE_FAILED=1
        fi
    else
        echo "  FAIL: ${meta_url} -> HTTP ${meta_status} (expected 200)"
        SMOKE_FAILED=1
    fi

    # 3. Check festive set PDF (application/pdf) and festive-og.jpg (image/jpeg)
    check_asset_type() {
        local path="$1"
        local expected_type="$2"
        local url="${SITE_URL}${path}"
        local hdrs status ctype
        hdrs=$(curl -sI ${CURL_RESOLVE_OPTS[@]+"${CURL_RESOLVE_OPTS[@]}"} --max-time 15 "$url" | tr -d '\r' || true)
        status=$(printf '%s\n' "$hdrs" | awk 'NR==1 {print $2}')
        ctype=$(printf '%s\n' "$hdrs" | awk -F': ' 'tolower($1)=="content-type"{print tolower($2); exit}')
        if [ "$status" = "200" ] && [[ "$ctype" == *"${expected_type}"* ]]; then
            echo "  PASS: ${url} -> HTTP 200 (${ctype})"
        else
            echo "  FAIL: ${url} -> HTTP ${status:-000}, Content-Type '${ctype}' (expected 200 + ${expected_type})"
            SMOKE_FAILED=1
        fi
    }

    festive_html=$(curl -s ${CURL_RESOLVE_OPTS[@]+"${CURL_RESOLVE_OPTS[@]}"} --max-time 15 "${SITE_URL}/festive-2026/" || true)
    set_pdf_path=$(printf '%s' "$festive_html" | grep -oE '/festive-2026/menus/bamboo-festive-2026-set[0-9]+\.pdf' | head -n 1 || true)
    if [ -z "$set_pdf_path" ]; then
        set_pdf_path="/festive-2026/menus/bamboo-festive-2026-set1.pdf"
    fi
    check_asset_type "$set_pdf_path" "application/pdf"
    check_asset_type "/festive-2026/festive-og.jpg" "image/jpeg"

    # 4. Check /robots.txt directly
    robots_content=$(curl -s ${CURL_RESOLVE_OPTS[@]+"${CURL_RESOLVE_OPTS[@]}"} --max-time 15 "${SITE_URL}/robots.txt" || true)
    if echo "$robots_content" | grep -qE '^[[:space:]]*Allow:[[:space:]]*/[[:space:]]*$'; then
        echo "  PASS: /robots.txt contains 'Allow: /'"
    else
        echo "  FAIL: /robots.txt does not contain 'Allow: /'"
        SMOKE_FAILED=1
    fi

    if echo "$robots_content" | grep -qE '^[[:space:]]*Disallow:[[:space:]]*/[[:space:]]*$'; then
        echo "  FAIL: /robots.txt contains root 'Disallow: /' in production"
        SMOKE_FAILED=1
    else
        echo "  PASS: /robots.txt does not contain root 'Disallow: /'"
    fi

    if echo "$robots_content" | grep -qi "Sitemap:"; then
        echo "  PASS: /robots.txt contains 'Sitemap:' directive"
    else
        echo "  FAIL: /robots.txt missing 'Sitemap:' directive"
        SMOKE_FAILED=1
    fi

    # 5. Verify no noindex, correct canonical on /, and one /_astro/ asset returns HTTP 200
    site_html=$(curl -s ${CURL_RESOLVE_OPTS[@]+"${CURL_RESOLVE_OPTS[@]}"} --max-time 15 "${SITE_URL}/" || true)
    if [[ "$site_html" == *"noindex"* ]]; then
        echo "  FAIL: / contains 'noindex'"
        SMOKE_FAILED=1
    else
        echo "  PASS: / contains NO 'noindex'"
    fi

    if [[ "$site_html" == *'rel="canonical" href="https://bamboorestaurant.vn'* ]]; then
        echo "  PASS: Canonical link correctly points to https://bamboorestaurant.vn"
    else
        echo "  FAIL: Canonical link does not point to https://bamboorestaurant.vn"
        SMOKE_FAILED=1
    fi

    astro_asset=$(printf '%s' "$site_html" | grep -oE '/_astro/[A-Za-z0-9._/-]+' | head -n 1 || true)
    if [ -n "$astro_asset" ]; then
        astro_status=$(curl -s ${CURL_RESOLVE_OPTS[@]+"${CURL_RESOLVE_OPTS[@]}"} --max-time 15 -o /dev/null -w "%{http_code}" "${SITE_URL}${astro_asset}" || true)
        if [ "$astro_status" = "200" ]; then
            echo "  PASS: ${SITE_URL}${astro_asset} -> HTTP 200"
        else
            echo "  FAIL: ${SITE_URL}${astro_asset} -> HTTP ${astro_status} (expected 200)"
            SMOKE_FAILED=1
        fi
    else
        echo "  FAIL: No /_astro/ asset reference found in ${SITE_URL}/ HTML"
        SMOKE_FAILED=1
    fi

    # 6. Check /book/ API base configuration
    book_html=$(curl -s ${CURL_RESOLVE_OPTS[@]+"${CURL_RESOLVE_OPTS[@]}"} --max-time 15 "${SITE_URL}/book/" || true)
    if [[ "$book_html" == *'data-api-base="https://bamboorestaurant.vn/api/public/v1"'* ]]; then
        echo "  PASS: /book/ data-api-base correctly points to https://bamboorestaurant.vn/api/public/v1"
    else
        echo "  FAIL: /book/ data-api-base does not point to production API"
        SMOKE_FAILED=1
    fi

    if [[ "$book_html" == *"staging.bamboorestaurant.vn/api"* ]]; then
        echo "  FAIL: /book/ contains references to staging API"
        SMOKE_FAILED=1
    else
        echo "  PASS: /book/ contains NO references to staging API"
    fi

else
    echo "================================================================================"
    echo " RUNNING PREVIEW SMOKE TESTS"
    echo "================================================================================"

    CURL_AUTH_OPTS=(-k ${CURL_RESOLVE_OPTS[@]+"${CURL_RESOLVE_OPTS[@]}"} --max-time 15)
    if [ -f "$PREVIEW_AUTH_FILE" ]; then
        AUTH_CRED=$(head -n 1 "$PREVIEW_AUTH_FILE" | tr -d '\r\n')
        if [ -n "$AUTH_CRED" ]; then
            # user:password -> netrc file (0600), so the password never appears on a command line
            printf 'machine preview.bamboorestaurant.vn login %s password %s\n' "${AUTH_CRED%%:*}" "${AUTH_CRED#*:}" > "$NETRC_FILE"
            CURL_AUTH_OPTS=(-k --netrc-file "$NETRC_FILE" ${CURL_RESOLVE_OPTS[@]+"${CURL_RESOLVE_OPTS[@]}"} --max-time 15)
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

    # Test hook for verifying automatic rollback on preview (FORCE_SMOKE_FAIL=1)
    if [ "${FORCE_SMOKE_FAIL:-0}" -eq 1 ]; then
        echo "  FAIL [FORCED]: Simulated smoke test failure on ${TARGET} for rollback verification (FORCE_SMOKE_FAIL=1)"
        SMOKE_FAILED=1
    fi
fi

if [ "$SMOKE_FAILED" -ne 0 ]; then
    echo "================================================================================"
    echo " ERROR: One or more smoke tests failed!"
    echo "================================================================================"
    echo "=== INITIATING AUTOMATIC ROLLBACK OF ${TARGET} ==="
    PREV_RELEASE=$(ls -dt "${RELEASES_DIR}"/*/ 2>/dev/null | grep -v -F "${RELEASE_PATH}" | head -n 1 || true)
    if [ -n "$PREV_RELEASE" ] && [ -d "$PREV_RELEASE" ]; then
        PREV_SHA=$(basename "$PREV_RELEASE")
        echo "Rolling back to previous release: ${PREV_SHA}..."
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
        echo "Removing failed release ${RELEASE_PATH}..."
        rm -rf "$RELEASE_PATH"
        echo "Automatic rollback of ${TARGET} to ${PREV_SHA} completed successfully."
    else
        echo "CRITICAL: Automatic rollback failed - no previous release found in ${RELEASES_DIR}!"
    fi
    exit 1
fi

echo "================================================================================"
if [ -n "$LOCAL_ZIP_PATH" ]; then
    echo " DEPLOYMENT & SMOKE TESTS COMPLETED SUCCESSFULLY [LOCAL BUILD (TLB)]"
else
    echo " DEPLOYMENT & SMOKE TESTS COMPLETED SUCCESSFULLY"
fi
echo " Target: ${TARGET}"
echo " Commit: ${COMMIT_SHA}"
echo " Marker: $(cat "$MARKER_FILE")"
echo "================================================================================"
