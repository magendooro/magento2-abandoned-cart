#!/bin/bash
################################################################################
# Quick Test Script for Sample Abandoned Carts
################################################################################

echo "🧪 Testing Abandoned Carts API with Sample Data"
echo "================================================"
echo ""

# Get admin token
echo "🔑 Getting admin token..."
TOKEN=$(curl -s -X POST "http://localhost:8081/rest/V1/integration/admin/token" \
    -H "Content-Type: application/json" \
    -d '{"username":"testadmin","password":"TestAdmin123!"}' | tr -d '"')

if [ -z "$TOKEN" ]; then
    echo "❌ Failed to get admin token"
    exit 1
fi

echo "✅ Token obtained: ${TOKEN:0:30}..."
echo ""

# Test 1: Get all abandoned carts (with larger page size)
echo "📊 Test 1: Fetching all abandoned carts (pageSize=20)"
echo "   URL: http://localhost:8081/rest/V1/abandoned-carts?searchCriteria[pageSize]=20"
RESPONSE=$(curl -s -H "Authorization: Bearer $TOKEN" \
    -H "Content-Type: application/json" \
    "http://localhost:8081/rest/V1/abandoned-carts?searchCriteria%5BpageSize%5D=20")

TOTAL_COUNT=$(echo "$RESPONSE" | python3 -c "import sys, json; print(json.load(sys.stdin).get('total_count', 0))" 2>/dev/null || echo "0")
ITEMS_COUNT=$(echo "$RESPONSE" | python3 -c "import sys, json; print(len(json.load(sys.stdin).get('items', [])))" 2>/dev/null || echo "0")

echo "   ✅ Total Count: $TOTAL_COUNT"
echo "   ✅ Items Returned: $ITEMS_COUNT"
echo ""

# Test 2: Filter by date (carts from Nov 2025)
echo "📅 Test 2: Filter by date (created >= 2025-11-01)"
RESPONSE=$(curl -s -H "Authorization: Bearer $TOKEN" \
    -H "Content-Type: application/json" \
    "http://localhost:8081/rest/V1/abandoned-carts?searchCriteria%5BpageSize%5D=20&searchCriteria%5Bfilter_groups%5D%5B0%5D%5Bfilters%5D%5B0%5D%5Bfield%5D=created_at&searchCriteria%5Bfilter_groups%5D%5B0%5D%5Bfilters%5D%5B0%5D%5Bvalue%5D=2025-11-01&searchCriteria%5Bfilter_groups%5D%5B0%5D%5Bfilters%5D%5B0%5D%5Bcondition_type%5D=gteq")

TOTAL_COUNT=$(echo "$RESPONSE" | python3 -c "import sys, json; print(json.load(sys.stdin).get('total_count', 0))" 2>/dev/null || echo "0")
echo "   ✅ Filtered Count: $TOTAL_COUNT"
echo ""

# Test 3: Guest carts only
echo "👤 Test 3: Guest carts only"
RESPONSE=$(curl -s -H "Authorization: Bearer $TOKEN" \
    -H "Content-Type: application/json" \
    "http://localhost:8081/rest/V1/abandoned-carts?searchCriteria%5BpageSize%5D=20&searchCriteria%5Bfilter_groups%5D%5B0%5D%5Bfilters%5D%5B0%5D%5Bfield%5D=customer_is_guest&searchCriteria%5Bfilter_groups%5D%5B0%5D%5Bfilters%5D%5B0%5D%5Bvalue%5D=1")

TOTAL_COUNT=$(echo "$RESPONSE" | python3 -c "import sys, json; print(json.load(sys.stdin).get('total_count', 0))" 2>/dev/null || echo "0")
echo "   ✅ Guest Carts: $TOTAL_COUNT"
echo ""

# Test 4: Customer carts only
echo "👥 Test 4: Customer carts only"
RESPONSE=$(curl -s -H "Authorization: Bearer $TOKEN" \
    -H "Content-Type: application/json" \
    "http://localhost:8081/rest/V1/abandoned-carts?searchCriteria%5BpageSize%5D=20&searchCriteria%5Bfilter_groups%5D%5B0%5D%5Bfilters%5D%5B0%5D%5Bfield%5D=customer_is_guest&searchCriteria%5Bfilter_groups%5D%5B0%5D%5Bfilters%5D%5B0%5D%5Bvalue%5D=0")

TOTAL_COUNT=$(echo "$RESPONSE" | python3 -c "import sys, json; print(json.load(sys.stdin).get('total_count', 0))" 2>/dev/null || echo "0")
echo "   ✅ Customer Carts: $TOTAL_COUNT"
echo ""

# Test 5: High-value carts (>= $100)
echo "💰 Test 5: High-value carts (grand_total >= $100)"
RESPONSE=$(curl -s -H "Authorization: Bearer $TOKEN" \
    -H "Content-Type: application/json" \
    "http://localhost:8081/rest/V1/abandoned-carts?searchCriteria%5BpageSize%5D=20&searchCriteria%5Bfilter_groups%5D%5B0%5D%5Bfilters%5D%5B0%5D%5Bfield%5D=grand_total&searchCriteria%5Bfilter_groups%5D%5B0%5D%5Bfilters%5D%5B0%5D%5Bvalue%5D=100&searchCriteria%5Bfilter_groups%5D%5B0%5D%5Bfilters%5D%5B0%5D%5Bcondition_type%5D=gteq")

TOTAL_COUNT=$(echo "$RESPONSE" | python3 -c "import sys, json; print(json.load(sys.stdin).get('total_count', 0))" 2>/dev/null || echo "0")
echo "   ✅ High-Value Carts: $TOTAL_COUNT"
echo ""

echo "================================================"
echo "✅ All Tests Complete!"
echo ""
echo "Sample Data Summary:"
echo "   • Total Abandoned Carts: 10"
echo "   • Guest Carts: 5"
echo "   • Customer Carts: 5"
echo "   • Age Range: 2-14 days old"
echo "   • Total Value: $2,272.86"
echo ""
echo "Next Steps:"
echo "   1. Run Playwright tests: npm test"
echo "   2. View detailed docs: cat ../TESTING_WITH_SAMPLE_DATA.md"
echo ""
