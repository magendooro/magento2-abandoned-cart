#!/bin/bash

# ============================================================
# Magendoo Abandoned Cart - Quick Test Setup
# ============================================================
# Copyright © Magendoo. All rights reserved.
# See COPYING.txt for license details.
#
# This script automates the setup of test data for the
# Abandoned Cart API module and provides quick API testing.
#
# Usage:
#   ./quick-setup.sh
#
# Requirements:
#   - Run from Magento root directory
#   - curl and jq installed
#   - Admin user credentials
# ============================================================

set -e  # Exit on error

# Color codes for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Functions for colored output
print_header() {
    echo -e "${BLUE}=================================================${NC}"
    echo -e "${BLUE}$1${NC}"
    echo -e "${BLUE}=================================================${NC}"
    echo ""
}

print_success() {
    echo -e "${GREEN}✓ $1${NC}"
}

print_error() {
    echo -e "${RED}✗ Error: $1${NC}"
}

print_warning() {
    echo -e "${YELLOW}⚠ Warning: $1${NC}"
}

print_info() {
    echo -e "${BLUE}ℹ $1${NC}"
}

# ============================================================
# STEP 1: Environment Check
# ============================================================

print_header "Magendoo Abandoned Cart - Quick Test Setup"

print_info "Checking environment..."

# Check if running from Magento root
if [ ! -f "bin/magento" ]; then
    print_error "This script must be run from Magento root directory"
    print_info "Current directory: $(pwd)"
    print_info "Expected: Directory containing bin/magento"
    exit 1
fi

print_success "Running from Magento root directory"

# Check if curl is installed
if ! command -v curl &> /dev/null; then
    print_error "curl is not installed. Please install curl first."
    exit 1
fi

print_success "curl is installed"

# Check if jq is installed (optional but recommended)
if ! command -v jq &> /dev/null; then
    print_warning "jq is not installed. JSON output won't be formatted."
    print_info "Install with: brew install jq (macOS) or apt-get install jq (Ubuntu)"
    HAS_JQ=false
else
    print_success "jq is installed"
    HAS_JQ=true
fi

# Check if module is enabled
MODULE_STATUS=$(bin/magento module:status Magendoo_AbandonedCart 2>&1 | grep -c "Magendoo_AbandonedCart" || echo "0")
if [ "$MODULE_STATUS" -eq "0" ]; then
    print_error "Magendoo_AbandonedCart module is not installed"
    exit 1
fi

print_success "Magendoo_AbandonedCart module is installed"

echo ""

# ============================================================
# STEP 2: Configuration
# ============================================================

print_header "Configuration"

# Get base URL
read -p "$(echo -e ${BLUE}Enter Magento base URL [http://localhost]:${NC} )" BASE_URL
BASE_URL=${BASE_URL:-http://localhost}
BASE_URL=$(echo "$BASE_URL" | sed 's:/*$::')  # Remove trailing slash

print_info "Using base URL: $BASE_URL"

# Number of test carts
read -p "$(echo -e ${BLUE}Number of guest carts [5]:${NC} )" GUEST_CARTS
GUEST_CARTS=${GUEST_CARTS:-5}

read -p "$(echo -e ${BLUE}Number of customer carts [5]:${NC} )" CUSTOMER_CARTS
CUSTOMER_CARTS=${CUSTOMER_CARTS:-5}

read -p "$(echo -e ${BLUE}Days old [2]:${NC} )" DAYS_OLD
DAYS_OLD=${DAYS_OLD:-2}

read -p "$(echo -e ${BLUE}Include newsletter subscriptions? [y/N]:${NC} )" WITH_NEWSLETTER
if [[ "$WITH_NEWSLETTER" =~ ^[Yy]$ ]]; then
    NEWSLETTER_FLAG="--with-newsletter"
else
    NEWSLETTER_FLAG=""
fi

echo ""

# ============================================================
# STEP 3: Create Test Data
# ============================================================

print_header "Creating Test Data"

print_info "Creating $GUEST_CARTS guest carts and $CUSTOMER_CARTS customer carts..."

bin/magento abandoned-cart:setup-test-data \
    --guest-carts="$GUEST_CARTS" \
    --customer-carts="$CUSTOMER_CARTS" \
    --days-old="$DAYS_OLD" \
    $NEWSLETTER_FLAG

if [ $? -eq 0 ]; then
    print_success "Test data created successfully"
else
    print_error "Failed to create test data"
    exit 1
fi

echo ""

# ============================================================
# STEP 4: Get Admin Token
# ============================================================

print_header "Admin Authentication"

print_info "Please enter admin credentials:"

read -p "$(echo -e ${BLUE}Admin username:${NC} )" ADMIN_USER

# Read password securely
read -sp "$(echo -e ${BLUE}Admin password:${NC} )" ADMIN_PASS
echo ""

if [ -z "$ADMIN_USER" ] || [ -z "$ADMIN_PASS" ]; then
    print_error "Username and password are required"
    exit 1
fi

print_info "Requesting admin token..."

TOKEN_RESPONSE=$(curl -s -X POST "$BASE_URL/rest/V1/integration/admin/token" \
     -H "Content-Type: application/json" \
     -d "{\"username\":\"$ADMIN_USER\",\"password\":\"$ADMIN_PASS\"}" 2>&1)

# Check if request was successful
if [ $? -ne 0 ]; then
    print_error "Failed to connect to $BASE_URL"
    print_info "Response: $TOKEN_RESPONSE"
    exit 1
fi

# Extract token (remove quotes)
TOKEN=$(echo "$TOKEN_RESPONSE" | tr -d '"' | tr -d '\n')

if [ -z "$TOKEN" ] || [ "$TOKEN" == "null" ] || [[ "$TOKEN" == *"message"* ]]; then
    print_error "Failed to get admin token"
    print_info "Response: $TOKEN_RESPONSE"
    print_info "Please check:"
    print_info "  - Username and password are correct"
    print_info "  - Base URL is accessible: $BASE_URL"
    print_info "  - Admin user has API permissions"
    exit 1
fi

print_success "Admin token obtained"
TOKEN_PREVIEW="${TOKEN:0:20}...${TOKEN: -10}"
print_info "Token: $TOKEN_PREVIEW"

echo ""

# ============================================================
# STEP 5: Test API
# ============================================================

print_header "Testing Abandoned Cart API"

print_info "Fetching abandoned carts..."

API_URL="$BASE_URL/rest/V1/abandoned-carts?searchCriteria[pageSize]=5"

API_RESPONSE=$(curl -s -H "Authorization: Bearer $TOKEN" \
     -H "Content-Type: application/json" \
     "$API_URL")

if [ $? -ne 0 ]; then
    print_error "Failed to fetch abandoned carts"
    exit 1
fi

# Check if response contains error
if [[ "$API_RESPONSE" == *"message"* ]] && [[ "$API_RESPONSE" == *"error"* ]]; then
    print_error "API returned an error"
    if [ "$HAS_JQ" = true ]; then
        echo "$API_RESPONSE" | jq '.'
    else
        echo "$API_RESPONSE"
    fi
    exit 1
fi

# Parse response
if [ "$HAS_JQ" = true ]; then
    CART_COUNT=$(echo "$API_RESPONSE" | jq -r '.total_count // 0')
else
    CART_COUNT=$(echo "$API_RESPONSE" | grep -o '"total_count":[0-9]*' | grep -o '[0-9]*' | head -1)
    CART_COUNT=${CART_COUNT:-0}
fi

print_success "Found $CART_COUNT abandoned carts"

echo ""
print_info "Sample Response:"
echo "---"

if [ "$HAS_JQ" = true ]; then
    echo "$API_RESPONSE" | jq '.'
else
    echo "$API_RESPONSE"
fi

echo "---"
echo ""

# ============================================================
# STEP 6: Save Configuration
# ============================================================

print_header "Setup Complete"

# Create a config file for future use
CONFIG_FILE="abandoned-cart-test-config.sh"

cat > "$CONFIG_FILE" << EOF
#!/bin/bash
# Abandoned Cart Test Configuration
# Generated by quick-setup.sh on $(date)

export BASE_URL="$BASE_URL"
export ADMIN_TOKEN="$TOKEN"

# Usage examples:
# source $CONFIG_FILE
# curl -H "Authorization: Bearer \$ADMIN_TOKEN" "\$BASE_URL/rest/V1/abandoned-carts"
EOF

chmod +x "$CONFIG_FILE"

print_success "Configuration saved to: $CONFIG_FILE"
print_info "Total abandoned carts: $CART_COUNT"

echo ""
print_info "Next Steps:"
echo ""
echo "  1. Test API manually:"
echo "     ${GREEN}curl -H \"Authorization: Bearer $TOKEN\" \\${NC}"
echo "     ${GREEN}     \"$BASE_URL/rest/V1/abandoned-carts\"${NC}"
echo ""
echo "  2. Get specific cart:"
echo "     ${GREEN}curl -H \"Authorization: Bearer $TOKEN\" \\${NC}"
echo "     ${GREEN}     \"$BASE_URL/rest/V1/abandoned-carts/{quote_id}\"${NC}"
echo ""
echo "  3. Get metadata:"
echo "     ${GREEN}curl -H \"Authorization: Bearer $TOKEN\" \\${NC}"
echo "     ${GREEN}     \"$BASE_URL/rest/V1/abandoned-carts/metadata\"${NC}"
echo ""
echo "  4. View functional testing guide:"
echo "     ${GREEN}cat app/code/Magendoo/AbandonedCart/Test/Setup/FUNCTIONAL_TESTING_GUIDE.md${NC}"
echo ""
echo "  5. Clean test data when done:"
echo "     ${GREEN}bin/magento abandoned-cart:clean-test-data${NC}"
echo ""

# ============================================================
# STEP 7: Quick Verification
# ============================================================

read -p "$(echo -e ${YELLOW}Run database verification? [y/N]:${NC} )" RUN_VERIFICATION

if [[ "$RUN_VERIFICATION" =~ ^[Yy]$ ]]; then
    echo ""
    print_header "Database Verification"

    read -p "$(echo -e ${BLUE}MySQL username [root]:${NC} )" MYSQL_USER
    MYSQL_USER=${MYSQL_USER:-root}

    read -sp "$(echo -e ${BLUE}MySQL password:${NC} )" MYSQL_PASS
    echo ""

    read -p "$(echo -e ${BLUE}Database name:${NC} )" MYSQL_DB

    if [ -n "$MYSQL_DB" ]; then
        print_info "Checking abandoned carts in database..."

        MYSQL_QUERY="SELECT
            entity_id AS quote_id,
            customer_email,
            CONCAT('\$', FORMAT(grand_total, 2)) AS total,
            items_count,
            DATEDIFF(NOW(), created_at) AS days_old
        FROM quote
        WHERE is_active = 1
          AND items_count > 0
          AND created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)
        ORDER BY created_at DESC
        LIMIT 10;"

        if [ -n "$MYSQL_PASS" ]; then
            mysql -u "$MYSQL_USER" -p"$MYSQL_PASS" "$MYSQL_DB" -e "$MYSQL_QUERY" 2>&1
        else
            mysql -u "$MYSQL_USER" "$MYSQL_DB" -e "$MYSQL_QUERY" 2>&1
        fi

        if [ $? -eq 0 ]; then
            print_success "Database verification complete"
        else
            print_warning "Database verification failed (this is optional)"
        fi
    fi
fi

echo ""
print_success "Setup complete! Happy testing!"
echo ""
