#!/bin/bash

###############################################################################
# Magento Connectivity Verification Script
#
# This script performs a comprehensive connectivity check to verify that
# the Magento instance is accessible and the Abandoned Cart API is working.
#
# Usage: ./check-magento-connectivity.sh
###############################################################################

set -e  # Exit on error (we'll handle errors ourselves)

# Color codes for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
CYAN='\033[0;36m'
BOLD='\033[1m'
RESET='\033[0m'

# Track overall success
ALL_PASSED=true

# Helper functions
print_header() {
    echo -e "\n${BOLD}${CYAN}================================================================${RESET}"
    echo -e "${BOLD}${CYAN}$1${RESET}"
    echo -e "${BOLD}${CYAN}================================================================${RESET}\n"
}

print_section() {
    echo -e "\n${BOLD}${BLUE}--- $1 ---${RESET}\n"
}

print_success() {
    echo -e "${GREEN}✓${RESET} $1"
}

print_error() {
    echo -e "${RED}✗${RESET} $1"
    ALL_PASSED=false
}

print_warning() {
    echo -e "${YELLOW}⚠${RESET} $1"
}

print_info() {
    echo -e "${BLUE}ℹ${RESET} $1"
}

# Check if .env file exists
print_header "MAGENTO CONNECTIVITY CHECK"

SCRIPT_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )"
ENV_FILE="$SCRIPT_DIR/.env"

print_section "Step 1: Environment Configuration"

if [ ! -f "$ENV_FILE" ]; then
    print_error ".env file not found at: $ENV_FILE"
    print_info "Create .env file with the following variables:"
    echo "  MAGENTO_BASE_URL=http://localhost:8081"
    echo "  MAGENTO_ADMIN_USERNAME=admin"
    echo "  MAGENTO_ADMIN_PASSWORD=admin123"
    exit 1
fi

print_success ".env file found"

# Load environment variables
set -a
source "$ENV_FILE"
set +a

# Display configuration
print_info "Configuration loaded:"
echo "  MAGENTO_BASE_URL: ${MAGENTO_BASE_URL:-[NOT SET]}"
echo "  MAGENTO_ADMIN_USERNAME: ${MAGENTO_ADMIN_USERNAME:-[NOT SET]}"
echo "  MAGENTO_ADMIN_PASSWORD: $([ -n "$MAGENTO_ADMIN_PASSWORD" ] && echo '[SET]' || echo '[NOT SET]')"
echo "  STORE_ID: ${STORE_ID:-1}"

# Validate required variables
if [ -z "$MAGENTO_BASE_URL" ]; then
    print_error "MAGENTO_BASE_URL is not set in .env file"
    exit 1
fi

if [ -z "$MAGENTO_ADMIN_USERNAME" ] || [ -z "$MAGENTO_ADMIN_PASSWORD" ]; then
    print_error "Admin credentials are not set in .env file"
    exit 1
fi

print_success "Configuration is valid"

# Test 1: Basic connectivity
print_section "Step 2: Basic HTTP Connectivity"

print_info "Testing connection to: $MAGENTO_BASE_URL/"

if curl -sSf -o /dev/null -w "HTTP Status: %{http_code}\nResponse Time: %{time_total}s\n" \
    --max-time 10 \
    --insecure \
    "$MAGENTO_BASE_URL/" 2>/dev/null; then
    print_success "Magento is accessible"
else
    EXIT_CODE=$?
    print_error "Failed to connect to Magento"

    case $EXIT_CODE in
        7)
            print_error "Connection refused - is Magento running on port 8081?"
            print_info "Try: docker ps | grep magento"
            print_info "Or: lsof -i :8081"
            ;;
        28)
            print_error "Connection timeout - Magento is not responding"
            ;;
        6)
            print_error "Could not resolve host - check MAGENTO_BASE_URL"
            ;;
        *)
            print_error "curl error code: $EXIT_CODE"
            ;;
    esac

    print_warning "Attempting to get more details..."
    curl -v "$MAGENTO_BASE_URL/" 2>&1 | head -20 || true
    exit 1
fi

# Test 2: REST API availability (no auth)
print_section "Step 3: REST API Availability"

print_info "Testing endpoint: /rest/V1/store/storeConfigs"

RESPONSE=$(curl -s -w "\n%{http_code}" \
    --max-time 10 \
    --insecure \
    "$MAGENTO_BASE_URL/rest/V1/store/storeConfigs")

HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')

if [ "$HTTP_CODE" = "200" ]; then
    print_success "REST API is accessible (HTTP $HTTP_CODE)"

    # Try to parse store info
    STORE_COUNT=$(echo "$BODY" | grep -o '"code"' | wc -l || echo "0")
    if [ "$STORE_COUNT" -gt 0 ]; then
        print_info "Found $STORE_COUNT store configuration(s)"
    fi
else
    print_error "REST API returned HTTP $HTTP_CODE"
    print_info "Response: ${BODY:0:200}"
fi

# Test 3: Admin token generation
print_section "Step 4: Admin Authentication"

print_info "Requesting admin token..."

TOKEN_RESPONSE=$(curl -s -w "\n%{http_code}" \
    --max-time 10 \
    --insecure \
    -X POST \
    -H "Content-Type: application/json" \
    -d "{\"username\":\"$MAGENTO_ADMIN_USERNAME\",\"password\":\"$MAGENTO_ADMIN_PASSWORD\"}" \
    "$MAGENTO_BASE_URL/rest/V1/integration/admin/token")

TOKEN_HTTP_CODE=$(echo "$TOKEN_RESPONSE" | tail -n1)
TOKEN_BODY=$(echo "$TOKEN_RESPONSE" | sed '$d')

if [ "$TOKEN_HTTP_CODE" = "200" ]; then
    # Remove quotes from token
    ADMIN_TOKEN=$(echo "$TOKEN_BODY" | tr -d '"')
    TOKEN_LENGTH=${#ADMIN_TOKEN}

    print_success "Admin authentication successful (HTTP $TOKEN_HTTP_CODE)"
    print_info "Token length: $TOKEN_LENGTH characters"
    print_info "Token preview: ${ADMIN_TOKEN:0:20}...${ADMIN_TOKEN: -10}"
else
    print_error "Admin authentication failed (HTTP $TOKEN_HTTP_CODE)"
    print_info "Response: $TOKEN_BODY"

    if [ "$TOKEN_HTTP_CODE" = "401" ]; then
        print_error "Invalid credentials"
        print_info "Verify MAGENTO_ADMIN_USERNAME and MAGENTO_ADMIN_PASSWORD in .env"
        print_info "Check admin user exists: bin/magento admin:user:create or check database"
    fi
    exit 1
fi

# Test 4: Abandoned Carts API endpoint
print_section "Step 5: Abandoned Carts API Endpoint"

print_info "Testing endpoint: /rest/V1/abandoned-carts"

CARTS_RESPONSE=$(curl -s -w "\n%{http_code}" \
    --max-time 10 \
    --insecure \
    -H "Authorization: Bearer $ADMIN_TOKEN" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    "$MAGENTO_BASE_URL/rest/V1/abandoned-carts")

CARTS_HTTP_CODE=$(echo "$CARTS_RESPONSE" | tail -n1)
CARTS_BODY=$(echo "$CARTS_RESPONSE" | sed '$d')

if [ "$CARTS_HTTP_CODE" = "200" ]; then
    print_success "Abandoned Carts API is accessible (HTTP $CARTS_HTTP_CODE)"

    # Try to parse cart count
    if echo "$CARTS_BODY" | grep -q '"total_count"'; then
        TOTAL_COUNT=$(echo "$CARTS_BODY" | grep -o '"total_count":[0-9]*' | grep -o '[0-9]*' || echo "0")
        print_success "Total abandoned carts: $TOTAL_COUNT"

        if [ "$TOTAL_COUNT" = "0" ]; then
            print_warning "No abandoned carts found (this is OK for a fresh installation)"
        else
            print_info "Sample response:"
            echo "$CARTS_BODY" | head -c 500
            echo ""
        fi
    fi
else
    print_error "Abandoned Carts API failed (HTTP $CARTS_HTTP_CODE)"
    print_info "Response: ${CARTS_BODY:0:500}"

    case "$CARTS_HTTP_CODE" in
        404)
            print_error "Endpoint not found"
            print_info "The Magendoo_AbandonedCart module may not be installed or enabled"
            print_info "Run: bin/magento module:status Magendoo_AbandonedCart"
            print_info "Run: bin/magento module:enable Magendoo_AbandonedCart"
            print_info "Run: bin/magento setup:upgrade"
            ;;
        401)
            print_error "Unauthorized - admin token is invalid"
            ;;
        403)
            print_error "Forbidden - admin user lacks permissions"
            print_info "Check ACL resource: Magendoo_AbandonedCart::view"
            print_info "Verify admin role has access to Abandoned Cart API"
            ;;
        500)
            print_error "Internal server error"
            print_info "Check Magento logs:"
            print_info "  var/log/system.log"
            print_info "  var/log/exception.log"
            print_info "  var/log/debug.log"
            ;;
    esac
fi

# Test 5: Module status (if Magento CLI is available)
print_section "Step 6: Module Status (Optional)"

# Try to find Magento bin/magento
MAGENTO_ROOT=$(dirname "$SCRIPT_DIR")  # Go up from Test/Playwright
while [ "$MAGENTO_ROOT" != "/" ]; do
    if [ -f "$MAGENTO_ROOT/bin/magento" ]; then
        break
    fi
    MAGENTO_ROOT=$(dirname "$MAGENTO_ROOT")
done

if [ -f "$MAGENTO_ROOT/bin/magento" ]; then
    print_info "Found Magento CLI at: $MAGENTO_ROOT/bin/magento"
    print_info "Checking module status..."

    if MODULE_STATUS=$("$MAGENTO_ROOT/bin/magento" module:status Magendoo_AbandonedCart 2>&1); then
        echo "$MODULE_STATUS"

        if echo "$MODULE_STATUS" | grep -q "Module is enabled"; then
            print_success "Module is enabled"
        elif echo "$MODULE_STATUS" | grep -q "Module is disabled"; then
            print_error "Module is disabled"
            print_info "Enable with: bin/magento module:enable Magendoo_AbandonedCart"
        fi
    else
        print_warning "Could not check module status"
    fi
else
    print_warning "Magento CLI not found (this is OK if testing remotely)"
fi

# Final summary
print_header "CONNECTIVITY CHECK SUMMARY"

if [ "$ALL_PASSED" = true ]; then
    print_success "All connectivity checks PASSED"
    echo ""
    print_info "Your environment is properly configured:"
    echo "  ✓ Magento is accessible"
    echo "  ✓ REST API is working"
    echo "  ✓ Admin authentication is successful"
    echo "  ✓ Abandoned Carts API is accessible"
    echo ""
    print_success "You can now run the Playwright tests:"
    echo "  npm test"
    echo "  npm run test:api"
    echo "  npm run test:connectivity"
    echo ""
    exit 0
else
    print_error "Some connectivity checks FAILED"
    echo ""
    print_warning "Please fix the errors above before running tests"
    echo ""
    print_info "Common fixes:"
    echo "  1. Verify Magento is running: curl $MAGENTO_BASE_URL/"
    echo "  2. Check .env file has correct values"
    echo "  3. Verify admin credentials are correct"
    echo "  4. Ensure module is enabled: bin/magento module:status"
    echo "  5. Check Magento logs in var/log/"
    echo ""
    exit 1
fi
