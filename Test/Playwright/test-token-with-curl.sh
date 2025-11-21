#!/bin/bash

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
CYAN='\033[0;36m'
NC='\033[0m'

# Load environment
if [ -f .env ]; then
    export $(cat .env | grep -v '^#' | grep -v '^$' | xargs)
fi

echo -e "${BLUE}🧪 Testing Admin Token Creation with curl${NC}"
echo -e "${BLUE}==========================================${NC}"
echo ""

# Check configuration
if [ -z "$MAGENTO_BASE_URL" ]; then
    echo -e "${RED}❌ MAGENTO_BASE_URL not set in .env${NC}"
    echo ""
    echo "Please create a .env file with:"
    echo "  MAGENTO_BASE_URL=http://your-magento-url"
    echo "  MAGENTO_ADMIN_USERNAME=admin"
    echo "  MAGENTO_ADMIN_PASSWORD=your_password"
    exit 1
fi

echo "Configuration:"
echo -e "  ${CYAN}URL:${NC} $MAGENTO_BASE_URL"
echo -e "  ${CYAN}Username:${NC} $MAGENTO_ADMIN_USERNAME"
echo -e "  ${CYAN}Password:${NC} ${MAGENTO_ADMIN_PASSWORD//?/*}"
echo ""

# Make the request
echo "Making request..."
echo ""

START_TIME=$(date +%s%N)

RESPONSE=$(curl -s -w "\nHTTP_STATUS:%{http_code}\nTIME_TOTAL:%{time_total}" \
  -X POST "$MAGENTO_BASE_URL/rest/V1/integration/admin/token" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d "{\"username\":\"$MAGENTO_ADMIN_USERNAME\",\"password\":\"$MAGENTO_ADMIN_PASSWORD\"}")

END_TIME=$(date +%s%N)
ELAPSED=$(echo "scale=3; ($END_TIME - $START_TIME) / 1000000000" | bc)

# Extract status code and time
HTTP_STATUS=$(echo "$RESPONSE" | grep "HTTP_STATUS:" | cut -d: -f2)
TIME_TOTAL=$(echo "$RESPONSE" | grep "TIME_TOTAL:" | cut -d: -f2)
BODY=$(echo "$RESPONSE" | sed -e 's/HTTP_STATUS:.*//' -e 's/TIME_TOTAL:.*//')

echo -e "${BLUE}Response:${NC}"
echo -e "  ${CYAN}HTTP Status:${NC} $HTTP_STATUS"
echo -e "  ${CYAN}Time:${NC} ${TIME_TOTAL}s"
echo -e "  ${CYAN}Body:${NC} $BODY"
echo ""

if [ "$HTTP_STATUS" = "200" ]; then
    TOKEN=$(echo "$BODY" | tr -d '"' | tr -d '\n' | tr -d ' ')
    TOKEN_LENGTH=${#TOKEN}

    echo -e "${GREEN}✅ SUCCESS: Token created${NC}"
    echo ""
    echo "Token Details:"
    echo -e "  ${CYAN}Length:${NC} ${TOKEN_LENGTH} characters"
    echo -e "  ${CYAN}Preview:${NC} ${TOKEN:0:30}..."
    echo ""

    if [ $TOKEN_LENGTH -lt 20 ]; then
        echo -e "${YELLOW}⚠️  Warning: Token seems unusually short${NC}"
        echo "    Expected: >20 characters"
        echo "    Got: $TOKEN_LENGTH characters"
        echo ""
    fi

    # Test token by making a request
    echo -e "${BLUE}Testing token validity...${NC}"
    TEST_RESPONSE=$(curl -s -w "\nHTTP_STATUS:%{http_code}" \
      -X GET "$MAGENTO_BASE_URL/rest/V1/store/storeViews" \
      -H "Authorization: Bearer $TOKEN" \
      -H "Accept: application/json")

    TEST_STATUS=$(echo "$TEST_RESPONSE" | grep "HTTP_STATUS:" | cut -d: -f2)

    echo -e "  ${CYAN}Test request status:${NC} $TEST_STATUS"
    echo ""

    if [ "$TEST_STATUS" = "200" ]; then
        echo -e "${GREEN}✅ Token is valid and working${NC}"
    else
        echo -e "${YELLOW}⚠️  Token created but test request failed with status $TEST_STATUS${NC}"
        echo "    This may indicate ACL permission issues"
    fi

    echo ""
    echo -e "${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
    echo -e "${GREEN}Token creation test: PASSED${NC}"
    echo -e "${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"

    exit 0
else
    echo -e "${RED}❌ FAILED: Could not create token${NC}"
    echo ""
    echo -e "${YELLOW}Troubleshooting:${NC}"

    if [ "$HTTP_STATUS" = "401" ]; then
        echo "  • ${RED}HTTP 401 Unauthorized${NC}"
        echo "    - Admin credentials are incorrect"
        echo "    - Check username and password in .env"
        echo ""
        echo "  ${CYAN}Solution:${NC} Verify credentials or reset password:"
        echo "    ${CYAN}bin/magento admin:user:create \\${NC}"
        echo "      ${CYAN}--admin-user=\"admin\" \\${NC}"
        echo "      ${CYAN}--admin-password=\"YourPassword123\" \\${NC}"
        echo "      ${CYAN}--admin-email=\"admin@example.com\" \\${NC}"
        echo "      ${CYAN}--admin-firstname=\"Admin\" \\${NC}"
        echo "      ${CYAN}--admin-lastname=\"User\"${NC}"

    elif [ "$HTTP_STATUS" = "404" ]; then
        echo "  • ${RED}HTTP 404 Not Found${NC}"
        echo "    - REST API endpoint not accessible"
        echo "    - Check MAGENTO_BASE_URL in .env"
        echo "    - Verify Magento is running"
        echo ""
        echo "  ${CYAN}Solution:${NC} Test if Magento is accessible:"
        echo "    ${CYAN}curl -I $MAGENTO_BASE_URL${NC}"

    elif [ "$HTTP_STATUS" = "000" ] || [ -z "$HTTP_STATUS" ]; then
        echo "  • ${RED}Connection failed${NC}"
        echo "    - Magento not accessible at $MAGENTO_BASE_URL"
        echo "    - Network connectivity issues"
        echo "    - Firewall blocking connection"
        echo ""
        echo "  ${CYAN}Solution:${NC} Check if Magento is running:"
        echo "    ${CYAN}curl -v $MAGENTO_BASE_URL${NC}"
        echo ""
        echo "  Or if using Docker:"
        echo "    ${CYAN}docker ps${NC}"
        echo "    ${CYAN}docker logs <container-name>${NC}"

    else
        echo "  • ${RED}HTTP $HTTP_STATUS${NC}"
        echo "    - Unexpected error"
        echo "    - Check Magento logs for details"
        echo ""
        echo "  ${CYAN}Solution:${NC} Check Magento error logs:"
        echo "    ${CYAN}tail -f var/log/exception.log${NC}"
        echo "    ${CYAN}tail -f var/log/system.log${NC}"
    fi

    echo ""
    echo -e "${YELLOW}Additional debugging:${NC}"
    echo "  1. Test Magento homepage:"
    echo "     ${CYAN}curl -I $MAGENTO_BASE_URL${NC}"
    echo ""
    echo "  2. Test REST API base endpoint:"
    echo "     ${CYAN}curl -I $MAGENTO_BASE_URL/rest/default/V1${NC}"
    echo ""
    echo "  3. Check Magento is in production mode:"
    echo "     ${CYAN}bin/magento deploy:mode:show${NC}"
    echo ""
    echo "  4. Run Magento diagnostics:"
    echo "     ${CYAN}./check-magento-connectivity.sh${NC}"
    echo ""

    echo -e "${RED}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
    echo -e "${RED}Token creation test: FAILED${NC}"
    echo -e "${RED}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"

    exit 1
fi
