#!/usr/bin/env bash
#
# tools/smoke_test.sh
# Automated read-only smoke tests for Bamboo Restaurant website.
#
# Usage:
#   tools/smoke_test.sh <BASE_URL>
#
# Environment Variables:
#   SMOKE_AUTH        Optional HTTP Basic Auth (user:password)
#   SMOKE_TABLE_CODE  Table code for QR test (default: table-01)
#

set -euo pipefail

BASE_URL="${1:-}"
if [ -z "$BASE_URL" ]; then
    echo "Usage: $0 <BASE_URL>"
    echo "Example: $0 https://bamboorestaurant.vn"
    exit 1
fi

# Remove trailing slash from BASE_URL if present
BASE_URL="${BASE_URL%/}"

TABLE_CODE="${SMOKE_TABLE_CODE:-table-01}"

# Configure curl auth arguments without echoing credentials
CURL_ARGS=(-s -k -L --max-time 15)
if [ -n "${SMOKE_AUTH:-}" ]; then
    CURL_ARGS+=(-u "$SMOKE_AUTH")
fi

echo "================================================================================"
echo " BAMBOO RESTAURANT - SMOKE TEST RUNNER"
echo " Target Base URL: $BASE_URL"
echo " Date & Time:     $(date -u '+%Y-%m-%d %H:%M:%S UTC')"
echo " Auth Configured: $([ -n "${SMOKE_AUTH:-}" ] && echo "YES ([REDACTED])" || echo "NO")"
echo " Table Code:      $TABLE_CODE"
echo "================================================================================"
echo ""

TOTAL_FAILURES=0

# ------------------------------------------------------------------------------
# 1. HTTP STATUS ENDPOINT CHECKS
# ------------------------------------------------------------------------------
echo "--- 1. HTTP Endpoint Status Checks ---"
printf "%-36s | %-16s | %-8s | %-8s\n" "Endpoint Path" "Expected Status" "Actual" "Result"
printf -- "-------------------------------------+------------------+----------+---------\n"

check_endpoint() {
    local path="$1"
    local expected="$2"
    local url="${BASE_URL}${path}"

    local code
    code=$(curl "${CURL_ARGS[@]}" -o /dev/null -w "%{http_code}" "$url" 2>/dev/null || echo "000")

    local ok=0
    case "$expected" in
        "200")
            [ "$code" = "200" ] && ok=1
            ;;
        "200|302")
            { [ "$code" = "200" ] || [ "$code" = "302" ]; } && ok=1
            ;;
        *)
            [ "$code" = "$expected" ] && ok=1
            ;;
    esac

    local result_str="PASS"
    if [ "$ok" -ne 1 ]; then
        result_str="FAIL"
        TOTAL_FAILURES=$((TOTAL_FAILURES + 1))
    fi

    printf "%-36s | %-16s | %-8s | %-8s\n" "$path" "$expected" "$code" "$result_str"
}

check_endpoint "/" "200"
check_endpoint "/?lang=en" "200"
check_endpoint "/?lang=vi" "200"
check_endpoint "/?lang=fr" "200"
check_endpoint "/?lang=de" "200"
check_endpoint "/?lang=ru" "200"
check_endpoint "/?lang=ko" "200"
check_endpoint "/?lang=ja" "200"
check_endpoint "/?lang=zh" "200"
check_endpoint "/pos" "200|302"
check_endpoint "/admin" "200|302"
check_endpoint "/t/${TABLE_CODE}" "200"

echo ""

# ------------------------------------------------------------------------------
# 2. FORBIDDEN STRINGS CONTENT SCAN ON HOMEPAGE
# ------------------------------------------------------------------------------
echo "--- 2. Forbidden Strings Content Scan on / ---"
printf "%-36s | %-16s | %-8s | %-8s\n" "Forbidden Pattern" "Max Allowed" "Actual" "Result"
printf -- "-------------------------------------+------------------+----------+---------\n"

NOCACHE_PARAM="smoke_$(date +%s)"
HOME_HTML=$(curl "${CURL_ARGS[@]}" "${BASE_URL}/?nocache=${NOCACHE_PARAM}" 2>/dev/null || true)

if [ -z "$HOME_HTML" ]; then
    echo "ERROR: Failed to retrieve homepage HTML for content scan!"
    TOTAL_FAILURES=$((TOTAL_FAILURES + 1))
fi

check_forbidden_string() {
    local name="$1"
    local regex="$2"
    local target_text="$3"

    local matches
    matches=$(echo "$target_text" | grep -E -o -i "$regex" || true)

    local hits=0
    if [ -n "$matches" ]; then
        hits=$(echo "$matches" | wc -l | tr -cd '0-9')
        [ -z "$hits" ] && hits=0
    fi

    local result_str="PASS"
    if [ "$hits" -ne 0 ]; then
        result_str="FAIL"
        TOTAL_FAILURES=$((TOTAL_FAILURES + 1))
    fi

    printf "%-36s | %-16s | %-8s | %-8s\n" "$name" "0" "$hits" "$result_str"
}

check_forbidden_string "Khung Giờ Vàng" "Khung Gi[ờo] V[àa]ng" "$HOME_HTML"
check_forbidden_string "Happy Hour" "Happy Hour" "$HOME_HTML"
check_forbidden_string "Khoản đặt cọc" "Kho[ảa]n [đd][ặa]t c[ọo]c" "$HOME_HTML"
check_forbidden_string "4.9/5" "4\.9[ /]*5" "$HOME_HTML"
check_forbidden_string "10:00 AM – 11:00 PM" "10:00[ ]*AM[ –-]+11:00[ ]*PM" "$HOME_HTML"
check_forbidden_string "đánh bắt trong ngày" "[đd][áa]nh b[ắa]t trong ng[àa]y" "$HOME_HTML"

# Visible text only for 'Live Lobster' (exclude <script> tags which hold lookup dictionary keys)
STRIPPED_HTML=$(echo "$HOME_HTML" | sed -e '/<script/,/<\/script>/d' -e 's/<[^>]*>/ /g')
check_forbidden_string "Live Lobster (visible text)" "Live Lobster" "$STRIPPED_HTML"

echo ""
echo "================================================================================"
if [ "$TOTAL_FAILURES" -eq 0 ]; then
    echo " OVERALL RESULT: ALL CHECKS PASSED (0 failures)"
    echo "================================================================================"
    exit 0
else
    echo " OVERALL RESULT: FAILED ($TOTAL_FAILURES failure(s) detected)"
    echo "================================================================================"
    exit 1
fi
