#!/bin/bash

# Get admin token
echo "Getting admin token..."
TOKEN_RESPONSE=$(curl -s -X POST "http://localhost:8081/rest/V1/integration/admin/token" \
    -H "Content-Type: application/json" \
    -d '{"username":"testadmin","password":"TestAdmin123!"}')

ADMIN_TOKEN=$(echo "$TOKEN_RESPONSE" | tr -d '"')

if [ -z "$ADMIN_TOKEN" ] || [ "$ADMIN_TOKEN" = "null" ]; then
    echo "Failed to get admin token"
    echo "Response: $TOKEN_RESPONSE"
    exit 1
fi

echo "Token obtained: ${ADMIN_TOKEN:0:20}..."
echo ""
echo "Testing abandoned carts API with date filter..."
echo "URL: http://localhost:8081/rest/V1/abandoned-carts?searchCriteria[pageSize]=10&searchCriteria[filter_groups][0][filters][0][field]=created_at&searchCriteria[filter_groups][0][filters][0][value]=2025-11-01&searchCriteria[filter_groups][0][filters][0][condition_type]=gteq"
echo ""

# Test API with date filter
curl -s -X GET "http://localhost:8081/rest/V1/abandoned-carts?searchCriteria[pageSize]=10&searchCriteria[filter_groups][0][filters][0][field]=created_at&searchCriteria[filter_groups][0][filters][0][value]=2025-11-01&searchCriteria[filter_groups][0][filters][0][condition_type]=gteq" \
    -H "Authorization: Bearer $ADMIN_TOKEN" \
    -H "Content-Type: application/json" | python3 -m json.tool
