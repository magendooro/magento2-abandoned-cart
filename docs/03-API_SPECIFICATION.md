# API Specification

## REST API

### Base URL
```
{store_base_url}/rest/{store_code}/V1/
```

### Authentication
All endpoints require authentication:
- **Header**: `Authorization: Bearer {token}`
- **Token Types**: OAuth, Admin, Integration

### Endpoints

#### GET /V1/abandoned-carts

Retrieve paginated list of abandoned carts.

**Request**

```http
GET /V1/abandoned-carts?searchCriteria[filter_groups][0][filters][0][field]=store_id&searchCriteria[filter_groups][0][filters][0][value]=1&searchCriteria[pageSize]=50&searchCriteria[currentPage]=1
```

**Query Parameters (SearchCriteria)**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| searchCriteria[pageSize] | integer | Yes | Items per page (max: configurable, default: 50) |
| searchCriteria[currentPage] | integer | Yes | Page number (starts at 1) |
| searchCriteria[sortOrders][0][field] | string | No | Sort field (created_at, updated_at, items_count) |
| searchCriteria[sortOrders][0][direction] | string | No | Sort direction (ASC, DESC) |
| searchCriteria[filter_groups][n][filters][m][field] | string | No | Filter field |
| searchCriteria[filter_groups][n][filters][m][value] | mixed | No | Filter value |
| searchCriteria[filter_groups][n][filters][m][condition_type] | string | No | Filter condition (eq, neq, gt, lt, gteq, lteq, like, in) |

**Available Filters**

| Field | Type | Description |
|-------|------|-------------|
| store_id | integer | Store view ID |
| customer_group_id | integer | Customer group ID |
| created_at_from | string | ISO 8601 date (inclusive) |
| created_at_to | string | ISO 8601 date (inclusive) |
| items_count | integer | Number of items in cart |
| cart_value_min | float | Minimum cart value |
| cart_value_max | float | Maximum cart value |

**Response (200 OK)**

```json
{
  "items": [
    {
      "quote_id": 12345,
      "customer_id": 678,
      "customer_email": "customer@example.com",
      "customer_firstname": "John",
      "customer_lastname": "Doe",
      "store_id": 1,
      "created_at": "2025-11-15T10:30:00+00:00",
      "updated_at": "2025-11-15T11:45:00+00:00",
      "items_count": 3,
      "items_qty": 5.0,
      "base_grand_total": 129.99,
      "grand_total": 129.99,
      "base_currency_code": "USD",
      "quote_currency_code": "USD",
      "customer_is_guest": false,
      "customer_group_id": 1,
      "items": [
        {
          "item_id": 54321,
          "sku": "PRODUCT-001",
          "name": "Product Name",
          "qty": 2.0,
          "price": 49.99,
          "base_price": 49.99,
          "row_total": 99.98,
          "base_row_total": 99.98,
          "product_type": "simple",
          "product_options": [
            {
              "option_code": "color",
              "option_value": "Blue",
              "option_label": "Color"
            }
          ],
          "extension_attributes": {}
        }
      ],
      "customer_activity": {
        "last_login_at": "2025-11-14T15:20:00+00:00",
        "last_order_at": "2025-10-01T12:00:00+00:00",
        "total_orders": 5
      },
      "opt_in_status": {
        "newsletter_subscribed": true,
        "subscription_status": 1,
        "subscription_status_label": "Subscribed"
      },
      "extension_attributes": {}
    }
  ],
  "search_criteria": {
    "filter_groups": [...],
    "sort_orders": [...],
    "page_size": 50,
    "current_page": 1
  },
  "total_count": 1247
}
```

**Error Responses**

```json
// 400 Bad Request - Invalid parameters
{
  "message": "Invalid search criteria",
  "errors": [
    {
      "code": "INVALID_PAGE_SIZE",
      "message": "Page size must be between 1 and 500"
    }
  ]
}

// 401 Unauthorized
{
  "message": "The consumer isn't authorized to access %resources."
}

// 403 Forbidden
{
  "message": "The consumer isn't authorized to access Vendor_AbandonedCart::view"
}

// 500 Internal Server Error
{
  "message": "An error occurred while processing your request",
  "trace": null
}
```

---

#### GET /V1/abandoned-carts/:quoteId

Retrieve single abandoned cart by quote ID.

**Request**
```http
GET /V1/abandoned-carts/12345
```

**Path Parameters**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| quoteId | integer | Yes | Quote ID |

**Response (200 OK)**

```json
{
  "quote_id": 12345,
  "customer_id": 678,
  "customer_email": "customer@example.com",
  ...
  // Same structure as items in list response
}
```

**Error Responses**

```json
// 404 Not Found
{
  "message": "Abandoned cart with ID 12345 not found"
}
```

---

#### GET /V1/abandoned-carts/metadata

Retrieve metadata about abandoned carts (aggregate statistics).

**Request**
```http
GET /V1/abandoned-carts/metadata?storeId=1
```

**Query Parameters**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| storeId | integer | No | Store ID (default: current store) |

**Response (200 OK)**

```json
{
  "total_abandoned_carts": 1247,
  "total_items": 3542,
  "total_value": 156789.50,
  "average_cart_value": 125.75,
  "average_items_per_cart": 2.84,
  "oldest_cart_date": "2025-09-15T10:00:00+00:00",
  "newest_cart_date": "2025-11-20T16:30:00+00:00",
  "by_customer_group": [
    {
      "customer_group_id": 1,
      "customer_group_name": "General",
      "cart_count": 1050,
      "total_value": 132000.00
    }
  ],
  "by_store": [
    {
      "store_id": 1,
      "store_name": "Main Store",
      "cart_count": 847,
      "total_value": 105000.00
    }
  ],
  "cache_timestamp": "2025-11-20T17:00:00+00:00"
}
```

---

## GraphQL API

### Schema Definition

```graphql
type Query {
    abandonedCarts(
        pageSize: Int = 20
        currentPage: Int = 1
        filter: AbandonedCartFilterInput
        sort: AbandonedCartSortInput
    ): AbandonedCartsOutput @doc(description: "Retrieve abandoned shopping carts")

    abandonedCart(
        quoteId: Int!
    ): AbandonedCart @doc(description: "Retrieve single abandoned cart by ID")

    abandonedCartsMetadata(
        storeId: Int
    ): AbandonedCartsMetadata @doc(description: "Retrieve abandoned carts statistics")
}

"""Abandoned cart data"""
type AbandonedCart {
    quote_id: Int! @doc(description: "Quote ID")
    customer_id: Int @doc(description: "Customer ID")
    customer_email: String! @doc(description: "Customer email address")
    customer_firstname: String @doc(description: "Customer first name")
    customer_lastname: String @doc(description: "Customer last name")
    store_id: Int! @doc(description: "Store view ID")
    created_at: String! @doc(description: "Cart creation timestamp (ISO 8601)")
    updated_at: String! @doc(description: "Last update timestamp (ISO 8601)")
    items_count: Int! @doc(description: "Number of unique items")
    items_qty: Float! @doc(description: "Total quantity of all items")
    base_grand_total: Float! @doc(description: "Grand total in base currency")
    grand_total: Float! @doc(description: "Grand total in quote currency")
    base_currency_code: String! @doc(description: "Base currency code")
    quote_currency_code: String! @doc(description: "Quote currency code")
    customer_is_guest: Boolean! @doc(description: "Is guest customer")
    customer_group_id: Int @doc(description: "Customer group ID")
    items: [AbandonedCartItem!]! @doc(description: "Cart items")
    customer_activity: CustomerActivity @doc(description: "Customer engagement data")
    opt_in_status: OptInStatus @doc(description: "Newsletter subscription status")
}

"""Cart item data"""
type AbandonedCartItem {
    item_id: Int! @doc(description: "Quote item ID")
    sku: String! @doc(description: "Product SKU")
    name: String! @doc(description: "Product name")
    qty: Float! @doc(description: "Quantity")
    price: Float! @doc(description: "Price in quote currency")
    base_price: Float! @doc(description: "Price in base currency")
    row_total: Float! @doc(description: "Row total in quote currency")
    base_row_total: Float! @doc(description: "Row total in base currency")
    product_type: String! @doc(description: "Product type (simple, configurable, etc.)")
    product_options: [ProductOption!] @doc(description: "Custom product options")
}

"""Product option data"""
type ProductOption {
    option_code: String! @doc(description: "Option code")
    option_value: String! @doc(description: "Option value")
    option_label: String @doc(description: "Option label")
}

"""Customer activity tracking"""
type CustomerActivity {
    last_login_at: String @doc(description: "Last login timestamp (ISO 8601)")
    last_order_at: String @doc(description: "Last order timestamp (ISO 8601)")
    total_orders: Int @doc(description: "Total number of orders")
}

"""Newsletter opt-in status"""
type OptInStatus {
    newsletter_subscribed: Boolean! @doc(description: "Is subscribed to newsletter")
    subscription_status: Int! @doc(description: "Subscription status code")
    subscription_status_label: String! @doc(description: "Subscription status label")
}

"""Abandoned carts query output"""
type AbandonedCartsOutput {
    items: [AbandonedCart!]! @doc(description: "Array of abandoned carts")
    page_info: SearchResultPageInfo! @doc(description: "Pagination metadata")
    total_count: Int! @doc(description: "Total number of matching carts")
}

"""Filter options for abandoned carts"""
input AbandonedCartFilterInput {
    store_id: FilterEqualTypeInput @doc(description: "Filter by store ID")
    customer_group_id: FilterEqualTypeInput @doc(description: "Filter by customer group")
    created_at: FilterRangeTypeInput @doc(description: "Filter by creation date range")
    items_count: FilterRangeTypeInput @doc(description: "Filter by items count")
    cart_value: FilterRangeTypeInput @doc(description: "Filter by cart value range")
}

"""Sort options for abandoned carts"""
input AbandonedCartSortInput {
    created_at: SortEnum @doc(description: "Sort by creation date")
    updated_at: SortEnum @doc(description: "Sort by update date")
    items_count: SortEnum @doc(description: "Sort by items count")
    grand_total: SortEnum @doc(description: "Sort by cart value")
}

"""Aggregate statistics"""
type AbandonedCartsMetadata {
    total_abandoned_carts: Int! @doc(description: "Total number of abandoned carts")
    total_items: Int! @doc(description: "Total items across all carts")
    total_value: Float! @doc(description: "Total value of all abandoned carts")
    average_cart_value: Float! @doc(description: "Average cart value")
    average_items_per_cart: Float! @doc(description: "Average items per cart")
    oldest_cart_date: String @doc(description: "Oldest cart creation date")
    newest_cart_date: String @doc(description: "Newest cart creation date")
    by_customer_group: [CustomerGroupStats!]! @doc(description: "Breakdown by customer group")
    by_store: [StoreStats!]! @doc(description: "Breakdown by store")
    cache_timestamp: String! @doc(description: "Cache generation timestamp")
}

type CustomerGroupStats {
    customer_group_id: Int!
    customer_group_name: String!
    cart_count: Int!
    total_value: Float!
}

type StoreStats {
    store_id: Int!
    store_name: String!
    cart_count: Int!
    total_value: Float!
}
```

### GraphQL Query Examples

#### Retrieve Abandoned Carts with Filters

```graphql
query GetAbandonedCarts {
  abandonedCarts(
    pageSize: 20
    currentPage: 1
    filter: {
      store_id: { eq: "1" }
      created_at: {
        from: "2025-11-01"
        to: "2025-11-30"
      }
      cart_value: {
        from: "50"
        to: "500"
      }
    }
    sort: {
      created_at: DESC
    }
  ) {
    items {
      quote_id
      customer_email
      created_at
      grand_total
      items_count
      items {
        sku
        name
        qty
        price
        product_options {
          option_code
          option_value
          option_label
        }
      }
      customer_activity {
        last_login_at
        total_orders
      }
      opt_in_status {
        newsletter_subscribed
        subscription_status_label
      }
    }
    page_info {
      page_size
      current_page
      total_pages
    }
    total_count
  }
}
```

#### Retrieve Single Cart

```graphql
query GetAbandonedCart {
  abandonedCart(quoteId: 12345) {
    quote_id
    customer_email
    customer_firstname
    customer_lastname
    created_at
    grand_total
    items {
      sku
      name
      qty
      price
    }
  }
}
```

#### Retrieve Metadata

```graphql
query GetMetadata {
  abandonedCartsMetadata(storeId: 1) {
    total_abandoned_carts
    total_value
    average_cart_value
    by_customer_group {
      customer_group_name
      cart_count
      total_value
    }
  }
}
```

---

## Response Headers

All successful responses include:

```http
HTTP/1.1 200 OK
Content-Type: application/json
X-RateLimit-Limit: 1000
X-RateLimit-Remaining: 999
X-RateLimit-Reset: 1637424000
Cache-Control: private, max-age=3600
X-Magento-Cache-Debug: HIT
```

---

## Rate Limiting

| Limit Type | Default Value | Configurable |
|------------|---------------|--------------|
| Requests per minute | 60 | Yes |
| Requests per hour | 1000 | Yes |
| Max page size | 500 | Yes |
| Concurrent requests | 10 | Yes |

**Rate Limit Response (429 Too Many Requests)**

```json
{
  "message": "Rate limit exceeded",
  "retry_after": 60
}
```

---

## Pagination Best Practices

### For API Consumers

1. **Always specify page size**: Don't rely on defaults
2. **Check total_count**: Calculate total pages needed
3. **Iterate until exhausted**: Continue until `current_page * page_size >= total_count`
4. **Handle empty results**: Check if `items` array is empty
5. **Cache responses**: Implement client-side caching with TTL

### Example Pagination Loop

```javascript
let currentPage = 1;
let totalPages = 1;
const pageSize = 100;
const allCarts = [];

do {
  const response = await fetch(
    `/rest/V1/abandoned-carts?searchCriteria[currentPage]=${currentPage}&searchCriteria[pageSize]=${pageSize}`
  );
  const data = await response.json();

  allCarts.push(...data.items);
  totalPages = Math.ceil(data.total_count / pageSize);
  currentPage++;
} while (currentPage <= totalPages);

console.log(`Retrieved ${allCarts.length} abandoned carts`);
```

---

## Webhook Support (Future Enhancement)

Future versions may support webhooks for real-time notifications:

```json
POST /external-system/webhook
{
  "event": "cart.abandoned",
  "quote_id": 12345,
  "customer_email": "customer@example.com",
  "timestamp": "2025-11-20T18:00:00+00:00",
  "cart_value": 129.99
}
```
