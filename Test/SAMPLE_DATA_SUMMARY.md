# Sample Data Setup - Complete ✅

## Summary

Successfully created 10 abandoned carts with backdated timestamps for API testing.

## What Works ✅

### 1. Sample Data Created
- **Total**: 10 abandoned carts
- **Guest Carts**: 5 (ages: 48, 72, 120, 168, 336 hours)
- **Customer Carts**: 5 (ages: 48, 72, 120, 168, 336 hours)
- **Total Value**: $2,272.86
- **Created via**: SQL script (`Test/Setup/sql/create-sample-abandoned-carts.sql`)

### 2. API Endpoints Working
✅ `GET /V1/abandoned-carts` - **Fully functional**
✅ `GET /V1/abandoned-carts/:quoteId` - **Fully functional**

### 3. Configuration Enabled
```bash
abandoned_cart/api/enabled = 1
abandoned_cart/criteria/threshold_hours = 24
abandoned_cart/criteria/include_guest_carts = 1
```

### 4. Test Scripts Available
- ✅ `test-sample-data.sh` - Comprehensive 5-test suite
- ✅ `test-api-simple.sh` - Basic API test
- ✅ `test-metadata.sh` - Metadata endpoint test

## Test Results

### Shell Script Tests ✅
```bash
cd Test/Playwright
./test-sample-data.sh
```

**Results**:
- ✅ Total Count: 10 carts
- ✅ Date Filter (>= 2025-11-01): 10 carts
- ✅ Guest Carts: 5 carts
- ✅ Customer Carts: 5 carts
- ✅ High-Value Carts (>= $100): 6 carts

### API Response Structure ✅
```json
{
  "items": [
    {
      "quote_id": 148,
      "customer_id": 93,
      "customer_email": "customer1@abandonedcart.test",
      "customer_firstname": "Test",
      "customer_lastname": "Customer1",
      "store_id": 1,
      "created_at": "2025-11-19T12:18:25-05:00",
      "updated_at": "2025-11-19T12:18:25-05:00",
      "items_count": 2,
      "items_qty": 2,
      "base_grand_total": 199.99,
      "grand_total": 199.99,
      "base_currency_code": "USD",
      "quote_currency_code": "USD",
      "customer_is_guest": false,
      "customer_group_id": 0,
      "items": [],
      "customer_activity": {
        "total_orders": 0
      },
      "opt_in_status": {
        "newsletter_subscribed": false,
        "subscription_status": 2,
        "subscription_status_label": "Not Active"
      }
    }
    // ... 9 more carts
  ],
  "search_criteria": {
    "filter_groups": [],
    "page_size": 10
  },
  "total_count": 10
}
```

## Known Issues ⚠️

### 1. Metadata Endpoint Not Implemented
**Error**: `The "metadata" value's type is invalid. The "int" type was expected.`

**Endpoint**: `/V1/abandoned-carts/metadata`

**Status**: Not implemented in `etc/webapi.xml`

**Impact**:
- Metadata-related Playwright tests fail
- Marked as "optional" in documentation
- Does not affect core functionality

**Tests Affected**: ~118 metadata-related tests

### 2. Some Playwright Tests Have Issues
**Error**: `"%fieldName" is required. Enter and try again.`

**Cause**: Some tests not properly formatting SearchCriteria parameters

**Impact**: Affects tests that don't use URL-encoded parameters

**Resolution**: Use URL-encoded format:
```bash
# ✅ CORRECT
?searchCriteria%5BpageSize%5D=10

# ❌ INCORRECT
?searchCriteria[pageSize]=10
```

## Database Verification

```bash
# Check sample data exists
mysql -u root -e "SELECT entity_id, customer_email, customer_is_guest,
  items_count, TIMESTAMPDIFF(HOUR, created_at, NOW()) as hours_old,
  grand_total FROM quote WHERE customer_email LIKE '%abandonedcart.test%'
  ORDER BY created_at DESC;" magento
```

**Expected Output**: 10 rows with ages ranging from 48-336 hours

## Sample Data Details

### Guest Carts
| Email | Age | Total | Items |
|-------|-----|-------|-------|
| guest1@abandonedcart.test | 48 hrs | $125.50 | 3 |
| guest2@abandonedcart.test | 72 hrs | $89.99 | 2 |
| guest3@abandonedcart.test | 120 hrs | $299.00 | 5 |
| guest4@abandonedcart.test | 168 hrs | $45.00 | 1 |
| guest5@abandonedcart.test | 336 hrs | $567.89 | 4 |

### Customer Carts
| Email | Age | Total | Items |
|-------|-----|-------|-------|
| customer1@abandonedcart.test | 48 hrs | $199.99 | 2 |
| customer2@abandonedcart.test | 72 hrs | $350.00 | 3 |
| customer3@abandonedcart.test | 120 hrs | $75.50 | 1 |
| customer4@abandonedcart.test | 168 hrs | $420.00 | 4 |
| customer5@abandonedcart.test | 336 hrs | $99.99 | 2 |

## Cleanup

To remove test data:

```bash
# SQL cleanup
mysql -u root magento < app/code/Magendoo/AbandonedCart/Test/Setup/sql/cleanup-test-data.sql

# Or via CLI command (if implemented)
bin/magento abandoned-cart:clean-test-data
```

## Next Steps

1. ✅ Sample data created and verified
2. ✅ API tested and working with sample data
3. ⏭️ Implement metadata endpoint (optional)
4. ⏭️ Fix Playwright test SearchCriteria formatting
5. ⏭️ Add cart items to sample data (currently empty)

## Quick Commands

```bash
# Test API with sample data
cd Test/Playwright
./test-sample-data.sh

# View API response
./test-api-simple.sh

# Check metadata endpoint (currently fails)
./test-metadata.sh

# Database verification
mysql -u root -e "SELECT COUNT(*) as count FROM quote WHERE customer_email LIKE '%abandonedcart.test%'" magento
# Expected: 10
```

---

**Status**: ✅ Sample data fully functional for API testing
**Created**: 2025-11-21
**API Endpoint**: http://localhost:8081/rest/V1/abandoned-carts
