#!/usr/bin/env bash
#
# tools/deploy/deploy.sh
# Standard Differential Deployment Script for Bamboo Restaurant
# Location on server: /home/bamboore/_deploy/deploy.sh
# Mode: 700
#
# Usage:
#   ./deploy.sh <staging|production> <commit_sha> [--dry-run]
#

set -euo pipefail

TARGET="${1:-}"
COMMIT_SHA="${2:-}"
DRY_RUN="${3:-}"

if [ -z "$TARGET" ] || [ -z "$COMMIT_SHA" ]; then
    echo "Usage: $0 <staging|production> <commit_sha> [--dry-run]"
    exit 1
fi

if [ "$TARGET" != "staging" ] && [ "$TARGET" != "production" ]; then
    echo "ERROR: Invalid target '$TARGET'. Must be 'staging' or 'production'."
    exit 1
fi

IS_DRY_RUN=0
if [ "$DRY_RUN" = "--dry-run" ]; then
    IS_DRY_RUN=1
    echo "=== RUNNING IN DRY-RUN MODE (No changes will be applied) ==="
fi

REPO="thutniteso-eng/bamboorestaurant-website"
DEPLOY_DIR="/home/bamboore/_deploy"
TOKEN_FILE="${DEPLOY_DIR}/.github_token"
STAGING_AUTH_FILE="${DEPLOY_DIR}/.staging_auth"
MIN_FREE_MB=150

if [ "$TARGET" = "production" ]; then
    TARGET_DIR="/home/bamboore/public_html"
    SITE_URL="https://bamboorestaurant.vn"
    REQUIRED_BRANCH="main"
else
    TARGET_DIR="/home/bamboore/staging.bamboorestaurant.vn"
    SITE_URL="https://staging.bamboorestaurant.vn"
    REQUIRED_BRANCH="staging"
fi

MARKER_FILE="/home/bamboore/.deployed_${TARGET}"

echo "================================================================================"
echo " BAMBOO RESTAURANT - DIFFERENTIAL DEPLOYMENT"
echo " Target Environment: $TARGET ($TARGET_DIR)"
echo " Target Commit SHA:  $COMMIT_SHA"
echo " Required Branch:    $REQUIRED_BRANCH"
echo " Date & Time:        $(date -u '+%Y-%m-%d %H:%M:%S UTC')"
echo "================================================================================"

# ------------------------------------------------------------------------------
# 1. DISK GUARD CHECK
# ------------------------------------------------------------------------------
FREE_MB=""
if command -v uapi >/dev/null 2>&1; then
    QUOTA_INFO=$(uapi Quota get_local_quota_info 2>/dev/null || true)
    BYTE_LIMIT=$(echo "$QUOTA_INFO" | awk '/byte_limit:/ {print $2}' | tr -cd '0-9')
    BYTES_USED=$(echo "$QUOTA_INFO" | awk '/bytes_used:/ {print $2}' | tr -cd '0-9')
    if [ -n "$BYTE_LIMIT" ] && [ -n "$BYTES_USED" ] && [ "$BYTE_LIMIT" -gt 0 ] 2>/dev/null; then
        FREE_BYTES=$((BYTE_LIMIT - BYTES_USED))
        FREE_MB=$((FREE_BYTES / 1024 / 1024))
    fi
fi

if [ -z "$FREE_MB" ]; then
    FREE_MB=$(df -m /home/bamboore | awk 'NR==2 {print $4}')
fi

echo "Disk space check: ${FREE_MB} MB free (threshold: ${MIN_FREE_MB} MB)"
if [ "$FREE_MB" -lt "$MIN_FREE_MB" ]; then
    echo "FATAL: Available disk space (${FREE_MB} MB) is below safe threshold (${MIN_FREE_MB} MB). Deployment aborted."
    exit 1
fi

# ------------------------------------------------------------------------------
# 2. GITHUB TOKEN & API SETUP
# ------------------------------------------------------------------------------
if [ ! -f "$TOKEN_FILE" ]; then
    echo "FATAL: GitHub read-only token file '$TOKEN_FILE' not found."
    exit 1
fi

GITHUB_TOKEN=$(tr -d ' \r\n' < "$TOKEN_FILE")
if [ -z "$GITHUB_TOKEN" ]; then
    echo "FATAL: GitHub token file '$TOKEN_FILE' is empty."
    exit 1
fi

gh_api() {
    local endpoint="$1"
    curl -s -f -H "Authorization: Bearer ${GITHUB_TOKEN}" \
         -H "Accept: application/vnd.github+json" \
         -H "User-Agent: Bamboo-Deploy-Runner" \
         "https://api.github.com/repos/${REPO}${endpoint}"
}

# ------------------------------------------------------------------------------
# 3. VERIFY COMMIT REACHABILITY FROM REQUIRED BRANCH
# ------------------------------------------------------------------------------
echo "Verifying reachability of $COMMIT_SHA from branch '$REQUIRED_BRANCH'..."
COMPARE_JSON=$(gh_api "/compare/${REQUIRED_BRANCH}...${COMMIT_SHA}" || true)

if [ -z "$COMPARE_JSON" ]; then
    echo "FATAL: Failed to query GitHub API for branch comparison."
    exit 1
fi

REACH_STATUS=$(echo "$COMPARE_JSON" | grep -o -E '"status": *"[^"]+"' | head -n1 | sed -E 's/.*"([^"]+)".*/\1/' || echo "")
AHEAD_BY=$(echo "$COMPARE_JSON" | grep -o -E '"ahead_by": *[0-9]+' | head -n1 | tr -cd '0-9' || echo "999")

# If status is 'behind' or 'identical' (ahead_by == 0), the commit is in the branch history.
if [ "$AHEAD_BY" -ne 0 ] && [ "$REACH_STATUS" != "identical" ] && [ "$REACH_STATUS" != "behind" ]; then
    echo "FATAL: Target commit $COMMIT_SHA is NOT reachable from branch '$REQUIRED_BRANCH' (status: $REACH_STATUS, ahead_by: $AHEAD_BY)."
    echo "Deployment refused: code must be merged into '$REQUIRED_BRANCH' first."
    exit 1
fi
echo "Verified: $COMMIT_SHA is reachable from '$REQUIRED_BRANCH' (status: $REACH_STATUS, ahead_by: $AHEAD_BY)."

# ------------------------------------------------------------------------------
# 4. COMPUTE CHANGED FILES SINCE CURRENT DEPLOYED COMMIT
# ------------------------------------------------------------------------------
CURRENT_SHA="initial"
if [ -f "$MARKER_FILE" ]; then
    CURRENT_SHA=$(tr -d ' \r\n' < "$MARKER_FILE")
fi
echo "Current deployed commit: $CURRENT_SHA"

if [ "$CURRENT_SHA" = "$COMMIT_SHA" ]; then
    echo "Notice: Target environment is already at commit $COMMIT_SHA. Nothing to deploy."
    exit 0
fi

echo "Computing diff between $CURRENT_SHA and $COMMIT_SHA..."
DIFF_JSON=$(gh_api "/compare/${CURRENT_SHA}...${COMMIT_SHA}" || true)

if [ -z "$DIFF_JSON" ]; then
    echo "FATAL: Failed to query diff from GitHub API."
    exit 1
fi

# Extract files list from comparison
RAW_FILES=$(echo "$DIFF_JSON" | grep -o -E '"filename": *"[^"]+"|"status": *"[^"]+"' || true)

# Parse filename and status pairs
FILES_TO_ADD=""
FILES_TO_MODIFY=""
FILES_TO_DELETE=""

CURRENT_FILENAME=""
while IFS= read -r line; do
    if echo "$line" | grep -q '"filename":'; then
        CURRENT_FILENAME=$(echo "$line" | sed -E 's/.*"filename": *"([^"]+)".*/\1/')
    elif echo "$line" | grep -q '"status":'; then
        F_STATUS=$(echo "$line" | sed -E 's/.*"status": *"([^"]+)".*/\1/')
        if [ -n "$CURRENT_FILENAME" ]; then
            case "$F_STATUS" in
                "added")
                    FILES_TO_ADD="${FILES_TO_ADD}${CURRENT_FILENAME}"$'\n'
                    ;;
                "modified"|"changed")
                    FILES_TO_MODIFY="${FILES_TO_MODIFY}${CURRENT_FILENAME}"$'\n'
                    ;;
                "removed")
                    FILES_TO_DELETE="${FILES_TO_DELETE}${CURRENT_FILENAME}"$'\n'
                    ;;
            esac
            CURRENT_FILENAME=""
        fi
    fi
done <<< "$RAW_FILES"

ALL_TOUCHED="${FILES_TO_ADD}${FILES_TO_MODIFY}${FILES_TO_DELETE}"
TOUCHED_COUNT=$(echo "$ALL_TOUCHED" | grep -v '^[[:space:]]*$' | wc -l | tr -cd '0-9')
[ -z "$TOUCHED_COUNT" ] && TOUCHED_COUNT=0

if [ "$TOUCHED_COUNT" -eq 0 ]; then
    echo "Notice: Zero file diff between $CURRENT_SHA and $COMMIT_SHA. Nothing to deploy."
    exit 0
fi

echo "Files touched in diff ($TOUCHED_COUNT total):"
[ -n "$FILES_TO_ADD" ] && echo "--- Added ---"$'\n'"$FILES_TO_ADD"
[ -n "$FILES_TO_MODIFY" ] && echo "--- Modified ---"$'\n'"$FILES_TO_MODIFY"
[ -n "$FILES_TO_DELETE" ] && echo "--- Removed ---"$'\n'"$FILES_TO_DELETE"

# ------------------------------------------------------------------------------
# 5. DENY-LIST VALIDATION & EXCLUSIONS
# ------------------------------------------------------------------------------
echo "Checking touched files against deny-list..."
while IFS= read -r f; do
    [ -z "$f" ] && continue
    case "$f" in
        .env*|storage/*|vendor/*|bootstrap/cache/*|public/uploads/*|composer.json|composer.lock|database/migrations/*|.htaccess)
            echo "FATAL: File '$f' matches protected deny-list pattern."
            echo "Direct deployment of infrastructure / config / vendor / migration files is forbidden."
            exit 1
            ;;
    esac
done <<< "$ALL_TOUCHED"
echo "Deny-list check passed: 0 forbidden files touched."

is_excluded_file() {
    local f="$1"
    case "$f" in
        .github/*|tools/*|.gitattributes|.gitignore|README.md)
            return 0
            ;;
        *)
            return 1
            ;;
    esac
}

if [ "$IS_DRY_RUN" -eq 1 ]; then
    echo "Dry-run validation successful. Exiting without making changes."
    exit 0
fi

# ------------------------------------------------------------------------------
# 6. CREATE BACKUP OF OVERWRITTEN / DELETED FILES
# ------------------------------------------------------------------------------
TIMESTAMP=$(date '+%Y%m%d_%H%M%S')
BACKUP_DIR="/home/bamboore/_backups/deploy_${TARGET}_${TIMESTAMP}"
mkdir -p "${BACKUP_DIR}/files"
chmod 700 "$BACKUP_DIR"

echo "Backing up touched files to $BACKUP_DIR..."
while IFS= read -r f; do
    [ -z "$f" ] && continue
    if is_excluded_file "$f"; then
        continue
    fi
    SRC="${TARGET_DIR}/${f}"
    if [ -f "$SRC" ]; then
        DEST="${BACKUP_DIR}/files/${f}"
        mkdir -p "$(dirname "$DEST")"
        cp -p "$SRC" "$DEST"
    fi
done <<< "${FILES_TO_MODIFY}${FILES_TO_DELETE}"

# Create rollback script inside backup dir and link to _deploy
ROLLBACK_SCRIPT="${BACKUP_DIR}/rollback.sh"
cat << 'EOF' > "$ROLLBACK_SCRIPT"
#!/usr/bin/env bash
set -euo pipefail
BACKUP_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
EOF

echo "TARGET_DIR=\"${TARGET_DIR}\"" >> "$ROLLBACK_SCRIPT"
echo "TARGET=\"${TARGET}\"" >> "$ROLLBACK_SCRIPT"
echo "PREV_SHA=\"${CURRENT_SHA}\"" >> "$ROLLBACK_SCRIPT"

cat << 'EOF' >> "$ROLLBACK_SCRIPT"
echo "Rolling back to previous backup: $BACKUP_ROOT"
if [ -d "$BACKUP_ROOT/files" ]; then
    cp -rp "$BACKUP_ROOT/files/." "$TARGET_DIR/"
fi
echo "$PREV_SHA" > "/home/bamboore/.deployed_${TARGET}"
PHP_BIN="/opt/alt/php83/usr/bin/php"
[ ! -x "$PHP_BIN" ] && PHP_BIN="/usr/local/bin/php"
[ ! -x "$PHP_BIN" ] && PHP_BIN="/usr/bin/php"
cd "$TARGET_DIR" && "$PHP_BIN" artisan view:clear 2>/dev/null || true
echo "Rollback completed to commit $PREV_SHA."
EOF

chmod 700 "$ROLLBACK_SCRIPT"
cp -p "$ROLLBACK_SCRIPT" "${DEPLOY_DIR}/rollback_${TARGET}.sh"
echo "Rollback script created at: ${DEPLOY_DIR}/rollback_${TARGET}.sh"

# Retain only the last 10 deploy backups
echo "Pruning old deploy backups (keeping last 10)..."
find /home/bamboore/_backups -maxdepth 1 -name "deploy_${TARGET}_*" -type d | sort | head -n -10 | xargs -r rm -rf || true

# ------------------------------------------------------------------------------
# 7. DOWNLOAD TARBALL & EXTRACT CHANGED FILES
# ------------------------------------------------------------------------------
WORK_DIR=$(mktemp -d "/tmp/deploy_${TARGET}_XXXXXX")
trap 'rm -rf "$WORK_DIR"' EXIT

TAR_FILE="${WORK_DIR}/repo.tar.gz"
echo "Downloading commit archive for $COMMIT_SHA..."
curl -s -f -L -H "Authorization: Bearer ${GITHUB_TOKEN}" \
     -H "Accept: application/vnd.github+json" \
     -H "User-Agent: Bamboo-Deploy-Runner" \
     "https://api.github.com/repos/${REPO}/tarball/${COMMIT_SHA}" -o "$TAR_FILE"

EXTRACT_DIR="${WORK_DIR}/extracted"
mkdir -p "$EXTRACT_DIR"
tar -xzf "$TAR_FILE" -C "$EXTRACT_DIR" --strip-components=1

# Copy added and modified files
echo "Applying new and modified files to $TARGET_DIR..."
while IFS= read -r f; do
    [ -z "$f" ] && continue
    if is_excluded_file "$f"; then
        echo "Skipping non-app excluded file: $f"
        continue
    fi
    SRC="${EXTRACT_DIR}/${f}"
    DEST="${TARGET_DIR}/${f}"
    if [ -f "$SRC" ]; then
        mkdir -p "$(dirname "$DEST")"
        cp -f "$SRC" "$DEST"
    fi
done <<< "${FILES_TO_ADD}${FILES_TO_MODIFY}"

# Delete removed files
if [ -n "$FILES_TO_DELETE" ]; then
    echo "Removing deleted files from $TARGET_DIR..."
    while IFS= read -r f; do
        [ -z "$f" ] && continue
        if is_excluded_file "$f"; then
            continue
        fi
        DEST="${TARGET_DIR}/${f}"
        if [ -f "$DEST" ]; then
            rm -f "$DEST"
        fi
    done <<< "$FILES_TO_DELETE"
fi

# ------------------------------------------------------------------------------
# 8. POST-DEPLOY CACHE CLEAR & SMOKE TEST
# ------------------------------------------------------------------------------
PHP_BIN="/opt/alt/php83/usr/bin/php"
[ ! -x "$PHP_BIN" ] && PHP_BIN="/usr/local/bin/php"
[ ! -x "$PHP_BIN" ] && PHP_BIN="/usr/bin/php"

echo "Clearing compiled views: $PHP_BIN artisan view:clear..."
(cd "$TARGET_DIR" && "$PHP_BIN" artisan view:clear) || true

# Run smoke test
echo "Running automated smoke test..."
SMOKE_ARGS=()
if [ "$TARGET" = "staging" ] && [ -f "$STAGING_AUTH_FILE" ]; then
    export SMOKE_AUTH=$(tr -d ' \r\n' < "$STAGING_AUTH_FILE")
fi

SMOKE_SCRIPT="/home/bamboore/_deploy/smoke_test.sh"
[ ! -f "$SMOKE_SCRIPT" ] && SMOKE_SCRIPT="/home/bamboore/staging.bamboorestaurant.vn/tools/smoke_test.sh"
[ ! -f "$SMOKE_SCRIPT" ] && SMOKE_SCRIPT="${TARGET_DIR}/tools/smoke_test.sh"

SMOKE_EXIT=0
if [ -f "$SMOKE_SCRIPT" ]; then
    /bin/bash "$SMOKE_SCRIPT" "$SITE_URL" || SMOKE_EXIT=$?
else
    echo "Warning: smoke_test.sh not found at $SMOKE_SCRIPT; skipping test."
fi

if [ "$SMOKE_EXIT" -ne 0 ]; then
    echo "FATAL: Smoke test failed after deployment (exit code $SMOKE_EXIT)!"
    echo "Initiating automatic rollback..."
    /bin/bash "${DEPLOY_DIR}/rollback_${TARGET}.sh"
    echo "Automatic rollback completed."
    exit 1
fi

# ------------------------------------------------------------------------------
# 9. UPDATE STATE MARKER
# ------------------------------------------------------------------------------
echo "$COMMIT_SHA" > "$MARKER_FILE"
chmod 600 "$MARKER_FILE"

echo "================================================================================"
echo " DEPLOYMENT SUCCESSFUL: $TARGET is now at commit $COMMIT_SHA"
echo " Marker updated: $MARKER_FILE"
echo "================================================================================"
exit 0
