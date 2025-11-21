#!/bin/bash

# Test abandoned-carts API endpoint

BASE_URL="http://localhost:8081"
USERNAME="testadmin"
PASSWORD="TestAdmin123!"

echo "🔐 Getting admin token..."
TOKEN=$(curl -s -X POST "${BASE_URL}/rest/V1/integration/admin/token" \
  -H "Content-Type: application/json" \
  -d "{\"username\":\"${USERNAME}\",\"password\":\"${PASSWORD}\"}" | tr -d '"')

if [ -z "$TOKEN" ]; then
  echo "❌ Failed to get token"
  exit 1
fi

echo "✅ Token obtained: ${TOKEN:0:20}..."
echo ""
echo "🔍 Testing /V1/abandoned-carts endpoint..."
echo ""

RESPONSE=$(curl -s -w "\nHTTP_CODE:%{http_code}" \
  -H "Authorization: Bearer ${TOKEN}" \
  "${BASE_URL}/rest/V1/abandoned-carts?searchCriteria[pageSize]=5")

HTTP_CODE=$(echo "$RESPONSE" | grep "HTTP_CODE:" | cut -d: -f2)
BODY=$(echo "$RESPONSE" | sed '/HTTP_CODE:/d')

echo "HTTP Status: $HTTP_CODE"
echo ""
echo "Response Body:"
echo "$BODY" | jq '.' 2>/dev/null || echo "$BODY"
echo ""

if [ "$HTTP_CODE" = "200" ]; then
  echo "✅ API endpoint is working"

  # Parse response
  TOTAL_COUNT=$(echo "$BODY" | jq -r '.total_count // 0' 2>/dev/null)
  ITEM_COUNT=$(echo "$BODY" | jq -r '.items | length // 0' 2>/dev/null)

  echo ""
  echo "📊 Summary:"
  echo "  Total abandoned carts: $TOTAL_COUNT"
  echo "  Items in response: $ITEM_COUNT"
else
  echo "❌ API endpoint returned error $HTTP_CODE"
fi
