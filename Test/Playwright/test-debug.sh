#!/bin/bash

echo "Getting admin token..."
TOKEN=$(curl -s -X POST "http://localhost:8081/rest/V1/integration/admin/token" \
    -H "Content-Type: application/json" \
    -d '{"username":"testadmin","password":"TestAdmin123!"}' | tr -d '"')

if [ -z "$TOKEN" ]; then
    echo "Failed to get admin token"
    exit 1
fi

echo "Token: ${TOKEN:0:30}..."
echo ""
echo "Making API request..."
echo ""

curl -s -X GET "http://localhost:8081/rest/V1/abandoned-carts?searchCriteria[pageSize]=20" \
    -H "Authorization: Bearer $TOKEN" \
    -H "Content-Type: application/json" | python3 -m json.tool

echo ""
echo "Total count:"
RESPONSE=$(curl -s -X GET "http://localhost:8081/rest/V1/abandoned-carts?searchCriteria[pageSize]=20" \
    -H "Authorization: Bearer $TOKEN" \
    -H "Content-Type: application/json")

echo "$RESPONSE" | python3 -c "import sys, json; data = json.load(sys.stdin); print('Total:', data.get('total_count', 0)); print('Items:', len(data.get('items', [])))"
