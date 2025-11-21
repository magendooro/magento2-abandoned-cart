#!/bin/bash

################################################################################
# Test Data Creation Script
# Creates sample abandoned carts for testing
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

################################################################################
# Configuration
################################################################################

load_config() {
    if [ ! -f ".env" ]; then
        print_error ".env file not found"
        echo "Run setup first: ./setup.sh"
        exit 1
    fi

    # Load environment variables
    export $(grep -v '^#' .env | xargs)

    print_info "Configuration loaded from .env"
}

get_admin_token() {
    print_info "Generating admin token..."

    TOKEN_RESPONSE=$(curl -s -X POST "$MAGENTO_BASE_URL/rest/V1/integration/admin/token" \
        -H "Content-Type: application/json" \
        -d "{\"username\":\"$MAGENTO_ADMIN_USERNAME\",\"password\":\"$MAGENTO_ADMIN_PASSWORD\"}" 2>&1)

    if echo "$TOKEN_RESPONSE" | grep -q "^\"[a-zA-Z0-9]*\"$"; then
        ADMIN_TOKEN=$(echo "$TOKEN_RESPONSE" | tr -d '"')
        print_success "Admin token generated"
    else
        print_error "Failed to generate admin token"
        echo "Response: $TOKEN_RESPONSE"
        exit 1
    fi
}

################################################################################
# Test Data Creation
################################################################################

create_test_customer() {
    print_info "Creating test customer: $TEST_CUSTOMER_EMAIL"

    CUSTOMER_DATA='{
        "customer": {
            "email": "'$TEST_CUSTOMER_EMAIL'",
            "firstname": "Test",
            "lastname": "Customer",
            "websiteId": 1,
            "storeId": '$STORE_ID'
        },
        "password": "'$TEST_CUSTOMER_PASSWORD'"
    }'

    RESPONSE=$(curl -s -X POST "$MAGENTO_BASE_URL/rest/V1/customers" \
        -H "Authorization: Bearer $ADMIN_TOKEN" \
        -H "Content-Type: application/json" \
        -d "$CUSTOMER_DATA" 2>&1)

    if echo "$RESPONSE" | grep -q '"id"'; then
        CUSTOMER_ID=$(echo "$RESPONSE" | grep -o '"id":[0-9]*' | grep -o '[0-9]*')
        print_success "Test customer created (ID: $CUSTOMER_ID)"
    elif echo "$RESPONSE" | grep -q "already exists"; then
        print_warning "Test customer already exists"
    else
        print_warning "Could not create test customer"
        echo "Response: $RESPONSE"
    fi
}

get_product_skus() {
    print_info "Fetching available products..."

    RESPONSE=$(curl -s -X GET "$MAGENTO_BASE_URL/rest/V1/products?searchCriteria[pageSize]=10&searchCriteria[filterGroups][0][filters][0][field]=type_id&searchCriteria[filterGroups][0][filters][0][value]=simple" \
        -H "Authorization: Bearer $ADMIN_TOKEN" 2>&1)

    if echo "$RESPONSE" | grep -q '"items"'; then
        # Extract first few SKUs
        SKUS=$(echo "$RESPONSE" | grep -o '"sku":"[^"]*"' | cut -d'"' -f4 | head -5)

        if [ -n "$SKUS" ]; then
            print_success "Found products: $(echo $SKUS | tr '\n' ', ' | sed 's/,$//')"
            echo "$SKUS"
        else
            print_warning "No simple products found in catalog"
            echo ""
        fi
    else
        print_warning "Could not fetch products"
        echo ""
    fi
}

create_guest_cart() {
    local CART_NUM=$1

    print_info "Creating guest abandoned cart #$CART_NUM..."

    # Create guest cart
    CART_ID=$(curl -s -X POST "$MAGENTO_BASE_URL/rest/V1/guest-carts" \
        -H "Content-Type: application/json" | tr -d '"')

    if [ -z "$CART_ID" ]; then
        print_error "Failed to create guest cart"
        return 1
    fi

    # Set guest email
    EMAIL_DATA='{
        "email": "guest.'$CART_NUM'@example.com"
    }'

    curl -s -X PUT "$MAGENTO_BASE_URL/rest/V1/guest-carts/$CART_ID/email" \
        -H "Content-Type: application/json" \
        -d "$EMAIL_DATA" > /dev/null

    print_success "Guest cart created (ID: $CART_ID)"
}

create_customer_cart() {
    local CART_NUM=$1

    print_info "Creating customer abandoned cart #$CART_NUM..."

    # Get customer token
    TOKEN_DATA='{
        "username": "'$TEST_CUSTOMER_EMAIL'",
        "password": "'$TEST_CUSTOMER_PASSWORD'"
    }'

    CUSTOMER_TOKEN=$(curl -s -X POST "$MAGENTO_BASE_URL/rest/V1/integration/customer/token" \
        -H "Content-Type: application/json" \
        -d "$TOKEN_DATA" 2>&1 | tr -d '"')

    if [ -z "$CUSTOMER_TOKEN" ] || [[ "$CUSTOMER_TOKEN" == *"error"* ]]; then
        print_warning "Could not get customer token"
        return 1
    fi

    # Create customer cart
    CART_ID=$(curl -s -X POST "$MAGENTO_BASE_URL/rest/V1/carts/mine" \
        -H "Authorization: Bearer $CUSTOMER_TOKEN" \
        -H "Content-Type: application/json" | tr -d '"')

    if [ -n "$CART_ID" ]; then
        print_success "Customer cart created (ID: $CART_ID)"
    else
        print_warning "Could not create customer cart"
    fi
}

################################################################################
# Alternative: Direct Database Approach
################################################################################

create_test_data_via_cli() {
    print_header "Creating Test Data via Magento CLI"

    MAGENTO_ROOT="../../../../.."

    if [ ! -f "$MAGENTO_ROOT/bin/magento" ]; then
        print_error "Magento CLI not found"
        return 1
    fi

    cd "$MAGENTO_ROOT"

    # Check if custom command exists
    if bin/magento list | grep -q "abandoned-cart:create-test-data"; then
        print_info "Using Magento CLI command..."
        bin/magento abandoned-cart:create-test-data
        print_success "Test data created"
    else
        print_warning "Custom CLI command not available"
        print_info "You can create test data manually in Magento admin:"
        echo "  1. Go to Sales → Shopping Cart"
        echo "  2. Create New Cart"
        echo "  3. Add products and customer"
        echo "  4. Save without completing checkout"
    fi

    cd - > /dev/null
}

################################################################################
# Main Execution
################################################################################

main() {
    print_header "Test Data Creation"

    echo "This script creates sample abandoned carts for testing."
    echo ""

    # Load configuration
    load_config

    # Get admin token
    get_admin_token

    # Create test customer
    create_test_customer

    # Get available products
    PRODUCT_SKUS=$(get_product_skus)

    if [ -z "$PRODUCT_SKUS" ]; then
        print_warning "No products available"
        echo ""
        echo "Options:"
        echo "  1. Create test products in Magento admin"
        echo "  2. Use existing products from your catalog"
        echo "  3. Try CLI approach: ./create-test-data.sh --cli"
        echo ""
        exit 1
    fi

    # Create sample carts
    echo ""
    print_info "Creating 5 guest carts..."
    for i in {1..5}; do
        create_guest_cart $i
        sleep 1
    done

    echo ""
    print_info "Creating 5 customer carts..."
    for i in {1..5}; do
        create_customer_cart $i
        sleep 1
    done

    echo ""
    print_header "Test Data Created"

    echo "Summary:"
    echo "  - Test customer: $TEST_CUSTOMER_EMAIL"
    echo "  - Guest carts: 5 (guest.1@example.com - guest.5@example.com)"
    echo "  - Customer carts: 5 (for $TEST_CUSTOMER_EMAIL)"
    echo ""

    print_info "Note: Carts must age ${ABANDONED_CART_THRESHOLD_HOURS}h before being considered abandoned"
    echo ""

    print_success "Ready to run tests!"
    echo ""
    echo "Next steps:"
    echo "  1. Wait ${ABANDONED_CART_THRESHOLD_HOURS} hours (or adjust ABANDONED_CART_THRESHOLD_HOURS in .env)"
    echo "  2. Run tests: npm test"
    echo "  3. Or test immediately by lowering threshold in Magento config"
}

# Check for CLI flag
if [[ "$1" == "--cli" ]]; then
    create_test_data_via_cli
else
    main
fi
