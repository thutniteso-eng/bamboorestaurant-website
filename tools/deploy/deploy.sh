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
SMOKE_SCRIPT="${DEPLOY_DIR}/smoke_test.sh"
LOCK_FILE="${DEPLOY_DIR}/.lock"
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
# 2. PHP CLI & PRE-FLIGHT CHECKS
# ------------------------------------------------------------------------------
PHP_BIN="/opt/alt/php83/usr/bin/php"
[ ! -x "$PHP_BIN" ] && PHP_BIN="/usr/local/bin/php"
[ ! -x "$PHP_BIN" ] && PHP_BIN="/usr/bin/php"

if [ ! -x "$PHP_BIN" ]; then
    echo "FATAL: No suitable PHP CLI binary found on server."
    exit 1
fi

# Pre-check smoke test script existence & executability
if [ ! -f "$SMOKE_SCRIPT" ] || [ ! -x "$SMOKE_SCRIPT" ]; then
    echo "FATAL: Required smoke test script not found or not executable at '$SMOKE_SCRIPT'."
    echo "Deployment aborted."
    exit 1
fi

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
echo " PHP CLI Binary:     $PHP_BIN"
echo " Date & Time:        $(date -u '+%Y-%m-%d %H:%M:%S UTC')"
echo "================================================================================"

# ------------------------------------------------------------------------------
# 3. DISK GUARD CHECK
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
# 4. GITHUB TOKEN & API SETUP (Token hidden from ps)
# ------------------------------------------------------------------------------
if [ ! -f "$TOKEN_FILE" ]; then
    echo "FATAL: GitHub read-only token file '$TOKEN_FILE' not found."
    exit 1
fi

WORK_DIR=$(mktemp -d "/tmp/deploy_${TARGET}_XXXXXX")
chmod 700 "$WORK_DIR"
trap 'rm -rf "$WORK_DIR"' EXIT

CURL_HDR_FILE="${WORK_DIR}/auth_header.txt"
echo "Authorization: Bearer $(tr -d ' \r\n' < "$TOKEN_FILE")" > "$CURL_HDR_FILE"
chmod 600 "$CURL_HDR_FILE"

gh_api() {
    local endpoint="$1"
    curl -s -f -H @"$CURL_HDR_FILE" \
         -H "Accept: application/vnd.github+json" \
         -H "User-Agent: Bamboo-Deploy-Runner" \
         "https://api.github.com/repos/${REPO}${endpoint}"
}

# ------------------------------------------------------------------------------
# 5. VERIFY COMMIT REACHABILITY FROM REQUIRED BRANCH (Parsed via PHP)
# ------------------------------------------------------------------------------
echo "Verifying reachability of $COMMIT_SHA from branch '$REQUIRED_BRANCH'..."
COMPARE_RAW=$(gh_api "/compare/${REQUIRED_BRANCH}...${COMMIT_SHA}" || true)

if [ -z "$COMPARE_RAW" ]; then
    echo "FATAL: Failed to query GitHub API for branch comparison (empty response or API error)."
    exit 1
fi

REACH_PARSE=$("$PHP_BIN" -r '
    $data = json_decode(file_get_contents("php://stdin"), true);
    if (!is_array($data)) {
        fwrite(STDERR, "ERROR: Invalid JSON from reachability API\n");
        exit(1);
    }
    $status = $data["status"] ?? "";
    $ahead = isset($data["ahead_by"]) ? (int)$data["ahead_by"] : -1;
    echo $status . "\t" . $ahead . "\n";
' <<< "$COMPARE_RAW" || echo "")

if [ -z "$REACH_PARSE" ]; then
    echo "FATAL: Failed to parse reachability compare response."
    exit 1
fi

REACH_STATUS=$(echo "$REACH_PARSE" | awk -F'\t' '{print $1}')
AHEAD_BY=$(echo "$REACH_PARSE" | awk -F'\t' '{print $2}')

if [ "$AHEAD_BY" -lt 0 ] || [ -z "$REACH_STATUS" ]; then
    echo "FATAL: Could not evaluate reachability from GitHub compare API."
    exit 1
fi

# If ahead_by == 0 and status is behind/identical, commit is in branch history
if [ "$AHEAD_BY" -ne 0 ] && [ "$REACH_STATUS" != "identical" ] && [ "$REACH_STATUS" != "behind" ]; then
    if [ "$IS_DRY_RUN" -eq 1 ]; then
        echo "WARNING (dry-run): Target commit $COMMIT_SHA is NOT reachable from branch '$REQUIRED_BRANCH' (status: $REACH_STATUS, ahead_by: $AHEAD_BY)."
        echo "Proceeding with dry-run diff computation..."
    else
        echo "FATAL: Target commit $COMMIT_SHA is NOT reachable from branch '$REQUIRED_BRANCH' (status: $REACH_STATUS, ahead_by: $AHEAD_BY)."
        echo "Deployment refused: code must be merged into '$REQUIRED_BRANCH' first."
        exit 1
    fi
else
    echo "Verified: $COMMIT_SHA is reachable from '$REQUIRED_BRANCH' (status: $REACH_STATUS, ahead_by: $AHEAD_BY)."
fi

# ------------------------------------------------------------------------------
# 6. COMPUTE CHANGED FILES SINCE CURRENT DEPLOYED COMMIT (Parsed via PHP)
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
DIFF_RAW=$(gh_api "/compare/${CURRENT_SHA}...${COMMIT_SHA}" || true)

if [ -z "$DIFF_RAW" ]; then
    echo "FATAL: Failed to query diff from GitHub API (empty response or API error)."
    exit 1
fi

# Parse files array with PHP: handles renames (Fix 1) and 300 truncation limit (Fix 3)
DIFF_PARSED_FILE="${WORK_DIR}/diff_parsed.tsv"
DIFF_ERR_FILE="${WORK_DIR}/diff_err.txt"

"$PHP_BIN" -r '
    $raw = file_get_contents("php://stdin");
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        fwrite(STDERR, "FATAL: Invalid JSON response from GitHub compare API.\n");
        exit(1);
    }
    $files = $data["files"] ?? [];
    $total_files = count($files);

    // Fix 3: Abort if truncated or >= 300 files
    if ($total_files >= 300) {
        fwrite(STDERR, "FATAL: Diff contains {$total_files} files (>= 300 GitHub compare limit). Automatic deployment aborted.\n");
        exit(2);
    }

    foreach ($files as $f) {
        $status = $f["status"] ?? "";
        $filename = $f["filename"] ?? "";
        $prev = $f["previous_filename"] ?? "";

        if ($status === "added") {
            echo "ADD\t" . $filename . "\t\n";
        } elseif ($status === "modified" || $status === "changed") {
            echo "MOD\t" . $filename . "\t\n";
        } elseif ($status === "removed") {
            echo "DEL\t" . $filename . "\t\n";
        } elseif ($status === "renamed") {
            // Fix 1: Renamed file -> ADD new filename, DEL previous_filename
            echo "REN_ADD\t" . $filename . "\t" . $prev . "\n";
            echo "REN_DEL\t" . $prev . "\t" . $filename . "\n";
        }
    }
' <<< "$DIFF_RAW" > "$DIFF_PARSED_FILE" 2> "$DIFF_ERR_FILE" || DIFF_EXIT=$?

DIFF_EXIT=${DIFF_EXIT:-0}
if [ "$DIFF_EXIT" -ne 0 ]; then
    cat "$DIFF_ERR_FILE"
    exit "$DIFF_EXIT"
fi

FILES_TO_ADD=""
FILES_TO_MODIFY=""
FILES_TO_DELETE=""
ALL_TOUCHED_PATHS=""

while IFS=$'\t' read -r action fname extra; do
    [ -z "$action" ] && continue
    case "$action" in
        "ADD"|"REN_ADD")
            FILES_TO_ADD="${FILES_TO_ADD}${fname}"$'\n'
            ALL_TOUCHED_PATHS="${ALL_TOUCHED_PATHS}${fname}"$'\n'
            ;;
        "MOD")
            FILES_TO_MODIFY="${FILES_TO_MODIFY}${fname}"$'\n'
            ALL_TOUCHED_PATHS="${ALL_TOUCHED_PATHS}${fname}"$'\n'
            ;;
        "DEL"|"REN_DEL")
            FILES_TO_DELETE="${FILES_TO_DELETE}${fname}"$'\n'
            ALL_TOUCHED_PATHS="${ALL_TOUCHED_PATHS}${fname}"$'\n'
            ;;
    esac
done < "$DIFF_PARSED_FILE"

TOUCHED_COUNT=$(echo "$ALL_TOUCHED_PATHS" | grep -v '^[[:space:]]*$' | wc -l | tr -cd '0-9')
[ -z "$TOUCHED_COUNT" ] && TOUCHED_COUNT=0

if [ "$TOUCHED_COUNT" -eq 0 ]; then
    echo "Notice: Zero file diff between $CURRENT_SHA and $COMMIT_SHA. Nothing to deploy."
    exit 0
fi

echo "Files touched in diff ($TOUCHED_COUNT total):"
[ -n "$FILES_TO_ADD" ] && echo "--- Added / Renamed Target ---"$'\n'"$FILES_TO_ADD"
[ -n "$FILES_TO_MODIFY" ] && echo "--- Modified ---"$'\n'"$FILES_TO_MODIFY"
[ -n "$FILES_TO_DELETE" ] && echo "--- Removed / Renamed Source ---"$'\n'"$FILES_TO_DELETE"

# ------------------------------------------------------------------------------
# 7. DENY-LIST VALIDATION & EXCLUSION FILTERING
# ------------------------------------------------------------------------------
echo "Checking touched files against deny-list..."
while IFS= read -r f; do
    [ -z "$f" ] && continue
    case "$f" in
        .htaccess)
            echo "WARNING: .htaccess changed in this release; it is never auto-deployed — apply/verify manually via a ticket."
            ;;
        .env*|storage/*|vendor/*|bootstrap/cache/*|public/uploads/*|composer.json|composer.lock|database/migrations/*)
            echo "FATAL: File '$f' matches protected deny-list pattern."
            echo "Direct deployment of infrastructure / config / vendor / migration files is forbidden."
            exit 1
            ;;
    esac
done <<< "$ALL_TOUCHED_PATHS"
echo "Deny-list check passed: 0 forbidden files touched."

is_excluded_file() {
    local f="$1"
    case "$f" in
        .github/*|tools/*|site/*|.gitattributes|.gitignore|README.md|.htaccess)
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
# 8. CREATE BACKUP & RECORD ADDED FILES FOR ROLLBACK (Fix 2)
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

# Record non-excluded added files in added.txt (Fix 2)
ADDED_RECORD="${BACKUP_DIR}/added.txt"
touch "$ADDED_RECORD"
while IFS= read -r f; do
    [ -z "$f" ] && continue
    if is_excluded_file "$f"; then
        continue
    fi
    echo "$f" >> "$ADDED_RECORD"
done <<< "$FILES_TO_ADD"
chmod 600 "$ADDED_RECORD"

# Create rollback script inside backup dir and link to _deploy
ROLLBACK_SCRIPT="${BACKUP_DIR}/rollback.sh"
cat << 'EOF' > "$ROLLBACK_SCRIPT"
#!/usr/bin/env bash
set -euo pipefail
EOF

echo "BACKUP_ROOT=\"${BACKUP_DIR}\"" >> "$ROLLBACK_SCRIPT"
echo "TARGET_DIR=\"${TARGET_DIR}\"" >> "$ROLLBACK_SCRIPT"
echo "TARGET=\"${TARGET}\"" >> "$ROLLBACK_SCRIPT"
echo "PREV_SHA=\"${CURRENT_SHA}\"" >> "$ROLLBACK_SCRIPT"
echo "PHP_BIN=\"${PHP_BIN}\"" >> "$ROLLBACK_SCRIPT"

cat << 'EOF' >> "$ROLLBACK_SCRIPT"
echo "Rolling back to previous backup: $BACKUP_ROOT"
# 1. Restore backed-up files
if [ -d "$BACKUP_ROOT/files" ]; then
    cp -rp "$BACKUP_ROOT/files/." "$TARGET_DIR/"
fi

# 2. Delete added files (Fix 2)
if [ -f "$BACKUP_ROOT/added.txt" ]; then
    while IFS= read -r f; do
        [ -z "$f" ] && continue
        TARGET_FILE="${TARGET_DIR}/${f}"
        if [ -f "$TARGET_FILE" ]; then
            echo "Rollback removing added file: $f"
            rm -f "$TARGET_FILE"
        fi
    done < "$BACKUP_ROOT/added.txt"
fi

# 3. Restore state marker and clear cache
echo "$PREV_SHA" > "/home/bamboore/.deployed_${TARGET}"
chmod 600 "/home/bamboore/.deployed_${TARGET}"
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
# 9. DOWNLOAD TARBALL & EXTRACT CHANGED FILES
# ------------------------------------------------------------------------------
TAR_FILE="${WORK_DIR}/repo.tar.gz"
echo "Downloading commit archive for $COMMIT_SHA..."
curl -s -f -L -H @"$CURL_HDR_FILE" \
     -H "Accept: application/vnd.github+json" \
     -H "User-Agent: Bamboo-Deploy-Runner" \
     "https://api.github.com/repos/${REPO}/tarball/${COMMIT_SHA}" -o "$TAR_FILE"

EXTRACT_DIR="${WORK_DIR}/extracted"
mkdir -p "$EXTRACT_DIR"
tar -xzf "$TAR_FILE" -C "$EXTRACT_DIR" --strip-components=1

# Copy added and modified files (skip excluded)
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

# Delete removed files (skip excluded)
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
# 10. POST-DEPLOY CACHE CLEAR & SMOKE TEST
# ------------------------------------------------------------------------------
echo "Clearing compiled views: $PHP_BIN artisan view:clear..."
(cd "$TARGET_DIR" && "$PHP_BIN" artisan view:clear) || true

# Run smoke test
echo "Running automated smoke test..."
if [ "$TARGET" = "staging" ] && [ -f "$STAGING_AUTH_FILE" ]; then
    export SMOKE_AUTH=$(tr -d ' \r\n' < "$STAGING_AUTH_FILE")
fi

SMOKE_EXIT=0
/bin/bash "$SMOKE_SCRIPT" "$SITE_URL" || SMOKE_EXIT=$?

if [ "$SMOKE_EXIT" -ne 0 ]; then
    echo "FATAL: Smoke test failed after deployment (exit code $SMOKE_EXIT)!"
    echo "Initiating automatic rollback..."
    /bin/bash "${DEPLOY_DIR}/rollback_${TARGET}.sh"
    echo "Automatic rollback completed."
    exit 1
fi

# ------------------------------------------------------------------------------
# 11. UPDATE STATE MARKER
# ------------------------------------------------------------------------------
echo "$COMMIT_SHA" > "$MARKER_FILE"
chmod 600 "$MARKER_FILE"

echo "================================================================================"
echo " DEPLOYMENT SUCCESSFUL: $TARGET is now at commit $COMMIT_SHA"
echo " Marker updated: $MARKER_FILE"
echo "================================================================================"
exit 0
