#!/bin/bash

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
MAGENTA='\033[0;35m'
CYAN='\033[0;36m'
BOLD='\033[1m'
NC='\033[0m'

while true; do
    clear
    echo -e "${BLUE}╔════════════════════════════════════════╗${NC}"
    echo -e "${BLUE}║  ${BOLD}Isolated Scenario Test Menu${NC}${BLUE}          ║${NC}"
    echo -e "${BLUE}╚════════════════════════════════════════╝${NC}"
    echo ""
    echo -e "${CYAN}Select a scenario to test:${NC}"
    echo ""
    echo -e "  ${GREEN}1)${NC} Admin Token Creation"
    echo -e "  ${GREEN}2)${NC} Magento Connectivity"
    echo -e "  ${GREEN}3)${NC} Abandoned Carts API Endpoint"
    echo -e "  ${GREEN}4)${NC} Quote Creation"
    echo -e "  ${GREEN}5)${NC} Admin API Access (ACL)"
    echo ""
    echo -e "${YELLOW}Batch Testing:${NC}"
    echo -e "  ${GREEN}6)${NC} Run All Isolated Tests"
    echo -e "  ${GREEN}7)${NC} Run API Tests (1, 3, 5)"
    echo -e "  ${GREEN}8)${NC} Run Connectivity Tests (1, 2)"
    echo ""
    echo -e "${YELLOW}Alternative Testing:${NC}"
    echo -e "  ${GREEN}9)${NC}  Test with curl (Token)"
    echo -e "  ${GREEN}10)${NC} Full Diagnostics"
    echo -e "  ${GREEN}11)${NC} Check Configuration"
    echo ""
    echo -e "${MAGENTA}Options:${NC}"
    echo -e "  ${GREEN}12)${NC} Run Last Failed Test"
    echo -e "  ${GREEN}13)${NC} View Test Report"
    echo ""
    echo -e "  ${RED}0)${NC} Exit"
    echo ""
    read -p "$(echo -e ${CYAN}Enter choice [0-13]: ${NC})" choice

    case $choice in
        1)
            echo ""
            echo -e "${BLUE}Running: Admin Token Creation${NC}"
            echo ""
            ./test-scenario.sh token
            ;;
        2)
            echo ""
            echo -e "${BLUE}Running: Magento Connectivity${NC}"
            echo ""
            ./test-scenario.sh connectivity
            ;;
        3)
            echo ""
            echo -e "${BLUE}Running: Abandoned Carts Endpoint${NC}"
            echo ""
            ./test-scenario.sh abandoned-carts
            ;;
        4)
            echo ""
            echo -e "${BLUE}Running: Quote Creation${NC}"
            echo ""
            ./test-scenario.sh quote
            ;;
        5)
            echo ""
            echo -e "${BLUE}Running: Admin API Access${NC}"
            echo ""
            ./test-scenario.sh admin-api
            ;;
        6)
            echo ""
            echo -e "${BLUE}Running: All Isolated Tests${NC}"
            echo ""
            ./test-scenario.sh all
            ;;
        7)
            echo ""
            echo -e "${BLUE}Running: API Tests${NC}"
            echo ""
            echo -e "${YELLOW}Test 1/3: Token Creation${NC}"
            ./test-scenario.sh token
            echo ""
            echo -e "${YELLOW}Test 2/3: Abandoned Carts Endpoint${NC}"
            ./test-scenario.sh abandoned-carts
            echo ""
            echo -e "${YELLOW}Test 3/3: Admin API Access${NC}"
            ./test-scenario.sh admin-api
            ;;
        8)
            echo ""
            echo -e "${BLUE}Running: Connectivity Tests${NC}"
            echo ""
            echo -e "${YELLOW}Test 1/2: Token Creation${NC}"
            ./test-scenario.sh token
            echo ""
            echo -e "${YELLOW}Test 2/2: Magento Connectivity${NC}"
            ./test-scenario.sh connectivity
            ;;
        9)
            echo ""
            echo -e "${BLUE}Testing with curl${NC}"
            echo ""
            ./test-token-with-curl.sh
            ;;
        10)
            echo ""
            echo -e "${BLUE}Running Full Diagnostics${NC}"
            echo ""
            if [ -f ./check-magento-connectivity.sh ]; then
                ./check-magento-connectivity.sh
            else
                echo -e "${RED}Diagnostics script not found${NC}"
            fi
            ;;
        11)
            echo ""
            echo -e "${BLUE}Configuration Check${NC}"
            echo -e "${BLUE}═══════════════════${NC}"
            echo ""

            if [ -f .env ]; then
                echo -e "${GREEN}✅ .env file exists${NC}"
                echo ""
                echo "Configuration:"
                echo ""
                grep -v '^#' .env | grep -v '^$' | while read line; do
                    key=$(echo $line | cut -d= -f1)
                    value=$(echo $line | cut -d= -f2-)

                    # Mask password
                    if [[ $key == *"PASSWORD"* ]]; then
                        masked_value="${value//?/*}"
                        echo -e "  ${CYAN}$key${NC} = ${masked_value}"
                    else
                        echo -e "  ${CYAN}$key${NC} = ${value}"
                    fi
                done
                echo ""
            else
                echo -e "${RED}❌ .env file not found${NC}"
                echo ""
                echo "Create .env file:"
                echo -e "  ${CYAN}cp .env.example .env${NC}"
                echo ""
            fi
            ;;
        12)
            echo ""
            echo -e "${BLUE}Running Last Failed Test${NC}"
            echo ""
            npx playwright test --last-failed --reporter=list
            ;;
        13)
            echo ""
            echo -e "${BLUE}Opening Test Report${NC}"
            echo ""
            npx playwright show-report
            ;;
        0)
            echo ""
            echo -e "${GREEN}Goodbye!${NC}"
            echo ""
            exit 0
            ;;
        *)
            echo ""
            echo -e "${RED}Invalid choice: $choice${NC}"
            echo ""
            ;;
    esac

    echo ""
    echo -e "${YELLOW}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
    read -p "$(echo -e ${CYAN}Press Enter to continue...${NC})"
done
