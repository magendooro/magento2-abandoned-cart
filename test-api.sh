#!/bin/bash
# Quick Test Script for Abandoned Cart API
# Usage: ./test-api.sh [admin_username] [admin_password]

BASE_URL="http://localhost:8081/rest"
ADMIN_USER="${1:-admin}"
ADMIN_PASS="${2:-}"

echo "=========================================="
echo "Abandoned Cart API - Quick Test"
echo "=========================================="
echo ""

# Check if password provided
if [ -z "$ADMIN_PASS" ]; then
    echo "Usage: ./test-api.sh [admin_username] [admin_password]"
    echo ""
    echo "Example:"
    echo "  ./test-api.sh admin YourAdminPassword123"
    echo ""
    exit 1
fi

echo "Step 1: Getting admin token..."
echo "-------------------------------"

TOKEN_RESPONSE=$(curl -s -X POST "${BASE_URL}/V1/integration/admin/token" \
  -H "Content-Type: application/json" \
  -d "{\"username\":\"${ADMIN_USER}\",\"password\":\"${ADMIN_PASS}\"}")

# Remove quotes from token
TOKEN=$(echo "$TOKEN_RESPONSE" | tr -d '"')

if [ -z "$TOKEN" ] || [ "$TOKEN" = "null" ]; then
    echo "❌ Failed to get token. Check your credentials."
    echo "Response: $TOKEN_RESPONSE"
    exit 1
fi

echo "✅ Token received: ${TOKEN:0:20}...${TOKEN: -10}"
echo ""

echo "Step 2: Fetching abandoned carts..."
echo "------------------------------------"

RESPONSE=$(curl -s -X GET "${BASE_URL}/V1/abandoned-carts?searchCriteria[pageSize]=5&searchCriteria[currentPage]=1" \
  -H "Authorization: Bearer ${TOKEN}" \
  -H "Content-Type: application/json")

# Pretty print JSON (requires jq, fallback to raw output)
if command -v jq &> /dev/null; then
    echo "$RESPONSE" | jq '.'

    TOTAL_COUNT=$(echo "$RESPONSE" | jq -r '.total_count // 0')
    ITEM_COUNT=$(echo "$RESPONSE" | jq -r '.items | length')

    echo ""
    echo "=========================================="
    echo "Summary:"
    echo "  Total abandoned carts: $TOTAL_COUNT"
    echo "  Returned in this page: $ITEM_COUNT"
    echo "=========================================="
    echo ""

    if [ "$ITEM_COUNT" -gt 0 ]; then
        echo "First cart details:"
        echo "$RESPONSE" | jq -r '.items[0] | "  Quote ID: \(.quote_id)\n  Email: \(.customer_email)\n  Total: $\(.grand_total)\n  Items: \(.items_count)\n  Created: \(.created_at)"'
    else
        echo "ℹ️  No abandoned carts found."
        echo ""
        echo "Possible reasons:"
        echo "  - No carts have been abandoned yet"
        echo "  - Threshold hours setting (default: 24h)"
        echo "  - API might be disabled in configuration"
        echo "  - Include guest carts might be disabled"
    fi
else
    echo "$RESPONSE"
    echo ""
    echo "⚠️  Install 'jq' for better formatted output: brew install jq"
fi

echo ""
echo "✅ Test complete!"
echo ""
echo "Next steps:"
echo "  1. View full API guide: cat API_USAGE_GUIDE.md"
echo "  2. Configure API: Admin → Stores → Configuration → Sales → Abandoned Cart API"
echo "  3. Test with Postman or your application"
echo ""
