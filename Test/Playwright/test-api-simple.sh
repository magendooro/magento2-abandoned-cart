#!/bin/bash

BASE_URL="http://localhost:8081"
USERNAME="testadmin"
PASSWORD="TestAdmin123!"

echo "🔐 Getting admin token..."
TOKEN=$(curl -s -X POST "${BASE_URL}/rest/V1/integration/admin/token" \
  -H "Content-Type: application/json" \
  -d "{\"username\":\"${USERNAME}\",\"password\":\"${PASSWORD}\"}" | tr -d '"')

echo "✅ Token: ${TOKEN:0:30}..."
echo ""
echo "🔍 Testing /V1/abandoned-carts endpoint..."
echo ""

curl -s -H "Authorization: Bearer ${TOKEN}" \
  "${BASE_URL}/rest/V1/abandoned-carts?searchCriteria%5BpageSize%5D=5" | jq '.'
