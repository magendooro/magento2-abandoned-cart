# Abandoned Cart API - Usage Guide

## Quick Start

### Base URL
```
http://localhost:8081/rest
```

### Available Endpoints

1. **GET /V1/abandoned-carts** - List all abandoned carts with filters
2. **GET /V1/abandoned-carts/:quoteId** - Get single abandoned cart by ID

---

## Step 1: Enable the API

First, enable the API in Magento Admin:

**Admin Path**: `Stores → Configuration → Sales → Abandoned Cart API`

**Required Settings**:
- ✅ Enable API: **Yes**
- ✅ Enable REST API: **Yes**
- Threshold Hours: **24** (carts abandoned for 24+ hours)
- Include Guest Carts: **No** (only logged-in customers by default)

---

## Step 2: Get Admin Authentication Token

### Create Integration Token (Recommended)

**Admin Path**: `System → Integrations → Add New Integration`

1. **Name**: `Abandoned Cart API`
2. **Your Password**: Enter your admin password
3. **API Tab → Resource Access**: Select:
   - `Magendoo_AbandonedCart::view` (View Abandoned Carts)
   - Or select "All" for testing

4. Save and **Activate** the integration
5. Copy the **Access Token** (you'll need this for API calls)

### OR: Get Admin Token via API (Alternative)

```bash
curl -X POST http://localhost:8081/rest/V1/integration/admin/token \
  -H "Content-Type: application/json" \
  -d '{
    "username": "admin",
    "password": "your_admin_password"
  }'
```

**Response**:
```json
"your-admin-token-here-abc123xyz"
```

**Save this token** - you'll use it in all API requests.

---

## Step 3: Call the Abandoned Cart API

### Example 1: List All Abandoned Carts

**Basic Request** (Get first 20 abandoned carts):

```bash
curl -X GET "http://localhost:8081/rest/V1/abandoned-carts?searchCriteria[pageSize]=20&searchCriteria[currentPage]=1" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json"
```

**Expected Response**:
```json
{
  "items": [
    {
      "quote_id": 42,
      "customer_id": 15,
      "customer_email": "customer@example.com",
      "customer_firstname": "John",
      "customer_lastname": "Doe",
      "store_id": 1,
      "created_at": "2025-01-20T10:30:00+00:00",
      "updated_at": "2025-01-20T15:45:00+00:00",
      "items_count": 3,
      "items_qty": 5.0,
      "base_grand_total": 249.99,
      "grand_total": 249.99,
      "base_currency_code": "USD",
      "quote_currency_code": "USD",
      "customer_is_guest": false,
      "customer_group_id": 1,
      "items": [
        {
          "item_id": 123,
          "product_id": 456,
          "sku": "PROD-001",
          "name": "Premium Widget",
          "qty": 2.0,
          "price": 99.99,
          "base_price": 99.99,
          "row_total": 199.98,
          "base_row_total": 199.98,
          "product_type": "simple"
        }
      ],
      "customer_activity": {
        "customer_id": 15,
        "last_login_at": "2025-01-20T08:15:00+00:00",
        "total_orders": 5,
        "last_order_at": "2025-01-15T12:00:00+00:00"
      },
      "opt_in_status": {
        "customer_id": 15,
        "newsletter_subscribed": true,
        "subscribed_at": "2024-12-01T10:00:00+00:00"
      }
    }
  ],
  "search_criteria": {
    "filter_groups": [],
    "page_size": 20,
    "current_page": 1
  },
  "total_count": 47
}
```

---

### Example 2: Filter by Store and Date Range

**Filter abandoned carts from store 1, created in the last 48 hours:**

```bash
curl -X GET "http://localhost:8081/rest/V1/abandoned-carts?\
searchCriteria[filter_groups][0][filters][0][field]=store_id&\
searchCriteria[filter_groups][0][filters][0][value]=1&\
searchCriteria[filter_groups][0][filters][0][condition_type]=eq&\
searchCriteria[filter_groups][1][filters][0][field]=created_at&\
searchCriteria[filter_groups][1][filters][0][value]=2025-01-19&\
searchCriteria[filter_groups][1][filters][0][condition_type]=gteq&\
searchCriteria[pageSize]=50&\
searchCriteria[currentPage]=1" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json"
```

---

### Example 3: Filter by Email

**Find abandoned carts for specific customer email:**

```bash
curl -X GET "http://localhost:8081/rest/V1/abandoned-carts?\
searchCriteria[filter_groups][0][filters][0][field]=customer_email&\
searchCriteria[filter_groups][0][filters][0][value]=customer@example.com&\
searchCriteria[filter_groups][0][filters][0][condition_type]=eq" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json"
```

---

### Example 4: Filter by Cart Value

**Find high-value abandoned carts (> $100):**

```bash
curl -X GET "http://localhost:8081/rest/V1/abandoned-carts?\
searchCriteria[filter_groups][0][filters][0][field]=grand_total&\
searchCriteria[filter_groups][0][filters][0][value]=100&\
searchCriteria[filter_groups][0][filters][0][condition_type]=gt&\
searchCriteria[pageSize]=100" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json"
```

---

### Example 5: Get Single Abandoned Cart by Quote ID

```bash
curl -X GET "http://localhost:8081/rest/V1/abandoned-carts/42" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json"
```

**Response**: Single cart object (same structure as items in list response)

---

## Available Filter Conditions

You can filter by these fields:

| Field | Type | Example Value | Description |
|-------|------|---------------|-------------|
| `quote_id` | int | `42` | Quote/Cart ID |
| `customer_id` | int | `15` | Customer ID (registered users only) |
| `customer_email` | string | `customer@example.com` | Customer email |
| `store_id` | int | `1` | Store ID |
| `created_at` | datetime | `2025-01-20` | Cart creation date |
| `updated_at` | datetime | `2025-01-20T10:00:00` | Last update date |
| `grand_total` | float | `100.00` | Cart total value |
| `items_count` | int | `3` | Number of items |
| `customer_is_guest` | bool | `0` | Guest cart (0=registered, 1=guest) |

### Filter Condition Types

| Condition | Description | Example |
|-----------|-------------|---------|
| `eq` | Equal to | `value=1` |
| `neq` | Not equal to | `value=1` |
| `gt` | Greater than | `value=100` |
| `gteq` | Greater than or equal | `value=100` |
| `lt` | Less than | `value=500` |
| `lteq` | Less than or equal | `value=500` |
| `like` | Pattern match | `value=%@example.com` |
| `in` | In array | `value=1,2,3` |
| `nin` | Not in array | `value=1,2,3` |

---

## Sorting

**Sort by updated date (newest first):**

```bash
curl -X GET "http://localhost:8081/rest/V1/abandoned-carts?\
searchCriteria[sortOrders][0][field]=updated_at&\
searchCriteria[sortOrders][0][direction]=DESC&\
searchCriteria[pageSize]=20" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json"
```

**Sort Options**:
- `ASC` - Ascending (oldest first)
- `DESC` - Descending (newest first)

---

## Pagination

The API uses cursor-based pagination:

**Parameters**:
- `searchCriteria[pageSize]` - Items per page (default: 50, max: 100)
- `searchCriteria[currentPage]` - Page number (starts at 1)

**Example - Get page 3 with 25 items per page:**

```bash
curl -X GET "http://localhost:8081/rest/V1/abandoned-carts?\
searchCriteria[pageSize]=25&\
searchCriteria[currentPage]=3" \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Content-Type: application/json"
```

**Response includes**:
```json
{
  "items": [...],
  "search_criteria": {
    "page_size": 25,
    "current_page": 3
  },
  "total_count": 142
}
```

**Calculate total pages**: `ceil(total_count / page_size)` = `ceil(142 / 25)` = 6 pages

---

## Error Responses

### 401 Unauthorized
```json
{
  "message": "The consumer isn't authorized to access %resources.",
  "parameters": {
    "resources": "Magendoo_AbandonedCart::view"
  }
}
```

**Fix**: Check your authentication token or ACL permissions.

### 404 Not Found
```json
{
  "message": "No such entity with quoteId = 999"
}
```

**Fix**: The quote ID doesn't exist or isn't an abandoned cart.

### 503 Service Unavailable
```json
{
  "message": "Abandoned Cart API is currently disabled"
}
```

**Fix**: Enable the API in Admin → Configuration → Abandoned Cart API.

---

## Testing with Postman

### Import Collection

1. **Create New Request**
2. **Method**: GET
3. **URL**: `http://localhost:8081/rest/V1/abandoned-carts`
4. **Headers**:
   - `Authorization`: `Bearer YOUR_TOKEN`
   - `Content-Type`: `application/json`
5. **Params** (Query Params):
   - `searchCriteria[pageSize]`: `20`
   - `searchCriteria[currentPage]`: `1`

### Environment Variables

Create these Postman environment variables:
- `base_url`: `http://localhost:8081/rest`
- `admin_token`: `your-token-here`

Then use: `{{base_url}}/V1/abandoned-carts` with header `Authorization: Bearer {{admin_token}}`

---

## PHP/cURL Example

```php
<?php
$baseUrl = 'http://localhost:8081/rest';
$token = 'your-admin-token';

// Build search criteria
$params = [
    'searchCriteria' => [
        'filter_groups' => [
            [
                'filters' => [
                    [
                        'field' => 'store_id',
                        'value' => 1,
                        'condition_type' => 'eq'
                    ]
                ]
            ]
        ],
        'pageSize' => 50,
        'currentPage' => 1,
        'sortOrders' => [
            [
                'field' => 'updated_at',
                'direction' => 'DESC'
            ]
        ]
    ]
];

$url = $baseUrl . '/V1/abandoned-carts?' . http_build_query($params);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $token,
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $data = json_decode($response, true);

    echo "Total abandoned carts: " . $data['total_count'] . "\n";

    foreach ($data['items'] as $cart) {
        echo sprintf(
            "Quote #%d - %s (%s) - $%.2f - %d items\n",
            $cart['quote_id'],
            $cart['customer_email'],
            $cart['customer_firstname'] . ' ' . $cart['customer_lastname'],
            $cart['grand_total'],
            $cart['items_count']
        );
    }
} else {
    echo "Error: HTTP " . $httpCode . "\n";
    echo $response . "\n";
}
```

---

## JavaScript/Fetch Example

```javascript
const baseUrl = 'http://localhost:8081/rest';
const token = 'your-admin-token';

async function getAbandonedCarts() {
    const params = new URLSearchParams({
        'searchCriteria[pageSize]': 20,
        'searchCriteria[currentPage]': 1,
        'searchCriteria[sortOrders][0][field]': 'updated_at',
        'searchCriteria[sortOrders][0][direction]': 'DESC'
    });

    const response = await fetch(`${baseUrl}/V1/abandoned-carts?${params}`, {
        method: 'GET',
        headers: {
            'Authorization': `Bearer ${token}`,
            'Content-Type': 'application/json'
        }
    });

    if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${await response.text()}`);
    }

    const data = await response.json();

    console.log(`Total: ${data.total_count} abandoned carts`);

    data.items.forEach(cart => {
        console.log(`Quote #${cart.quote_id}:`, {
            email: cart.customer_email,
            total: `$${cart.grand_total}`,
            items: cart.items_count,
            created: cart.created_at
        });
    });

    return data;
}

// Usage
getAbandonedCarts()
    .then(data => console.log('Success:', data))
    .catch(error => console.error('Error:', error));
```

---

## Performance Optimization

### Caching

The module automatically caches results for 1 hour (configurable in Admin).

**Cache Status**:
```bash
bin/magento cache:status | grep abandoned_cart
```

**Clear Cache**:
```bash
bin/magento cache:flush abandoned_cart
```

### Response Time Targets

| Operation | Target | Cache Hit |
|-----------|--------|-----------|
| List 100 carts | < 500ms | < 10ms |
| Single cart | < 100ms | < 5ms |
| With filters | < 1000ms | < 50ms |

### Reduce Payload Size

**Exclude customer activity and opt-in data** (if not needed):

Admin Configuration:
- `Abandoned Cart API → Data Privacy → Include Customer Activity`: **No**
- `Abandoned Cart API → Data Privacy → Include Newsletter Status`: **No**

This reduces response size by ~30%.

---

## Troubleshooting

### No carts returned but you have abandoned carts

**Check**:
1. API enabled? `Stores → Configuration → Abandoned Cart API`
2. Threshold hours: Carts must be older than configured threshold (default: 24 hours)
3. Include guest carts? If disabled, only logged-in customers are included
4. Quote is_active = 1? Converted quotes (orders) are excluded

**Verify abandoned carts in database**:
```sql
SELECT entity_id, customer_email, created_at, updated_at, items_count, grand_total, is_active
FROM quote
WHERE is_active = 1
AND items_count > 0
AND customer_id IS NOT NULL
AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR);
```

### Token expired

Admin tokens expire. Create a new one or use Integration tokens (don't expire).

### Slow response times

1. Enable cache: `Abandoned Cart API → Cache Settings → Enable Cache`
2. Check indexes: `bin/magento indexer:status`
3. Verify MySQL query performance: Enable slow query log

---

## Configuration Reference

**Admin Path**: `Stores → Configuration → Sales → Abandoned Cart API`

### API Settings
- `Enable API` - Master switch
- `Enable REST API` - Enable /V1/abandoned-carts endpoints
- `Default Page Size` - Default items per page (default: 50)
- `Max Page Size` - Maximum allowed page size (default: 100)

### Abandonment Criteria
- `Threshold Hours` - Hours before cart is considered abandoned (default: 24)
- `Include Guest Carts` - Include guest/non-logged-in carts (default: No)
- `Minimum Cart Value` - Exclude carts below this value (default: 0)

### Cache Settings
- `Enable Cache` - Cache API responses (default: Yes)
- `Cache Lifetime` - Cache TTL in seconds (default: 3600 = 1 hour)

### Data Privacy
- `Include PII` - Include customer names, emails (default: Yes)
- `Anonymize Guest Emails` - Hash guest emails for privacy (default: No)

---

## Support

For issues or questions:
1. Check module logs: `var/log/system.log` and `var/log/abandoned_cart.log`
2. Verify module enabled: `bin/magento module:status Magendoo_AbandonedCart`
3. Check API permissions in Integration settings

---

**API Version**: 1.0.0
**Module**: Magendoo_AbandonedCart
**Magento Version**: 2.4.8-p3+
**Last Updated**: 2025-01-21
