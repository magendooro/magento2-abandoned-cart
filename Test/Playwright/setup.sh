#!/bin/bash

################################################################################
# Playwright Test Setup Script
# Automated setup for Magendoo AbandonedCart Playwright tests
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

print_step() {
    echo -e "${BOLD}[Step $1/$2]${NC} $3"
}

print_success() {
    echo -e "${CHECK} $1"
}

print_error() {
    echo -e "${CROSS} $1"
}

print_warning() {
    echo -e "${WARN} $1"
}

print_info() {
    echo -e "${INFO} $1"
}

ask_yes_no() {
    while true; do
        read -p "$1 (y/n): " yn
        case $yn in
            [Yy]* ) return 0;;
            [Nn]* ) return 1;;
            * ) echo "Please answer yes or no.";;
        esac
    done
}

################################################################################
# Setup Steps
################################################################################

check_node_version() {
    print_step 1 8 "Checking Node.js version..."

    if ! command -v node &> /dev/null; then
        print_error "Node.js is not installed"
        echo ""
        echo "Please install Node.js 18.x or higher:"
        echo "  macOS: brew install node@20"
        echo "  Linux: curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash - && sudo apt-get install -y nodejs"
        echo "  Windows: Download from https://nodejs.org/"
        exit 1
    fi

    NODE_VERSION=$(node --version | cut -d'v' -f2 | cut -d'.' -f1)

    if [ "$NODE_VERSION" -lt 18 ]; then
        print_error "Node.js version $NODE_VERSION is too old (minimum: 18)"
        echo "Please upgrade Node.js to version 18 or higher"
        exit 1
    fi

    print_success "Node.js version $(node --version) detected"
}

install_npm_dependencies() {
    print_step 2 8 "Installing npm dependencies..."

    if [ ! -f "package.json" ]; then
        print_error "package.json not found. Are you in the correct directory?"
        exit 1
    fi

    echo "Running: npm install"
    if npm install; then
        print_success "npm dependencies installed successfully"
    else
        print_error "Failed to install npm dependencies"
        echo ""
        echo "Try these troubleshooting steps:"
        echo "  1. Delete package-lock.json and node_modules: rm -rf package-lock.json node_modules"
        echo "  2. Clear npm cache: npm cache clean --force"
        echo "  3. Try again: npm install"
        exit 1
    fi
}

install_playwright_browsers() {
    print_step 3 8 "Installing Playwright browsers..."

    echo "This may take a few minutes on first run..."

    if npx playwright install chromium; then
        print_success "Playwright browsers installed successfully"
    else
        print_error "Failed to install Playwright browsers"
        echo ""
        echo "Try installing manually: npx playwright install chromium"
        exit 1
    fi
}

configure_environment() {
    print_step 4 8 "Configuring environment..."

    if [ -f ".env" ]; then
        print_warning ".env file already exists"
        if ask_yes_no "Do you want to overwrite it?"; then
            rm .env
        else
            print_info "Keeping existing .env file"
            return 0
        fi
    fi

    if [ ! -f ".env.example" ]; then
        print_error ".env.example not found"
        exit 1
    fi

    cp .env.example .env
    print_success "Created .env from template"

    echo ""
    echo "Please provide your Magento configuration:"
    echo ""

    # Get Magento URL
    read -p "Magento Base URL (default: http://localhost): " MAGENTO_URL
    MAGENTO_URL=${MAGENTO_URL:-http://localhost}

    # Get admin username
    read -p "Admin Username (default: admin): " ADMIN_USER
    ADMIN_USER=${ADMIN_USER:-admin}

    # Get admin password
    read -sp "Admin Password (default: admin123): " ADMIN_PASS
    echo ""
    ADMIN_PASS=${ADMIN_PASS:-admin123}

    # Update .env file
    sed -i.bak "s|MAGENTO_BASE_URL=.*|MAGENTO_BASE_URL=$MAGENTO_URL|g" .env
    sed -i.bak "s|MAGENTO_ADMIN_USERNAME=.*|MAGENTO_ADMIN_USERNAME=$ADMIN_USER|g" .env
    sed -i.bak "s|MAGENTO_ADMIN_PASSWORD=.*|MAGENTO_ADMIN_PASSWORD=$ADMIN_PASS|g" .env
    rm .env.bak

    print_success "Environment configured"
}

verify_magento_connectivity() {
    print_step 5 8 "Verifying Magento connectivity..."

    # Read MAGENTO_BASE_URL from .env
    if [ -f ".env" ]; then
        MAGENTO_URL=$(grep "^MAGENTO_BASE_URL=" .env | cut -d'=' -f2)
    else
        print_error ".env file not found"
        exit 1
    fi

    echo "Testing connection to: $MAGENTO_URL"

    if curl -s -I "$MAGENTO_URL" -o /dev/null -w "%{http_code}" | grep -q "200\|302\|301"; then
        print_success "Magento is accessible at $MAGENTO_URL"
    else
        print_warning "Cannot connect to Magento at $MAGENTO_URL"
        echo ""
        echo "Please ensure:"
        echo "  1. Magento is running"
        echo "  2. The URL is correct in .env"
        echo "  3. No firewall is blocking the connection"
        echo ""
        if ! ask_yes_no "Continue anyway?"; then
            exit 1
        fi
    fi
}

verify_admin_credentials() {
    print_step 6 8 "Verifying admin credentials..."

    # Read credentials from .env
    if [ -f ".env" ]; then
        MAGENTO_URL=$(grep "^MAGENTO_BASE_URL=" .env | cut -d'=' -f2)
        ADMIN_USER=$(grep "^MAGENTO_ADMIN_USERNAME=" .env | cut -d'=' -f2)
        ADMIN_PASS=$(grep "^MAGENTO_ADMIN_PASSWORD=" .env | cut -d'=' -f2)
    else
        print_error ".env file not found"
        exit 1
    fi

    echo "Testing admin token generation..."

    TOKEN_RESPONSE=$(curl -s -X POST "$MAGENTO_URL/rest/V1/integration/admin/token" \
        -H "Content-Type: application/json" \
        -d "{\"username\":\"$ADMIN_USER\",\"password\":\"$ADMIN_PASS\"}" 2>&1)

    if echo "$TOKEN_RESPONSE" | grep -q "^\"[a-zA-Z0-9]*\"$"; then
        print_success "Admin credentials are valid"

        # Save token to .env
        TOKEN=$(echo "$TOKEN_RESPONSE" | tr -d '"')
        sed -i.bak "s|ADMIN_TOKEN=.*|ADMIN_TOKEN=$TOKEN|g" .env
        rm .env.bak
        print_info "Admin token saved to .env"
    else
        print_warning "Failed to generate admin token"
        echo ""
        echo "Response: $TOKEN_RESPONSE"
        echo ""
        echo "Please verify:"
        echo "  1. Admin username and password are correct"
        echo "  2. Admin user exists in Magento"
        echo "  3. Magento REST API is enabled"
        echo ""
        if ! ask_yes_no "Continue anyway?"; then
            exit 1
        fi
    fi
}

check_module_status() {
    print_step 7 8 "Checking AbandonedCart module status..."

    # Navigate to Magento root (4 levels up)
    MAGENTO_ROOT="../../../../.."

    if [ ! -f "$MAGENTO_ROOT/bin/magento" ]; then
        print_warning "Magento CLI not found at expected location"
        print_info "Skipping module status check"
        return 0
    fi

    cd "$MAGENTO_ROOT"

    if bin/magento module:status Magendoo_AbandonedCart 2>&1 | grep -q "Module is enabled"; then
        print_success "AbandonedCart module is enabled"
    else
        print_warning "AbandonedCart module may not be enabled"
        echo ""
        if ask_yes_no "Do you want to enable it now?"; then
            bin/magento module:enable Magendoo_AbandonedCart
            bin/magento setup:upgrade
            bin/magento cache:flush
            print_success "Module enabled"
        fi
    fi

    cd - > /dev/null
}

run_smoke_test() {
    print_step 8 8 "Running smoke test..."

    echo "Running a quick API test to verify setup..."

    if npx playwright test tests/api/abandoned-carts-list.spec.ts --grep "should get abandoned carts" --workers=1 --reporter=list; then
        print_success "Smoke test passed!"
    else
        print_warning "Smoke test failed"
        echo ""
        echo "This might be expected if you don't have any abandoned carts yet."
        echo "Check the test output above for details."
        echo ""
        echo "You can create test data by running: ./create-test-data.sh"
    fi
}

################################################################################
# Main Execution
################################################################################

main() {
    print_header "Playwright Test Setup"

    echo "This script will set up your Playwright test environment."
    echo "Estimated time: 3-5 minutes"
    echo ""

    # Check if we're in the correct directory
    if [ ! -f "package.json" ] || [ ! -f "playwright.config.ts" ]; then
        print_error "This script must be run from the Playwright test directory"
        echo "Expected: app/code/Magendoo/AbandonedCart/Test/Playwright"
        exit 1
    fi

    # Run setup steps
    check_node_version
    install_npm_dependencies
    install_playwright_browsers
    configure_environment
    verify_magento_connectivity
    verify_admin_credentials
    check_module_status

    echo ""
    print_header "Setup Complete!"

    echo "Your Playwright test environment is ready!"
    echo ""
    echo "Next steps:"
    echo "  1. Run tests: ${BOLD}npm test${NC}"
    echo "  2. Run API tests only: ${BOLD}npm run test:api${NC}"
    echo "  3. View test report: ${BOLD}npm run test:report${NC}"
    echo "  4. Debug tests: ${BOLD}npm run test:debug${NC}"
    echo ""
    echo "Need help?"
    echo "  - Quick start: ${BOLD}cat QUICK_START.md${NC}"
    echo "  - Troubleshooting: ${BOLD}cat SETUP_AND_TROUBLESHOOTING.md${NC}"
    echo "  - Verify setup: ${BOLD}./verify-setup.sh${NC}"
    echo ""

    if ask_yes_no "Would you like to run a smoke test now?"; then
        echo ""
        run_smoke_test
    fi

    echo ""
    print_success "All done! Happy testing!"
    echo ""
}

# Run main function
main
