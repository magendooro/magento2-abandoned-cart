#!/bin/bash

BASE_URL="http://localhost:8081"
USERNAME="testadmin"
PASSWORD="TestAdmin123!"

echo "🔐 Getting admin token..."
TOKEN=$(curl -s -X POST "${BASE_URL}/rest/V1/integration/admin/token" \
  -H "Content-Type: application/json" \
  -d "{\"username\":\"${USERNAME}\",\"password\":\"${PASSWORD}\"}" | tr -d '"')

echo "✅ Token obtained"
echo ""
echo "🔍 Testing /rest/V1/admin/user/me endpoint..."
echo ""

RESPONSE=$(curl -s -w "\nHTTP_CODE:%{http_code}" \
  -H "Authorization: Bearer ${TOKEN}" \
  "${BASE_URL}/rest/V1/admin/user/me")

HTTP_CODE=$(echo "$RESPONSE" | grep "HTTP_CODE:" | cut -d: -f2)
BODY=$(echo "$RESPONSE" | sed '/HTTP_CODE:/d')

echo "HTTP Status: $HTTP_CODE"
echo ""
echo "Response:"
echo "$BODY" | jq '.' 2>/dev/null || echo "$BODY"
echo ""

if [ "$HTTP_CODE" = "200" ]; then
  echo "✅ Endpoint exists and is working"
elif [ "$HTTP_CODE" = "404" ]; then
  echo "❌ Endpoint not found (404)"
  echo ""
  echo "This endpoint is part of standard Magento Admin API, not the AbandonedCart module."
  echo "The endpoint may not exist in older Magento versions or may require additional configuration."
else
  echo "⚠️  Endpoint returned unexpected status: $HTTP_CODE"
fi
