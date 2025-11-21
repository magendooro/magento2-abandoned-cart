# Test Data Setup

This directory contains tools for setting up and managing test data for the Magendoo Abandoned Cart module.

## Quick Start

```bash
# From Magento root directory

# 1. Run quick setup script (automated)
./app/code/Magendoo/AbandonedCart/Test/Setup/quick-setup.sh

# OR

# 2. Use CLI command (manual)
bin/magento abandoned-cart:setup-test-data --guest-carts=10 --customer-carts=10
```

## Contents

### CLI Commands

#### `SetupTestDataCommand.php`
Creates realistic test data for abandoned cart testing.

**Usage:**
```bash
bin/magento abandoned-cart:setup-test-data \
    --guest-carts=5 \
    --customer-carts=5 \
    --products-per-cart=3 \
    --days-old=2 \
    --with-newsletter \
    --clean
```

**Options:**
- `--guest-carts` - Number of guest carts to create (default: 5)
- `--customer-carts` - Number of customer carts to create (default: 5)
- `--products-per-cart` - Products per cart (default: 3)
- `--days-old` - Days to backdate carts (default: 2)
- `--with-newsletter` - Subscribe some customers to newsletter
- `--clean` - Remove existing test data first

#### `CleanTestDataCommand.php`
Removes all test data created by the setup tools.

**Usage:**
```bash
# Clean everything
bin/magento abandoned-cart:clean-test-data --all

# Clean only quotes
bin/magento abandoned-cart:clean-test-data --quotes-only

# Force without confirmation
bin/magento abandoned-cart:clean-test-data --force
```

### Helper Classes

#### `TestDataGenerator.php`
Reusable helper class for creating test data programmatically.

**Example Usage:**
```php
use Magendoo\AbandonedCart\Test\Setup\TestDataGenerator;

// Inject via DI
public function __construct(
    private readonly TestDataGenerator $testDataGenerator
) {}

// Create test product
$product = $this->testDataGenerator->createTestProduct(
    'TEST-SKU-001',
    'Test Product Name',
    29.99
);

// Create test customer
$customer = $this->testDataGenerator->createTestCustomer(
    'test@example.com',
    true  // with newsletter
);

// Create guest cart
$cart = $this->testDataGenerator->createGuestCart(
    'guest@example.com',
    ['SKU1', 'SKU2', 'SKU3'],
    2  // days old
);

// Create customer cart
$cart = $this->testDataGenerator->createCustomerCart(
    $customerId,
    ['SKU1', 'SKU2'],
    3  // days old
);

// Clean all test data
$stats = $this->testDataGenerator->cleanTestData();
```

### SQL Scripts

Located in `sql/` directory:

#### `create-abandoned-carts.sql`
Manual SQL script to create abandoned carts directly in database.

**Usage:**
```bash
mysql -u root -p magento_db < sql/create-abandoned-carts.sql
```

**Features:**
- Creates guest and customer carts
- Adds cart items
- Sets proper timestamps
- Includes verification queries

#### `update-cart-timestamps.sql`
Updates existing cart timestamps to simulate abandonment.

**Usage:**
```bash
# Edit script to set @quote_id and @days_old
mysql -u root -p magento_db < sql/update-cart-timestamps.sql
```

#### `mark-cart-as-abandoned.sql`
Ensures a cart meets all abandonment criteria.

**Usage:**
```bash
# Edit script to set @quote_id
mysql -u root -p magento_db < sql/mark-cart-as-abandoned.sql
```

**Features:**
- Removes associated orders
- Sets is_active = 1
- Updates items count
- Backdates timestamps
- Recalculates totals

#### `cleanup-test-data.sql`
Removes all test data from database.

**Usage:**
```bash
mysql -u root -p magento_db < sql/cleanup-test-data.sql
```

### Scripts

#### `quick-setup.sh`
Automated bash script for complete test setup.

**Usage:**
```bash
./quick-setup.sh
```

**Features:**
- Environment validation
- Interactive configuration
- Test data creation
- Admin authentication
- API testing
- Configuration file generation
- Database verification

### Documentation

#### `FUNCTIONAL_TESTING_GUIDE.md`
Comprehensive guide for functional testing of the Abandoned Cart API.

**Contents:**
- Quick start guide
- API testing examples
- Database queries
- Troubleshooting
- Test scenarios
- Playwright E2E testing

## Test Data Patterns

All test data uses identifiable patterns:

### Email Domain
```
*@abandonedcart.test
```

### Product SKU Prefix
```
TEST-ABANDONED-*
```

### Customer Names
Based on email address:
- Email: `john.doe@abandonedcart.test`
- First Name: `John`
- Last Name: `Doe`

## Integration Testing

See `../Integration/TestDataGeneratorTest.php` for automated tests:

```bash
# Run integration tests
vendor/bin/phpunit -c dev/tests/integration/phpunit.xml.dist \
    app/code/Magendoo/AbandonedCart/Test/Integration/TestDataGeneratorTest.php
```

## Common Workflows

### Setup for API Testing

```bash
# 1. Create test data
bin/magento abandoned-cart:setup-test-data --guest-carts=20 --customer-carts=10

# 2. Get admin token
TOKEN=$(curl -s -X POST "http://localhost/rest/V1/integration/admin/token" \
     -H "Content-Type: application/json" \
     -d '{"username":"admin","password":"admin123"}' | tr -d '"')

# 3. Test API
curl -H "Authorization: Bearer $TOKEN" \
     "http://localhost/rest/V1/abandoned-carts?searchCriteria[pageSize]=10"

# 4. Clean up when done
bin/magento abandoned-cart:clean-test-data
```

### Setup for E2E Testing

```bash
# 1. Create comprehensive test data
bin/magento abandoned-cart:setup-test-data \
    --guest-carts=10 \
    --customer-carts=10 \
    --products-per-cart=3 \
    --days-old=2 \
    --with-newsletter

# 2. Run Playwright tests
cd Test/Playwright
npm test

# 3. Clean up
bin/magento abandoned-cart:clean-test-data
```

### Manual Database Testing

```bash
# 1. Create carts via SQL
mysql -u root -p magento_db < sql/create-abandoned-carts.sql

# 2. Verify in database
mysql -u root -p magento_db -e "
    SELECT entity_id, customer_email, items_count, grand_total
    FROM quote
    WHERE is_active = 1 AND items_count > 0
    LIMIT 10;"

# 3. Test API
# ... (use curl commands)

# 4. Clean up
mysql -u root -p magento_db < sql/cleanup-test-data.sql
```

## Troubleshooting

### Test Data Not Appearing in API

1. **Check cart age:**
   ```sql
   SELECT entity_id, created_at, DATEDIFF(NOW(), created_at) AS days_old
   FROM quote
   WHERE customer_email LIKE '%@abandonedcart.test';
   ```

2. **Verify abandonment criteria:**
   - `is_active = 1`
   - `items_count > 0`
   - `created_at` older than threshold

3. **Check configuration:**
   ```bash
   bin/magento config:show abandoned_cart/criteria/threshold_days
   bin/magento config:show abandoned_cart/criteria/include_guest_carts
   ```

### Command Fails with DI Error

```bash
# Recompile DI
bin/magento setup:di:compile

# Clear cache
bin/magento cache:flush
```

### MySQL Connection Error

Verify database credentials in `app/etc/env.php`:
```php
'db' => [
    'connection' => [
        'default' => [
            'host' => 'localhost',
            'dbname' => 'magento',
            'username' => 'root',
            'password' => 'password',
        ]
    ]
]
```

## File Structure

```
Test/Setup/
├── README.md                          # This file
├── FUNCTIONAL_TESTING_GUIDE.md        # Comprehensive testing guide
├── TestDataGenerator.php              # Helper class
├── quick-setup.sh                     # Automated setup script
└── sql/
    ├── create-abandoned-carts.sql     # Create test carts
    ├── update-cart-timestamps.sql     # Backdate timestamps
    ├── mark-cart-as-abandoned.sql     # Fix abandonment criteria
    └── cleanup-test-data.sql          # Remove test data
```

## Best Practices

1. **Always clean up test data** after testing to avoid database bloat
2. **Use CLI commands** for automated testing
3. **Use SQL scripts** for debugging specific issues
4. **Use TestDataGenerator** in integration tests
5. **Verify in database** before troubleshooting API issues
6. **Check logs** (`var/log/`) for errors
7. **Clear cache** after configuration changes

## Support

For issues or questions:
- Check logs: `var/log/system.log`, `var/log/exception.log`
- Review documentation: `docs/` directory
- Consult functional testing guide: `FUNCTIONAL_TESTING_GUIDE.md`

---

**Last Updated:** 2025-11-21
**Version:** 1.0.0
