#!/bin/bash

###############################################################################
# Enhanced Test Runner with Diagnostics
#
# This script runs Playwright tests with comprehensive diagnostic output.
# It performs pre-flight checks and captures detailed logging.
#
# Usage:
#   ./test-with-diagnostics.sh [test-path]
#
# Examples:
#   ./test-with-diagnostics.sh                    # Run all tests
#   ./test-with-diagnostics.sh tests/api          # Run API tests only
#   ./test-with-diagnostics.sh tests/diagnostic   # Run diagnostic tests
###############################################################################

# Color codes
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
CYAN='\033[0;36m'
BOLD='\033[1m'
RESET='\033[0m'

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
}

print_info() {
    echo -e "${BLUE}ℹ${RESET} $1"
}

# Script setup
SCRIPT_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )"
ENV_FILE="$SCRIPT_DIR/.env"
TEST_PATH="${1:-tests}"

print_header "PLAYWRIGHT TEST RUNNER WITH DIAGNOSTICS"

# Step 1: Check environment
print_section "Step 1: Environment Check"

print_info "Script directory: $SCRIPT_DIR"
print_info "Working directory: $(pwd)"
print_info "Test path: $TEST_PATH"

if [ ! -f "$ENV_FILE" ]; then
    print_error ".env file not found at: $ENV_FILE"
    exit 1
fi

print_success ".env file exists"

# Display .env contents (mask sensitive data)
print_section "Step 2: Environment Configuration"

echo "Contents of .env file:"
echo "----------------------------------------"
while IFS= read -r line; do
    # Skip comments and empty lines
    if [[ $line =~ ^#.*$ ]] || [[ -z $line ]]; then
        echo "$line"
    # Mask password values
    elif [[ $line =~ PASSWORD= ]]; then
        KEY=$(echo "$line" | cut -d= -f1)
        echo "${KEY}=[MASKED]"
    else
        echo "$line"
    fi
done < "$ENV_FILE"
echo "----------------------------------------"

# Load environment
set -a
source "$ENV_FILE"
set +a

# Validate required variables
print_section "Step 3: Configuration Validation"

ERRORS=0

if [ -z "$MAGENTO_BASE_URL" ]; then
    print_error "MAGENTO_BASE_URL is not set"
    ERRORS=$((ERRORS + 1))
else
    print_success "MAGENTO_BASE_URL: $MAGENTO_BASE_URL"
fi

if [ -z "$MAGENTO_ADMIN_USERNAME" ]; then
    print_error "MAGENTO_ADMIN_USERNAME is not set"
    ERRORS=$((ERRORS + 1))
else
    print_success "MAGENTO_ADMIN_USERNAME: $MAGENTO_ADMIN_USERNAME"
fi

if [ -z "$MAGENTO_ADMIN_PASSWORD" ]; then
    print_error "MAGENTO_ADMIN_PASSWORD is not set"
    ERRORS=$((ERRORS + 1))
else
    print_success "MAGENTO_ADMIN_PASSWORD: [SET]"
fi

if [ $ERRORS -gt 0 ]; then
    print_error "$ERRORS configuration error(s) found"
    exit 1
fi

# Step 4: Quick connectivity test
print_section "Step 4: Quick Connectivity Test"

print_info "Testing connection to: $MAGENTO_BASE_URL"

if timeout 5 curl -sSf -o /dev/null --insecure "$MAGENTO_BASE_URL/" 2>/dev/null; then
    print_success "Magento is accessible"
else
    print_error "Cannot connect to Magento"
    print_info "Run full diagnostics: ./check-magento-connectivity.sh"
    exit 1
fi

# Step 5: Test admin authentication
print_section "Step 5: Admin Authentication Test"

print_info "Requesting admin token..."

TOKEN_RESPONSE=$(curl -s -w "\n%{http_code}" \
    --max-time 10 \
    --insecure \
    -X POST \
    -H "Content-Type: application/json" \
    -d "{\"username\":\"$MAGENTO_ADMIN_USERNAME\",\"password\":\"$MAGENTO_ADMIN_PASSWORD\"}" \
    "$MAGENTO_BASE_URL/rest/V1/integration/admin/token" 2>&1)

TOKEN_HTTP_CODE=$(echo "$TOKEN_RESPONSE" | tail -n1)

if [ "$TOKEN_HTTP_CODE" = "200" ]; then
    print_success "Admin authentication successful"
else
    print_error "Admin authentication failed (HTTP $TOKEN_HTTP_CODE)"
    print_info "Check your credentials in .env file"
    exit 1
fi

# Step 6: Check Node.js and dependencies
print_section "Step 6: Dependencies Check"

if command -v node &> /dev/null; then
    NODE_VERSION=$(node --version)
    print_success "Node.js: $NODE_VERSION"
else
    print_error "Node.js is not installed"
    exit 1
fi

if command -v npm &> /dev/null; then
    NPM_VERSION=$(npm --version)
    print_success "npm: $NPM_VERSION"
else
    print_error "npm is not installed"
    exit 1
fi

if [ -f "$SCRIPT_DIR/package.json" ]; then
    print_success "package.json exists"
else
    print_error "package.json not found"
    exit 1
fi

if [ -d "$SCRIPT_DIR/node_modules" ]; then
    print_success "node_modules exists"
else
    print_error "node_modules not found - run: npm install"
    exit 1
fi

if [ -d "$SCRIPT_DIR/node_modules/@playwright" ]; then
    print_success "Playwright is installed"
else
    print_error "Playwright not found - run: npm install"
    exit 1
fi

# Step 7: Check test files exist
print_section "Step 7: Test Files Check"

if [ -d "$SCRIPT_DIR/$TEST_PATH" ]; then
    TEST_COUNT=$(find "$SCRIPT_DIR/$TEST_PATH" -name "*.spec.ts" | wc -l)
    print_success "Found $TEST_COUNT test file(s) in $TEST_PATH"
else
    print_error "Test path not found: $SCRIPT_DIR/$TEST_PATH"
    exit 1
fi

# Step 8: Run Playwright tests
print_section "Step 8: Running Playwright Tests"

print_info "Test command: npx playwright test $TEST_PATH"
print_info "Reporter: list (verbose)"
print_info ""

# Create log directory
LOG_DIR="$SCRIPT_DIR/test-logs"
mkdir -p "$LOG_DIR"

TIMESTAMP=$(date +%Y%m%d_%H%M%S)
LOG_FILE="$LOG_DIR/test-run-$TIMESTAMP.log"

print_info "Logging to: $LOG_FILE"
echo ""

# Run tests with verbose output
cd "$SCRIPT_DIR"

# Export environment variables for Playwright
export MAGENTO_BASE_URL
export MAGENTO_ADMIN_USERNAME
export MAGENTO_ADMIN_PASSWORD
export DEBUG=pw:api

# Run tests and capture output
set +e  # Don't exit on test failures
npx playwright test "$TEST_PATH" \
    --reporter=list \
    2>&1 | tee "$LOG_FILE"

TEST_EXIT_CODE=${PIPESTATUS[0]}
set -e

# Step 9: Analyze results
print_section "Step 9: Test Results Analysis"

if [ $TEST_EXIT_CODE -eq 0 ]; then
    print_success "All tests PASSED"
else
    print_error "Some tests FAILED (exit code: $TEST_EXIT_CODE)"
fi

# Count test outcomes from log
PASSED_COUNT=$(grep -c "✓" "$LOG_FILE" 2>/dev/null || echo "0")
FAILED_COUNT=$(grep -c "✗" "$LOG_FILE" 2>/dev/null || echo "0")

print_info "Passed: $PASSED_COUNT"
print_info "Failed: $FAILED_COUNT"

# Check for network requests in log
print_section "Step 10: Network Activity Analysis"

REQUEST_COUNT=$(grep -c "Making request to" "$LOG_FILE" 2>/dev/null || echo "0")
if [ "$REQUEST_COUNT" -gt 0 ]; then
    print_success "Detected $REQUEST_COUNT HTTP request(s) in test output"
    print_info "Network requests are being made correctly"
else
    print_error "No HTTP requests detected in test output!"
    print_info "This suggests tests are not making API calls"
    print_info "Run diagnostic test: npm run test:connectivity"
fi

# Step 11: Final summary
print_header "TEST RUN SUMMARY"

echo ""
echo "Environment:        $([ -z "$MAGENTO_BASE_URL" ] && echo 'NOT SET' || echo $MAGENTO_BASE_URL)"
echo "Test Path:          $TEST_PATH"
echo "Tests Passed:       $PASSED_COUNT"
echo "Tests Failed:       $FAILED_COUNT"
echo "HTTP Requests:      $REQUEST_COUNT"
echo "Exit Code:          $TEST_EXIT_CODE"
echo "Log File:           $LOG_FILE"
echo ""

if [ $TEST_EXIT_CODE -eq 0 ]; then
    print_success "Test run completed successfully"
else
    print_error "Test run completed with failures"
    echo ""
    print_info "Troubleshooting steps:"
    echo "  1. Review log file: cat $LOG_FILE"
    echo "  2. Run connectivity check: ./check-magento-connectivity.sh"
    echo "  3. Run diagnostic tests: npm run test:connectivity"
    echo "  4. Check Magento logs: var/log/system.log"
    echo "  5. Enable debug mode: DEBUG=true npm test"
fi

echo ""

exit $TEST_EXIT_CODE
