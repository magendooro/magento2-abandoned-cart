#!/bin/bash

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
MAGENTA='\033[0;35m'
CYAN='\033[0;36m'
NC='\033[0m' # No Color

echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}  Isolated Scenario Test Runner${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""

# Check if scenario is provided
if [ -z "$1" ]; then
    echo -e "${YELLOW}Usage: ./test-scenario.sh <scenario>${NC}"
    echo ""
    echo "Available scenarios:"
    echo "  ${CYAN}1${NC} | ${GREEN}token${NC}            - Test admin token creation"
    echo "  ${CYAN}2${NC} | ${GREEN}connectivity${NC}     - Test Magento connectivity"
    echo "  ${CYAN}3${NC} | ${GREEN}abandoned-carts${NC}  - Test abandoned-carts endpoint"
    echo "  ${CYAN}4${NC} | ${GREEN}quote${NC}            - Test quote creation"
    echo "  ${CYAN}5${NC} | ${GREEN}admin-api${NC}        - Test admin API access"
    echo "  ${CYAN}6${NC} | ${GREEN}all${NC}              - Run all isolated tests"
    echo ""
    echo "Examples:"
    echo "  ${CYAN}./test-scenario.sh token${NC}"
    echo "  ${CYAN}./test-scenario.sh 1${NC}"
    echo "  ${CYAN}./test-scenario.sh all${NC}"
    echo ""
    echo "Options:"
    echo "  ${CYAN}--headed${NC}    - Run with visible browser"
    echo "  ${CYAN}--debug${NC}     - Run with Playwright inspector"
    echo ""
    exit 1
fi

# Parse additional options
PLAYWRIGHT_OPTIONS=""
for arg in "${@:2}"; do
    case "$arg" in
        --headed)
            PLAYWRIGHT_OPTIONS="$PLAYWRIGHT_OPTIONS --headed"
            ;;
        --debug)
            PLAYWRIGHT_OPTIONS="$PLAYWRIGHT_OPTIONS --debug"
            ;;
        *)
            echo -e "${YELLOW}Unknown option: $arg${NC}"
            ;;
    esac
done

# Map scenario to test file
case "$1" in
    1|token)
        TEST_FILE="tests/isolated/01-token-creation.spec.ts"
        DESCRIPTION="Admin Token Creation"
        ;;
    2|connectivity)
        TEST_FILE="tests/isolated/02-magento-connectivity.spec.ts"
        DESCRIPTION="Magento Connectivity"
        ;;
    3|abandoned-carts)
        TEST_FILE="tests/isolated/03-abandoned-carts-endpoint.spec.ts"
        DESCRIPTION="Abandoned Carts Endpoint"
        ;;
    4|quote)
        TEST_FILE="tests/isolated/04-quote-creation.spec.ts"
        DESCRIPTION="Quote Creation"
        ;;
    5|admin-api)
        TEST_FILE="tests/isolated/05-admin-api-access.spec.ts"
        DESCRIPTION="Admin API Access"
        ;;
    all)
        TEST_FILE="tests/isolated/"
        DESCRIPTION="All Isolated Tests"
        ;;
    *)
        echo -e "${RED}Unknown scenario: $1${NC}"
        echo ""
        echo "Run ${CYAN}./test-scenario.sh${NC} without arguments to see available scenarios"
        exit 1
        ;;
esac

echo -e "Testing: ${GREEN}${DESCRIPTION}${NC}"
echo -e "File: ${CYAN}${TEST_FILE}${NC}"
if [ -n "$PLAYWRIGHT_OPTIONS" ]; then
    echo -e "Options: ${YELLOW}${PLAYWRIGHT_OPTIONS}${NC}"
fi
echo ""

# Check if .env file exists
if [ ! -f .env ]; then
    echo -e "${YELLOW}⚠️  Warning: .env file not found${NC}"
    echo -e "Copy .env.example to .env and configure it:"
    echo -e "  ${CYAN}cp .env.example .env${NC}"
    echo ""
fi

# Run the test
npx playwright test "$TEST_FILE" --reporter=list $PLAYWRIGHT_OPTIONS

EXIT_CODE=$?

echo ""
if [ $EXIT_CODE -eq 0 ]; then
    echo -e "${GREEN}✅ Test passed${NC}"
    echo ""
    echo -e "${MAGENTA}Next steps:${NC}"
    echo "  • Run another scenario: ${CYAN}./test-scenario.sh <scenario>${NC}"
    echo "  • Run all scenarios: ${CYAN}./test-scenario.sh all${NC}"
    echo "  • View test report: ${CYAN}npm run test:report${NC}"
else
    echo -e "${RED}❌ Test failed${NC}"
    echo ""
    echo -e "${YELLOW}Troubleshooting:${NC}"
    echo "  1. Check .env configuration:"
    echo "     ${CYAN}cat .env${NC}"
    echo ""
    echo "  2. Test connectivity:"
    echo "     ${CYAN}./check-magento-connectivity.sh${NC}"
    echo ""
    echo "  3. Check Magento logs:"
    echo "     ${CYAN}tail -f ../../../../../../var/log/exception.log${NC}"
    echo ""
    echo "  4. Run with debug mode:"
    echo "     ${CYAN}./test-scenario.sh $1 --debug${NC}"
    echo ""
    echo "  5. Run with visible browser:"
    echo "     ${CYAN}./test-scenario.sh $1 --headed${NC}"
    echo ""
    echo "  6. Test with curl:"
    echo "     ${CYAN}./test-token-with-curl.sh${NC}"
    echo ""
fi

exit $EXIT_CODE
