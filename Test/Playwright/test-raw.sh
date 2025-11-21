#!/bin/bash

echo "Getting admin token..."
TOKEN=$(curl -s -X POST "http://localhost:8081/rest/V1/integration/admin/token" \
    -H "Content-Type: application/json" \
    -d '{"username":"testadmin","password":"TestAdmin123!"}' | tr -d '"')

echo "Token: ${TOKEN:0:30}..."
echo ""
echo "=== RAW API RESPONSE ==="
curl -s -X GET "http://localhost:8081/rest/V1/abandoned-carts?searchCriteria[pageSize]=20" \
    -H "Authorization: Bearer $TOKEN" \
    -H "Content-Type: application/json"
echo ""
echo "=== END RESPONSE ==="
