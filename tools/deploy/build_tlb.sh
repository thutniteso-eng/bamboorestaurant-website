#!/usr/bin/env bash
#
# tools/deploy/build_tlb.sh
# Temporary Local Build (TLB) script for Bamboo Restaurant static site (AG-018)
#
# Usage:
#   ./tools/deploy/build_tlb.sh <preview|production> [commit_sha]
#

set -euo pipefail
export MSYS_NO_PATHCONV=1

TARGET="${1:-}"
if [ "$TARGET" != "preview" ] && [ "$TARGET" != "production" ]; then
    echo "Usage: $0 <preview|production> [commit_sha]"
    exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "${SCRIPT_DIR}/../.." && pwd)"
SITE_DIR="${REPO_ROOT}/site"

cd "$REPO_ROOT"

COMMIT_SHA="${2:-}"
if [ -z "$COMMIT_SHA" ]; then
    COMMIT_SHA=$(git rev-parse HEAD)
fi

SHORT_SHA="${COMMIT_SHA:0:7}"
echo "================================================================================"
echo " BAMBOO RESTAURANT - TEMPORARY LOCAL BUILD (TLB)"
echo " Target:      ${TARGET}"
echo " Commit SHA:  ${COMMIT_SHA} (${SHORT_SHA})"
echo " Date & Time: $(date -u '+%Y-%m-%d %H:%M:%S UTC')"
echo "================================================================================"

# Verify repo is clean or commit is checked out
CURRENT_HEAD=$(git rev-parse HEAD)
if [ "$CURRENT_HEAD" != "$COMMIT_SHA" ]; then
    echo "Notice: git HEAD (${CURRENT_HEAD}) differs from target SHA (${COMMIT_SHA})."
    echo "Checking out ${COMMIT_SHA}..."
    git checkout "$COMMIT_SHA"
fi

STATUS_CLEAN=$(git status --porcelain site/)
if [ -n "$STATUS_CLEAN" ]; then
    echo "FATAL: site/ directory has uncommitted modifications:"
    echo "$STATUS_CLEAN"
    exit 1
fi

cd "$SITE_DIR"

# 1. Clean previous build output
rm -rf dist lhci-reports

# 2. Set environment variables based on target
if [ "$TARGET" = "production" ]; then
    export PUBLIC_API_BASE="https://bamboorestaurant.vn/api/public/v1"
    export PUBLIC_SITE_ENV="production"
    export PUBLIC_SITE_URL="https://bamboorestaurant.vn"
else
    export PUBLIC_API_BASE="https://staging.bamboorestaurant.vn/api/public/v1"
    export PUBLIC_SITE_ENV="preview"
    export PUBLIC_SITE_URL="https://preview.bamboorestaurant.vn"
fi

echo "Environment configured for '${TARGET}':"
echo "  PUBLIC_API_BASE=${PUBLIC_API_BASE}"
echo "  PUBLIC_SITE_ENV=${PUBLIC_SITE_ENV}"
echo "  PUBLIC_SITE_URL=${PUBLIC_SITE_URL}"

# 3. Install dependencies
echo "--- Step 1: npm ci ---"
npm ci

# 4. i18n & unit tests check
echo "--- Step 2: i18n & unit tests verification ---"
npm run i18n:check
npm test

# 5. Build static site
echo "--- Step 3: Astro build ---"
npm run build

# 6. Generate build-meta.json
echo "--- Step 4: Write build-meta.json ---"
MENU_ETAG=""
SITE_ETAG=""
if command -v curl >/dev/null 2>&1; then
    MENU_ETAG=$(curl -sfI "https://bamboorestaurant.vn/api/public/v1/menu?lang=en" 2>/dev/null | awk -F': ' 'tolower($1)=="etag"{print $2}' | tr -d '\r"' || true)
    SITE_ETAG=$(curl -sfI "https://bamboorestaurant.vn/api/public/v1/site" 2>/dev/null | awk -F': ' 'tolower($1)=="etag"{print $2}' | tr -d '\r"' || true)
fi

cat <<EOF > dist/build-meta.json
{
  "commit": "${COMMIT_SHA}",
  "env": "${TARGET}",
  "builder": "local-tlb",
  "built_at": "$(date -u +%FT%TZ)",
  "menu_etag": "${MENU_ETAG}",
  "site_etag": "${SITE_ETAG}"
}
EOF
cat dist/build-meta.json
echo ""

# 7. Pre-zip verification guards
echo "--- Step 5: Pre-zip Verification Guards ---"
if [ "$TARGET" = "production" ]; then
    if grep -qE '^[[:space:]]*Disallow:[[:space:]]*/[[:space:]]*$' dist/robots.txt; then
        echo "FATAL: dist/robots.txt contains root 'Disallow: /'."
        exit 1
    fi
    if ! grep -qE '^[[:space:]]*Allow:[[:space:]]*/[[:space:]]*$' dist/robots.txt; then
        echo "FATAL: dist/robots.txt missing 'Allow: /'."
        exit 1
    fi
    if grep -qi "noindex" dist/index.html; then
        echo "FATAL: dist/index.html contains 'noindex'."
        exit 1
    fi
    if ! grep -q 'rel="canonical" href="https://bamboorestaurant.vn' dist/index.html; then
        echo "FATAL: dist/index.html canonical link does not point to https://bamboorestaurant.vn."
        exit 1
    fi
    if ! grep -q 'data-api-base="https://bamboorestaurant.vn/api/public/v1"' dist/book/index.html; then
        echo "FATAL: dist/book/index.html does not point data-api-base to production API."
        exit 1
    fi
    if grep -rq "staging\.bamboorestaurant\.vn/api" dist/; then
        echo "FATAL: dist contains references to staging API."
        exit 1
    fi
    echo "Production pre-zip guards PASSED."
else
    if ! grep -qE '^[[:space:]]*Disallow:[[:space:]]*/[[:space:]]*$' dist/robots.txt; then
        echo "FATAL: dist/robots.txt does not contain root 'Disallow: /'."
        exit 1
    fi
    if ! grep -qi "noindex" dist/index.html; then
        echo "FATAL: dist/index.html does not contain 'noindex'."
        exit 1
    fi
    echo "Preview pre-zip guards PASSED."
fi

# 8. Start preview server & run Mobile QA
echo "--- Step 6: Mobile QA ---"
npx astro preview --port 4321 &
PREVIEW_PID=$!
cleanup_server() {
    kill $PREVIEW_PID 2>/dev/null || true
    if command -v taskkill >/dev/null 2>&1; then
        taskkill //F //PID $PREVIEW_PID 2>/dev/null || true
    fi
}
trap cleanup_server EXIT

for i in {1..30}; do
    if curl -s -o /dev/null http://localhost:4321/; then
        echo "Preview server is ready on port 4321."
        break
    fi
    sleep 1
done

QA_PAGES='/,/menu/,/book/,/beach/,/family/,/getting-here/,/questions/,/privacy/,/404.html,/vi/,/vi/menu/,/vi/book/,/ru/,/ru/menu/,/ru/book/,/ja/,/ja/menu/,/ja/book/' npm run qa

# 9. Lighthouse CI
echo "--- Step 7: Lighthouse CI Audit ---"
npm run lhci

# Kill preview server
cleanup_server
trap - EXIT

# 10. Package dist
echo "--- Step 8: Package Dist Artifact ---"
ZIP_NAME="site-dist-${COMMIT_SHA}.zip"
ZIP_PATH="${SITE_DIR}/${ZIP_NAME}"
SHA_PATH="${ZIP_PATH}.sha256"

rm -f "$ZIP_PATH" "$SHA_PATH"
if command -v zip >/dev/null 2>&1; then
    (cd dist && zip -rq "$ZIP_PATH" .)
elif command -v python >/dev/null 2>&1; then
    (cd "$SITE_DIR" && python -c "
import os, zipfile, sys
zip_path = sys.argv[1]
with zipfile.ZipFile(zip_path, 'w', zipfile.ZIP_DEFLATED) as z:
    for root, dirs, files in os.walk('dist'):
        for f in files:
            p = os.path.join(root, f)
            arcname = os.path.relpath(p, 'dist').replace('\\\\', '/')
            z.write(p, arcname)
" "$ZIP_NAME")
elif command -v python3 >/dev/null 2>&1; then
    (cd "$SITE_DIR" && python3 -c "
import os, zipfile, sys
zip_path = sys.argv[1]
with zipfile.ZipFile(zip_path, 'w', zipfile.ZIP_DEFLATED) as z:
    for root, dirs, files in os.walk('dist'):
        for f in files:
            p = os.path.join(root, f)
            arcname = os.path.relpath(p, 'dist').replace('\\\\', '/')
            z.write(p, arcname)
" "$ZIP_NAME")
elif [ -x "/c/Windows/system32/tar.exe" ]; then
    (cd "$SITE_DIR" && /c/Windows/system32/tar.exe -a -cf "$ZIP_NAME" -C dist .)
else
    echo "FATAL: No suitable archiver (zip, python, python3, /c/Windows/system32/tar.exe) found."
    exit 1
fi

# Compute SHA256 (format: <hash>  <filename>)
if command -v sha256sum >/dev/null 2>&1; then
    (cd "$SITE_DIR" && sha256sum "$ZIP_NAME" > "$SHA_PATH")
else
    HASH=$(node -e "const crypto = require('crypto'), fs = require('fs'); const hash = crypto.createHash('sha256').update(fs.readFileSync(process.argv[1])).digest('hex'); console.log(hash);" "$ZIP_PATH")
    echo "${HASH}  ${ZIP_NAME}" > "$SHA_PATH"
fi

# Verify zip
unzip -tq "$ZIP_PATH"
echo "Verified zip integrity: ${ZIP_PATH}"
echo "SHA256: $(cat "$SHA_PATH")"

echo "================================================================================"
echo " TLB BUILD COMPLETED SUCCESSFULLY"
echo " Target:   ${TARGET}"
echo " Zip:      ${ZIP_PATH}"
echo " Checksum: ${SHA_PATH}"
echo "================================================================================"
