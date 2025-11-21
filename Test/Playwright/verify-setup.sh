#!/bin/bash

################################################################################
# Playwright Setup Verification Script
# Verifies all prerequisites and dependencies are correctly configured
################################################################################

set -e  # Exit on error

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color
BOLD='\033[1m'

# Symbols
CHECK="${GREEN}✓${NC}"
CROSS="${RED}✗${NC}"
WARN="${YELLOW}⚠${NC}"
INFO="${BLUE}ℹ${NC}"

# Counters
CHECKS_PASSED=0
CHECKS_FAILED=0
CHECKS_WARNING=0

################################################################################
# Helper Functions
################################################################################

print_header() {
    echo ""
    echo -e "${BOLD}${BLUE}========================================${NC}"
    echo -e "${BOLD}${BLUE}  $1${NC}"
    echo -e "${BOLD}${BLUE}========================================${NC}"
    echo ""
}

print_section() {
    echo ""
    echo -e "${BOLD}$1${NC}"
    echo "----------------------------------------"
}

print_check() {
    echo -e "${CHECK} $1"
    ((CHECKS_PASSED++))
}

print_fail() {
    echo -e "${CROSS} $1"
    ((CHECKS_FAILED++))
}

print_warning() {
    echo -e "${WARN} $1"
    ((CHECKS_WARNING++))
}

print_info() {
    echo -e "${INFO} $1"
}

################################################################################
# Verification Checks
################################################################################

check_directory() {
    print_section "1. Directory Structure"

    if [ -f "package.json" ] && [ -f "playwright.config.ts" ]; then
        print_check "Correct directory (Playwright test root)"
    else
        print_fail "Not in Playwright test directory"
        echo "  Expected: app/code/Magendoo/AbandonedCart/Test/Playwright"
        return 1
    fi

    if [ -d "tests" ]; then
        print_check "Test directory exists"
        TEST_COUNT=$(find tests -name "*.spec.ts" | wc -l)
        print_info "Found $TEST_COUNT test files"
    else
        print_fail "Test directory not found"
    fi

    if [ -d "utils" ]; then
        print_check "Utils directory exists"
    else
        print_warning "Utils directory not found"
    fi
}

check_node_npm() {
    print_section "2. Node.js & npm"

    if command -v node &> /dev/null; then
        NODE_VERSION=$(node --version)
        NODE_MAJOR=$(echo "$NODE_VERSION" | cut -d'v' -f2 | cut -d'.' -f1)

        if [ "$NODE_MAJOR" -ge 18 ]; then
            print_check "Node.js $NODE_VERSION (>= 18.0.0)"
        else
            print_fail "Node.js $NODE_VERSION is too old (minimum: 18.0.0)"
        fi
    else
        print_fail "Node.js not installed"
    fi

    if command -v npm &> /dev/null; then
        NPM_VERSION=$(npm --version)
        print_check "npm $NPM_VERSION"
    else
        print_fail "npm not installed"
    fi
}

check_npm_dependencies() {
    print_section "3. npm Dependencies"

    if [ ! -d "node_modules" ]; then
        print_fail "node_modules directory not found"
        echo "  Run: npm install"
        return 1
    fi

    print_check "node_modules directory exists"

    # Check critical packages
    PACKAGES=("@playwright/test" "dotenv" "typescript")

    for pkg in "${PACKAGES[@]}"; do
        if [ -d "node_modules/$pkg" ]; then
            VERSION=$(npm list "$pkg" --depth=0 2>/dev/null | grep "$pkg@" | sed 's/.*@//' | cut -d' ' -f1 || echo "unknown")
            print_check "$pkg@$VERSION"
        else
            print_fail "$pkg not installed"
        fi
    done

    # Check package-lock.json
    if [ -f "package-lock.json" ]; then
        print_info "package-lock.json present"
    else
        print_warning "package-lock.json not found (run npm install)"
    fi
}

check_playwright_browsers() {
    print_section "4. Playwright Browsers"

    if command -v npx &> /dev/null; then
        PLAYWRIGHT_VERSION=$(npx playwright --version 2>/dev/null || echo "not installed")
        if [[ "$PLAYWRIGHT_VERSION" != "not installed" ]]; then
            print_check "Playwright CLI: $PLAYWRIGHT_VERSION"
        else
            print_fail "Playwright CLI not available"
        fi
    fi

    # Check if browsers are installed
    # This is tricky because Playwright doesn't have a direct command for this
    # We'll check the cache directory instead

    PLAYWRIGHT_CACHE="$HOME/.cache/ms-playwright"
    if [ "$(uname)" == "Darwin" ]; then
        PLAYWRIGHT_CACHE="$HOME/Library/Caches/ms-playwright"
    fi

    if [ -d "$PLAYWRIGHT_CACHE" ]; then
        CHROMIUM_COUNT=$(find "$PLAYWRIGHT_CACHE" -name "chromium-*" -type d 2>/dev/null | wc -l)
        FIREFOX_COUNT=$(find "$PLAYWRIGHT_CACHE" -name "firefox-*" -type d 2>/dev/null | wc -l)
        WEBKIT_COUNT=$(find "$PLAYWRIGHT_CACHE" -name "webkit-*" -type d 2>/dev/null | wc -l)

        if [ "$CHROMIUM_COUNT" -gt 0 ]; then
            print_check "Chromium browser installed"
        else
            print_fail "Chromium browser not installed"
            echo "  Run: npx playwright install chromium"
        fi

        if [ "$FIREFOX_COUNT" -gt 0 ]; then
            print_info "Firefox browser installed (optional)"
        fi

        if [ "$WEBKIT_COUNT" -gt 0 ]; then
            print_info "WebKit browser installed (optional)"
        fi
    else
        print_warning "Playwright cache directory not found"
        echo "  Browsers may not be installed. Run: npx playwright install chromium"
    fi
}

check_environment_config() {
    print_section "5. Environment Configuration"

    if [ ! -f ".env" ]; then
        print_fail ".env file not found"
        echo "  Create from template: cp .env.example .env"
        return 1
    fi

    print_check ".env file exists"

    # Check required environment variables
    REQUIRED_VARS=("MAGENTO_BASE_URL" "MAGENTO_ADMIN_USERNAME" "MAGENTO_ADMIN_PASSWORD")

    for var in "${REQUIRED_VARS[@]}"; do
        VALUE=$(grep "^$var=" .env | cut -d'=' -f2)
        if [ -n "$VALUE" ] && [ "$VALUE" != "your-magento.test" ] && [ "$VALUE" != "admin123" ]; then
            print_check "$var is configured"
        else
            print_warning "$var needs configuration"
            echo "  Edit .env and set: $var"
        fi
    done

    # Check optional but useful variables
    ADMIN_TOKEN=$(grep "^ADMIN_TOKEN=" .env | cut -d'=' -f2)
    if [ -n "$ADMIN_TOKEN" ]; then
        print_info "Admin token is cached"
    else
        print_info "Admin token will be generated on first test run"
    fi
}

check_magento_connectivity() {
    print_section "6. Magento Connectivity"

    if [ ! -f ".env" ]; then
        print_warning "Cannot test connectivity - .env not found"
        return 1
    fi

    MAGENTO_URL=$(grep "^MAGENTO_BASE_URL=" .env | cut -d'=' -f2)

    if [ -z "$MAGENTO_URL" ]; then
        print_fail "MAGENTO_BASE_URL not set in .env"
        return 1
    fi

    echo "Testing: $MAGENTO_URL"

    # Test basic connectivity with actual HTTP request (not just headers)
    HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" --max-time 5 --insecure "$MAGENTO_URL/" 2>/dev/null || echo "000")

    if [[ "$HTTP_CODE" =~ ^(200|301|302)$ ]]; then
        print_check "Magento is accessible (HTTP $HTTP_CODE)"
    else
        print_fail "Cannot connect to Magento (HTTP $HTTP_CODE)"
        echo "  Verify Magento is running and URL is correct"
        if [ "$HTTP_CODE" == "000" ]; then
            echo "  Connection refused or timeout - is Magento running?"
            echo "  Try: curl $MAGENTO_URL/"
        fi
    fi

    # Test REST API with actual request
    API_CODE=$(curl -s -o /dev/null -w "%{http_code}" --max-time 5 --insecure "$MAGENTO_URL/rest/V1/store/storeConfigs" 2>/dev/null || echo "000")
    if [[ "$API_CODE" =~ ^(200)$ ]]; then
        print_check "REST API accessible (HTTP $API_CODE)"
    else
        print_warning "REST API returned HTTP $API_CODE"
        if [ "$API_CODE" == "000" ]; then
            echo "  Cannot connect to REST API endpoint"
        fi
    fi
}

check_admin_credentials() {
    print_section "7. Admin Credentials"

    if [ ! -f ".env" ]; then
        print_warning "Cannot test credentials - .env not found"
        return 1
    fi

    MAGENTO_URL=$(grep "^MAGENTO_BASE_URL=" .env | cut -d'=' -f2)
    ADMIN_USER=$(grep "^MAGENTO_ADMIN_USERNAME=" .env | cut -d'=' -f2)
    ADMIN_PASS=$(grep "^MAGENTO_ADMIN_PASSWORD=" .env | cut -d'=' -f2)

    if [ -z "$MAGENTO_URL" ] || [ -z "$ADMIN_USER" ] || [ -z "$ADMIN_PASS" ]; then
        print_warning "Credentials not fully configured in .env"
        return 1
    fi

    echo "Testing admin token generation..."

    TOKEN_RESPONSE=$(curl -s -w "\n%{http_code}" --max-time 10 --insecure \
        -X POST "$MAGENTO_URL/rest/V1/integration/admin/token" \
        -H "Content-Type: application/json" \
        -d "{\"username\":\"$ADMIN_USER\",\"password\":\"$ADMIN_PASS\"}" 2>&1)

    HTTP_CODE=$(echo "$TOKEN_RESPONSE" | tail -n1)
    TOKEN_BODY=$(echo "$TOKEN_RESPONSE" | sed '$d')

    if [ "$HTTP_CODE" == "200" ] && echo "$TOKEN_BODY" | grep -q "^\"[a-zA-Z0-9]*\"$"; then
        print_check "Admin credentials are valid (HTTP $HTTP_CODE)"
        TOKEN_LENGTH=$(echo "$TOKEN_BODY" | tr -d '"' | wc -c)
        print_info "Generated token (${TOKEN_LENGTH} characters)"
    else
        print_fail "Failed to authenticate admin user (HTTP $HTTP_CODE)"
        if [ "$HTTP_CODE" == "401" ]; then
            echo "  Invalid credentials - check MAGENTO_ADMIN_USERNAME and MAGENTO_ADMIN_PASSWORD"
        elif [ "$HTTP_CODE" == "000" ]; then
            echo "  Cannot connect to authentication endpoint"
        else
            echo "  Response: $TOKEN_BODY"
        fi
        echo "  Verify username and password in .env"
    fi
}

check_abandoned_carts_api() {
    print_section "8. Abandoned Carts API"

    if [ ! -f ".env" ]; then
        print_warning "Cannot test API - .env not found"
        return 1
    fi

    MAGENTO_URL=$(grep "^MAGENTO_BASE_URL=" .env | cut -d'=' -f2)
    ADMIN_USER=$(grep "^MAGENTO_ADMIN_USERNAME=" .env | cut -d'=' -f2)
    ADMIN_PASS=$(grep "^MAGENTO_ADMIN_PASSWORD=" .env | cut -d'=' -f2)

    if [ -z "$MAGENTO_URL" ] || [ -z "$ADMIN_USER" ] || [ -z "$ADMIN_PASS" ]; then
        print_warning "Configuration incomplete - skipping API test"
        return 1
    fi

    echo "Testing abandoned-carts endpoint..."

    # First get admin token
    TOKEN_RESPONSE=$(curl -s --max-time 10 --insecure \
        -X POST "$MAGENTO_URL/rest/V1/integration/admin/token" \
        -H "Content-Type: application/json" \
        -d "{\"username\":\"$ADMIN_USER\",\"password\":\"$ADMIN_PASS\"}" 2>&1)

    TOKEN=$(echo "$TOKEN_RESPONSE" | tr -d '"')

    if [ -z "$TOKEN" ] || [ "$TOKEN" == "null" ]; then
        print_warning "Could not get admin token - skipping API test"
        return 1
    fi

    # Test abandoned-carts endpoint
    API_RESPONSE=$(curl -s -w "\n%{http_code}" --max-time 10 --insecure \
        -H "Authorization: Bearer $TOKEN" \
        -H "Content-Type: application/json" \
        -H "Accept: application/json" \
        "$MAGENTO_URL/rest/V1/abandoned-carts" 2>&1)

    HTTP_CODE=$(echo "$API_RESPONSE" | tail -n1)

    if [ "$HTTP_CODE" == "200" ]; then
        print_check "Abandoned Carts API is accessible (HTTP $HTTP_CODE)"
        print_info "API endpoint is working correctly"
    elif [ "$HTTP_CODE" == "404" ]; then
        print_fail "Abandoned Carts API not found (HTTP $HTTP_CODE)"
        echo "  The module may not be installed or enabled"
        echo "  Run: bin/magento module:enable Magendoo_AbandonedCart"
        echo "  Run: bin/magento setup:upgrade"
    elif [ "$HTTP_CODE" == "403" ]; then
        print_fail "Access forbidden (HTTP $HTTP_CODE)"
        echo "  Admin user may lack ACL permissions"
        echo "  Check: Magendoo_AbandonedCart::view resource"
    else
        print_warning "Abandoned Carts API returned HTTP $HTTP_CODE"
        if [ "$HTTP_CODE" == "000" ]; then
            echo "  Cannot connect to API endpoint"
        fi
    fi
}

check_module_status() {
    print_section "9. AbandonedCart Module"

    # Navigate to Magento root (4 levels up)
    MAGENTO_ROOT="../../../../.."

    if [ ! -f "$MAGENTO_ROOT/bin/magento" ]; then
        print_warning "Cannot find Magento CLI (bin/magento)"
        print_info "Skipping module status check"
        return 1
    fi

    cd "$MAGENTO_ROOT"

    if bin/magento module:status Magendoo_AbandonedCart 2>&1 | grep -q "Module is enabled"; then
        print_check "AbandonedCart module is enabled"
    else
        print_fail "AbandonedCart module is not enabled"
        echo "  Enable with: bin/magento module:enable Magendoo_AbandonedCart"
        echo "  Then run: bin/magento setup:upgrade"
    fi

    # Check if module files exist
    if [ -d "app/code/Magendoo/AbandonedCart" ]; then
        print_check "Module files found in app/code"
    else
        print_fail "Module files not found in app/code"
    fi

    cd - > /dev/null
}

check_test_files() {
    print_section "10. Test Files"

    if [ -d "tests" ]; then
        API_TESTS=$(find tests/api -name "*.spec.ts" 2>/dev/null | wc -l)
        E2E_TESTS=$(find tests/e2e -name "*.spec.ts" 2>/dev/null | wc -l)
        INTEGRATION_TESTS=$(find tests/integration -name "*.spec.ts" 2>/dev/null | wc -l)

        if [ "$API_TESTS" -gt 0 ]; then
            print_check "API tests: $API_TESTS test files"
        else
            print_warning "No API test files found"
        fi

        if [ "$E2E_TESTS" -gt 0 ]; then
            print_info "E2E tests: $E2E_TESTS test files"
        fi

        if [ "$INTEGRATION_TESTS" -gt 0 ]; then
            print_info "Integration tests: $INTEGRATION_TESTS test files"
        fi

        TOTAL_TESTS=$((API_TESTS + E2E_TESTS + INTEGRATION_TESTS))
        if [ "$TOTAL_TESTS" -eq 0 ]; then
            print_fail "No test files found"
        fi
    else
        print_fail "Test directory not found"
    fi
}

check_available_tests() {
    print_section "11. Available Test Commands"

    # Check package.json scripts
    if [ -f "package.json" ]; then
        SCRIPTS=$(grep -A 20 '"scripts"' package.json | grep '"test' | wc -l)
        print_check "Found $SCRIPTS test commands in package.json"

        echo ""
        echo "Available commands:"
        grep -A 20 '"scripts"' package.json | grep '"test' | sed 's/.*"\(test[^"]*\)".*/    npm run \1/' | head -10
    else
        print_warning "package.json not found"
    fi
}

################################################################################
# Summary Report
################################################################################

print_summary() {
    print_header "Verification Summary"

    TOTAL_CHECKS=$((CHECKS_PASSED + CHECKS_FAILED + CHECKS_WARNING))

    echo "Results:"
    echo -e "  ${CHECK} Passed:  ${GREEN}${CHECKS_PASSED}${NC}"
    echo -e "  ${CROSS} Failed:  ${RED}${CHECKS_FAILED}${NC}"
    echo -e "  ${WARN} Warnings: ${YELLOW}${CHECKS_WARNING}${NC}"
    echo ""

    if [ "$CHECKS_FAILED" -eq 0 ]; then
        echo -e "${GREEN}${BOLD}✓ All critical checks passed!${NC}"
        echo ""
        echo "You're ready to run tests:"
        echo "  ${BOLD}npm test${NC}              # Run all tests"
        echo "  ${BOLD}npm run test:api${NC}      # Run API tests only"
        echo "  ${BOLD}npm run test:debug${NC}    # Debug mode"
        echo "  ${BOLD}npm run test:report${NC}   # View last report"
        echo ""
        return 0
    elif [ "$CHECKS_FAILED" -le 2 ] && [ "$CHECKS_WARNING" -ge 1 ]; then
        echo -e "${YELLOW}${BOLD}⚠ Setup is mostly ready${NC}"
        echo ""
        echo "Please address the warnings above before running tests."
        echo ""
        return 1
    else
        echo -e "${RED}${BOLD}✗ Setup is incomplete${NC}"
        echo ""
        echo "Please fix the failed checks above."
        echo ""
        echo "Quick fixes:"
        echo "  - Missing dependencies: ${BOLD}npm install${NC}"
        echo "  - Missing browsers: ${BOLD}npx playwright install chromium${NC}"
        echo "  - Missing .env: ${BOLD}cp .env.example .env${NC}"
        echo ""
        echo "Or run the automated setup script: ${BOLD}./setup.sh${NC}"
        echo ""
        return 1
    fi
}

################################################################################
# Main Execution
################################################################################

main() {
    print_header "Playwright Setup Verification"

    echo "Checking all prerequisites and dependencies..."
    echo ""

    # Run all checks
    check_directory
    check_node_npm
    check_npm_dependencies
    check_playwright_browsers
    check_environment_config
    check_magento_connectivity
    check_admin_credentials
    check_abandoned_carts_api
    check_module_status
    check_test_files
    check_available_tests

    # Print summary
    echo ""
    print_summary

    exit $?
}

# Run main function
main
