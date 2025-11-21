# Playwright Test Suite for Magendoo AbandonedCart Module

Comprehensive end-to-end and API test suite for the Magento 2.4.x Abandoned Cart module.

## 🎯 Testing Individual Scenarios (NEW!)

Having issues? **Test individual concerns separately** with our isolated testing system:

```bash
# Test ONLY token creation (takes 3 seconds)
npm run test:token

# Test ONLY connectivity
npm run test:magento

# Interactive menu - easiest way to test
npm run test:interactive
```

**Why use isolated testing?**
- ✅ Test ONE thing at a time (no dependencies)
- ✅ Get detailed error messages with specific solutions
- ✅ Debug faster (3-10 seconds per test vs 5-10 minutes for full suite)
- ✅ Perfect for development and troubleshooting

See **[ISOLATED_TESTING_GUIDE.md](./ISOLATED_TESTING_GUIDE.md)** for complete guide.

---

## Table of Contents

- [Testing Individual Scenarios](#-testing-individual-scenarios-new)
- [Prerequisites](#prerequisites)
- [Installation](#installation)
- [Configuration](#configuration)
- [Running Tests](#running-tests)
- [Test Structure](#test-structure)
- [Test Scenarios](#test-scenarios)
- [Utilities](#utilities)
- [Test Data](#test-data)
- [Troubleshooting](#troubleshooting)
- [Best Practices](#best-practices)
- [CI/CD Integration](#cicd-integration)

## Prerequisites

### System Requirements

- **Node.js**: 18.x or higher
- **npm**: 9.x or higher
- **Magento 2**: 2.4.x instance with AbandonedCart module installed
- **Operating System**: macOS, Linux, or Windows

### Magento Requirements

1. **Module Installation**:
   ```bash
   cd /path/to/magento
   bin/magento module:enable Magendoo_AbandonedCart
   bin/magento setup:upgrade
   bin/magento cache:flush
   ```

2. **Admin User**: Admin account with full permissions

3. **Test Products**: Products with SKUs matching `TEST_PRODUCTS` in `utils/test-data.ts` should exist in your Magento instance, or update the SKUs to match your test products.

4. **API Configuration**:
   - Navigate to: **Stores → Configuration → Sales → Abandoned Cart API**
   - Enable API: **Yes**
   - Set threshold: **24 hours** (or as configured in `.env`)

## Installation

1. **Navigate to test directory**:
   ```bash
   cd app/code/Magendoo/AbandonedCart/Test/Playwright
   ```

2. **Install dependencies**:
   ```bash
   npm install
   ```

3. **Install Playwright browsers**:
   ```bash
   npm run install:browsers
   ```

4. **Install system dependencies** (Linux only):
   ```bash
   npm run install:deps
   ```

## Configuration

### Environment Setup

1. **Copy example environment file**:
   ```bash
   cp .env.example .env
   ```

2. **Edit `.env` file** with your Magento configuration:
   ```bash
   # Magento Base Configuration
   MAGENTO_BASE_URL=https://your-magento.test
   MAGENTO_ADMIN_USERNAME=admin
   MAGENTO_ADMIN_PASSWORD=your_admin_password

   # Store Configuration
   STORE_ID=1
   STORE_CODE=default

   # Abandoned Cart Configuration
   ABANDONED_CART_THRESHOLD_HOURS=24
   ABANDONED_CART_THRESHOLD_DAYS=1

   # Test Configuration
   TEST_TIMEOUT=30000
   API_TIMEOUT=10000
   WORKERS=4
   RETRIES=2

   # Debug
   DEBUG=false
   HEADLESS=true
   ```

3. **Generate Admin Token** (optional - auto-generated if not provided):
   ```bash
   # Via Magento CLI
   cd /path/to/magento
   bin/magento integration:token:create [integration-name]
   ```

### Test Data Preparation

Before running tests, ensure your Magento instance has:

1. **Test Products** (or update SKUs in `utils/test-data.ts`):
   - `TEST-SIMPLE-001` - Simple product ($10)
   - `TEST-SIMPLE-002` - Simple product ($25)
   - `TEST-VIRTUAL-001` - Virtual product ($15)

2. **Shipping Methods**: At least one shipping method enabled (e.g., Flat Rate)

3. **Payment Methods**: At least one payment method enabled (e.g., Check/Money Order)

## Running Tests

### Isolated Scenario Tests (Recommended for Debugging)

**Test individual concerns separately** - perfect when troubleshooting or developing:

```bash
# Interactive menu (easiest)
npm run test:interactive

# Specific scenarios
npm run test:token              # Test ONLY token creation
npm run test:magento            # Test ONLY Magento connectivity
npm run test:abandoned-carts    # Test ONLY abandoned-carts endpoint
npm run test:quote              # Test ONLY quote creation
npm run test:admin-api          # Test ONLY admin API access

# All isolated tests
npm run test:isolated

# Alternative testing methods
npm run test:token:curl         # Test with curl (no Playwright)
./test-scenario.sh token        # CLI runner
```

**Benefits**:
- ⚡ Fast (3-10 seconds vs 5-10 minutes)
- 🎯 Focused (one concern at a time)
- 🔍 Detailed errors (actionable solutions)
- 🐛 Easy debugging (no dependencies)

See **[ISOLATED_TESTING_GUIDE.md](./ISOLATED_TESTING_GUIDE.md)** for complete guide.

### All Tests

```bash
npm test
```

### Test Categories

```bash
# API tests only
npm run test:api

# E2E tests only
npm run test:e2e

# Integration tests only
npm run test:integration

# Smoke tests only (critical paths)
npm run test:smoke

# Regression tests only (comprehensive coverage)
npm run test:regression
```

### Specific Test Files

```bash
# Run specific test file
npx playwright test tests/api/abandoned-carts-list.spec.ts

# Run specific test by name
npx playwright test -g "should get abandoned carts with valid admin token"
```

### Debug Mode

```bash
# Run tests in headed mode (see browser)
npm run test:headed

# Run tests in debug mode (pause on errors)
npm run test:debug

# Run with Playwright UI (interactive mode)
npm run test:ui
```

### Parallel vs Sequential

```bash
# Parallel execution (faster, default)
npm run test:parallel

# Sequential execution (more stable)
npm run test:sequential
```

### Generate Reports

```bash
# Show HTML report
npm run test:report

# Reports are automatically generated after test runs in:
# - playwright-report/ (HTML)
# - test-results/results.json (JSON)
# - test-results/junit.xml (JUnit)
```

## Test Structure

```
Test/Playwright/
├── playwright.config.ts      # Playwright configuration
├── package.json              # Dependencies and scripts
├── tsconfig.json             # TypeScript configuration
├── .env.example              # Environment template
├── README.md                 # This file
├── tests/
│   ├── api/                  # API endpoint tests
│   │   ├── abandoned-carts-list.spec.ts
│   │   ├── abandoned-carts-single.spec.ts
│   │   └── abandoned-carts-metadata.spec.ts
│   ├── e2e/                  # End-to-end user flows
│   │   ├── guest-cart-abandonment.spec.ts
│   │   ├── customer-cart-abandonment.spec.ts
│   │   ├── guest-to-customer-conversion.spec.ts
│   │   └── newsletter-optin-tracking.spec.ts
│   └── integration/          # Integration scenarios
│       ├── cart-recovery.spec.ts
│       └── multi-store-carts.spec.ts
├── utils/                    # Helper utilities
│   ├── types.ts             # TypeScript interfaces
│   ├── magento-api.ts       # API client
│   ├── auth-helper.ts       # Authentication helper
│   ├── cart-helper.ts       # Cart operations
│   ├── customer-helper.ts   # Customer operations
│   └── test-data.ts         # Test data and fixtures
└── fixtures/                 # Test fixtures
    ├── products.json
    ├── customers.json
    └── admin-tokens.json
```

## Test Scenarios

### API Tests (`tests/api/`)

#### abandoned-carts-list.spec.ts
- ✓ Get abandoned carts with valid token
- ✓ Pagination (pageSize, currentPage)
- ✓ Filtering (store_id, email, date)
- ✓ Sorting (created_at, grand_total)
- ✓ Authentication/authorization
- ✓ Response structure validation
- ✓ Performance benchmarks

#### abandoned-carts-single.spec.ts
- ✓ Get single cart by quote ID
- ✓ Customer activity data
- ✓ Opt-in status data
- ✓ Cart items with options
- ✓ Recovery URL validation
- ✓ Error handling (404, 401)

#### abandoned-carts-metadata.spec.ts
- ✓ Metadata structure
- ✓ Total count/value calculations
- ✓ Average cart value
- ✓ Cache behavior
- ✓ Data consistency

### E2E Tests (`tests/e2e/`)

#### guest-cart-abandonment.spec.ts
- ✓ Complete guest checkout flow
- ✓ Multiple products in cart
- ✓ Cart totals calculation
- ✓ Email capture
- ✓ Abandonment tracking
- ✓ Recovery URL functionality

#### customer-cart-abandonment.spec.ts
- ✓ Logged-in customer flow
- ✓ Customer activity tracking
- ✓ Multiple products
- ✓ Session persistence
- ✓ Login/logout cart preservation

#### guest-to-customer-conversion.spec.ts
- ✓ Guest registration during checkout
- ✓ Cart preservation after registration
- ✓ Customer data association
- ✓ Checkout method tracking

#### newsletter-optin-tracking.spec.ts
- ✓ Subscribed customer status
- ✓ Non-subscribed customer status
- ✓ Subscription during checkout
- ✓ Subscription timestamp tracking

### Integration Tests (`tests/integration/`)

#### cart-recovery.spec.ts
- ✓ Cart removal after order completion
- ✓ Recovery URL tracking
- ✓ Cache invalidation
- ✓ Cross-session cart persistence

#### multi-store-carts.spec.ts
- ✓ Store filtering
- ✓ Currency per store
- ✓ Store-specific metadata
- ✓ Quote uniqueness across stores

## Utilities

### MagentoAPI (`utils/magento-api.ts`)

API client for interacting with Magento REST endpoints.

```typescript
import { MagentoAPI } from './utils/magento-api';

const api = new MagentoAPI(baseUrl, adminToken);

// Get abandoned carts
const carts = await api.getAbandonedCarts({
  pageSize: 10,
  filters: [
    { field: 'store_id', value: 1, condition_type: 'eq' }
  ]
});

// Get single cart
const cart = await api.getAbandonedCartByQuoteId(123);

// Get metadata
const metadata = await api.getMetadata();

// Cleanup
await api.dispose();
```

### AuthHelper (`utils/auth-helper.ts`)

Authentication and customer management.

```typescript
import { AuthHelper } from './utils/auth-helper';

const authHelper = new AuthHelper(baseUrl, adminUser, adminPass);

// Get admin token
const token = await authHelper.getAdminToken();

// Create test customer
const customer = await authHelper.createTestCustomer({
  email: 'test@example.com',
  firstname: 'John',
  lastname: 'Doe',
  password: 'Test123!@#'
});

// Cleanup
await authHelper.cleanupTestCustomers();
```

### CartHelper (`utils/cart-helper.ts`)

Shopping cart operations.

```typescript
import { CartHelper } from './utils/cart-helper';

const cartHelper = new CartHelper(page, baseUrl);

// Add product
await cartHelper.addProductToCart('SKU123', 2);

// Go to checkout
await cartHelper.goToCheckout();

// Fill shipping
await cartHelper.fillShippingAddress(address);

// Abandon cart
await cartHelper.abandonCart();
```

### CustomerHelper (`utils/customer-helper.ts`)

Customer account operations.

```typescript
import { CustomerHelper } from './utils/customer-helper';

const customerHelper = new CustomerHelper(page, baseUrl);

// Login
await customerHelper.login('email@example.com', 'password');

// Register
await customerHelper.register({
  email: 'new@example.com',
  firstname: 'Jane',
  lastname: 'Smith',
  password: 'Pass123!@#'
});

// Logout
await customerHelper.logout();
```

## Test Data

### Test Products

Default test products are defined in `utils/test-data.ts`:

```typescript
export const TEST_PRODUCTS = {
  simple: { sku: 'TEST-SIMPLE-001', price: 10.00 },
  simple2: { sku: 'TEST-SIMPLE-002', price: 25.00 },
  virtual: { sku: 'TEST-VIRTUAL-001', price: 15.00 }
};
```

**To use your own products**, update these SKUs or create products matching these SKUs in Magento.

### Test Customers

Customers are dynamically created during tests with unique emails:

```typescript
import { generateCustomer } from './utils/test-data';

const customer = generateCustomer('registered');
// Returns: { email: 'test.1234567890.abc123@example.com', ... }
```

### Test Addresses

Pre-defined addresses for different countries:

```typescript
import { TEST_ADDRESSES } from './utils/test-data';

await cartHelper.fillShippingAddress(TEST_ADDRESSES.usa);
```

## Troubleshooting

### Common Issues

#### 1. Tests fail with "401 Unauthorized"

**Solution**:
```bash
# Verify admin credentials in .env
# Re-generate admin token
cd /path/to/magento
bin/magento integration:token:create test-integration

# Update .env with new token
ADMIN_TOKEN=your_new_token
```

#### 2. Products not found

**Solution**:
```bash
# Option 1: Update SKUs in utils/test-data.ts to match your products

# Option 2: Create test products in Magento
cd /path/to/magento
bin/magento catalog:product:create --sku="TEST-SIMPLE-001" --name="Test Product" --price=10
```

#### 3. Slow test execution

**Solution**:
```bash
# Reduce workers for stability
WORKERS=1 npm test

# Increase timeouts in .env
TEST_TIMEOUT=60000
```

#### 4. Browser not launching

**Solution**:
```bash
# Reinstall browsers
npm run install:browsers

# Check system dependencies (Linux)
npm run install:deps
```

#### 5. No abandoned carts found

**Solution**:
- Verify API is enabled in Magento admin
- Check threshold configuration matches `.env`
- Ensure carts have items and email
- Wait for threshold period to pass

### Debug Tips

1. **Run in headed mode** to see browser:
   ```bash
   npm run test:headed
   ```

2. **Enable debug logging**:
   ```bash
   DEBUG=true npm test
   ```

3. **Use Playwright Inspector**:
   ```bash
   npm run test:debug
   ```

4. **Check Magento logs**:
   ```bash
   tail -f var/log/system.log
   tail -f var/log/exception.log
   ```

5. **Verify API manually**:
   ```bash
   curl -X GET "https://your-magento.test/rest/V1/abandoned-carts" \
     -H "Authorization: Bearer YOUR_TOKEN"
   ```

## Best Practices

### Writing Tests

1. **Use descriptive test names**:
   ```typescript
   test('should include customer_activity for customer carts', async () => {
     // ...
   });
   ```

2. **Add tags for organization**:
   ```typescript
   /**
    * @tag @api @smoke @regression
    */
   test('should get abandoned carts', async () => {
     // ...
   });
   ```

3. **Clean up test data**:
   ```typescript
   test.afterEach(async () => {
     await authHelper.cleanupTestCustomers();
     await api.dispose();
   });
   ```

4. **Use proper waits**:
   ```typescript
   // Good - wait for specific element
   await page.waitForSelector('.success-message');

   // Avoid - arbitrary timeout
   await page.waitForTimeout(5000);
   ```

5. **Handle flaky tests**:
   ```typescript
   // Use retry configuration
   test.describe.configure({ retries: 2 });
   ```

### Running in CI/CD

```yaml
# Example GitHub Actions workflow
name: Playwright Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - uses: actions/setup-node@v3
        with:
          node-version: 18

      - name: Install dependencies
        run: npm ci
        working-directory: app/code/Magendoo/AbandonedCart/Test/Playwright

      - name: Install Playwright
        run: npx playwright install --with-deps
        working-directory: app/code/Magendoo/AbandonedCart/Test/Playwright

      - name: Run tests
        run: npm test
        working-directory: app/code/Magendoo/AbandonedCart/Test/Playwright
        env:
          MAGENTO_BASE_URL: ${{ secrets.MAGENTO_URL }}
          MAGENTO_ADMIN_USERNAME: ${{ secrets.ADMIN_USER }}
          MAGENTO_ADMIN_PASSWORD: ${{ secrets.ADMIN_PASS }}

      - name: Upload test results
        if: always()
        uses: actions/upload-artifact@v3
        with:
          name: playwright-report
          path: app/code/Magendoo/AbandonedCart/Test/Playwright/playwright-report/
```

## Performance Benchmarks

Expected test execution times:

| Test Suite | Tests | Time (Sequential) | Time (Parallel) |
|------------|-------|-------------------|-----------------|
| API Tests | 30+ | ~5 min | ~2 min |
| E2E Tests | 20+ | ~15 min | ~5 min |
| Integration | 10+ | ~8 min | ~3 min |
| **Total** | **60+** | **~28 min** | **~10 min** |

*Times are approximate and depend on system performance and network speed.*

## Coverage Goals

- **API Coverage**: 100% of endpoints and response fields
- **E2E Coverage**: All critical user flows
- **Error Scenarios**: All expected error conditions
- **Edge Cases**: Boundary conditions and unusual inputs

## Support

For issues or questions:

1. Check this README
2. Review test output and logs
3. Check Magento logs (`var/log/`)
4. Review module documentation in `docs/`
5. Open an issue with:
   - Test output
   - Magento version
   - Node.js version
   - Full error stack trace

## License

Proprietary - Magendoo

## Version History

- **1.0.0** (2024-01) - Initial release
  - Complete API test coverage
  - E2E guest and customer flows
  - Integration tests
  - Multi-browser support
