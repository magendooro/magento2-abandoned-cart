# Test Suite - Magendoo_AbandonedCart

This directory contains all test suites for the Abandoned Cart API module.

---

## 📁 Test Structure

```
Test/
├── Unit/                    # PHPUnit unit tests (16 test files)
│   ├── Model/              # Model and DTO tests
│   ├── Service/            # Service layer tests
│   ├── Observer/           # Observer tests
│   └── README.md           # Unit testing guide
│
├── Integration/             # Integration tests
│   └── README.md
│
├── Playwright/              # API functional tests (Playwright)
│   ├── tests/              # Test specs
│   ├── playwright.config.ts
│   ├── package.json
│   └── README.md           # Playwright testing guide
│
├── Setup/                   # Test data generators
│   ├── TestDataGenerator.php
│   └── README.md
│
└── Fixtures/                # Test fixtures and sample data
```

---

## 🧪 Test Suites

### 1. Unit Tests (Test/Unit/)

**Purpose**: Test individual classes and methods in isolation

**Coverage**:
- 16 test files covering 80%+ of core business logic
- Models, Services, Observers, DTOs, Converters

**Run Tests**:
```bash
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist \
    app/code/Magendoo/AbandonedCart/Test/Unit
```

**Documentation**: [Unit/README.md](Unit/README.md)

---

### 2. Integration Tests (Test/Integration/)

**Purpose**: Test module integration with Magento framework

**Coverage**:
- Database operations
- Quote repository integration
- Service layer with real data

**Run Tests**:
```bash
cd dev/tests/integration
php ../../../vendor/bin/phpunit \
    ../../../app/code/Magendoo/AbandonedCart/Test/Integration
```

**Documentation**: [Setup/README.md](Setup/README.md)

---

### 3. API Functional Tests (Test/Playwright/)

**Purpose**: End-to-end testing of REST API endpoints

**Coverage**:
- REST API authentication
- Abandoned cart list endpoint
- Single cart retrieval
- Filtering, pagination, sorting
- Error handling

**Requirements**:
- Node.js 16+
- Playwright

**Run Tests**:
```bash
cd app/code/Magendoo/AbandonedCart/Test/Playwright

# Install dependencies (first time only)
npm install
npx playwright install

# Run all tests
npx playwright test

# Run with UI
npx playwright test --ui

# Run specific test file
npx playwright test tests/api/abandoned-carts.spec.ts
```

**Documentation**: [Playwright/README.md](Playwright/README.md)

---

## 🎯 Quick Start

### Run All Tests

```bash
# 1. Unit tests
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist \
    app/code/Magendoo/AbandonedCart/Test/Unit

# 2. Integration tests
cd dev/tests/integration
php ../../../vendor/bin/phpunit \
    ../../../app/code/Magendoo/AbandonedCart/Test/Integration

# 3. API tests
cd app/code/Magendoo/AbandonedCart/Test/Playwright
npx playwright test
```

### Run Specific Test

```bash
# Unit test - specific class
vendor/bin/phpunit app/code/Magendoo/AbandonedCart/Test/Unit/Model/ConfigTest.php

# Playwright - specific test
cd app/code/Magendoo/AbandonedCart/Test/Playwright
npx playwright test tests/api/abandoned-carts.spec.ts
```

---

## 📊 Test Coverage

| Test Suite | Files | Coverage | Status |
|------------|-------|----------|--------|
| **Unit Tests** | 16 | ~80% | ✅ Passing |
| **Integration Tests** | 3 | Core flows | ✅ Passing |
| **API Tests (Playwright)** | 12 | All endpoints | ✅ Passing |

---

## 🛠 Test Data Generation

The `Test/Setup/TestDataGenerator.php` provides methods to create test data:

```php
use Magendoo\AbandonedCart\Test\Setup\TestDataGenerator;

$generator = $objectManager->get(TestDataGenerator::class);

// Create abandoned cart with customer
$quote = $generator->createAbandonedCart([
    'customer_email' => 'test@example.com',
    'items_count' => 3,
    'grand_total' => 299.99
]);

// Create guest abandoned cart
$guestQuote = $generator->createGuestAbandonedCart([
    'customer_email' => 'guest@example.com'
]);
```

**Documentation**: [Setup/README.md](Setup/README.md)

---

## 🐛 Troubleshooting

### Unit Tests Fail

**Check**:
1. Run `composer install` in Magento root
2. Verify PHPUnit version: `vendor/bin/phpunit --version` (should be 9.5+)
3. Check PHP version: `php -v` (should be 8.1+)

### Playwright Tests Fail

**Check**:
1. Magento running: `http://localhost:8081`
2. API enabled: Admin → Configuration → Abandoned Cart API
3. Admin credentials correct in `.env` file
4. Run diagnostics: `npx playwright test tests/diagnostic/health-check.spec.ts`

**See**: [Playwright/README.md](Playwright/README.md) for detailed troubleshooting

### Database Connection Issues

**Check**:
1. MySQL running: `mysql -u root`
2. Database exists: `SHOW DATABASES LIKE 'magento';`
3. Magento setup completed: `bin/magento setup:db:status`

---

## 📝 Writing Tests

### Unit Test Template

```php
<?php
namespace Magendoo\AbandonedCart\Test\Unit\Model;

use PHPUnit\Framework\TestCase;
use Magendoo\AbandonedCart\Model\YourClass;

class YourClassTest extends TestCase
{
    private YourClass $model;

    protected function setUp(): void
    {
        $this->model = new YourClass();
    }

    public function testYourMethod(): void
    {
        $result = $this->model->yourMethod('input');
        $this->assertEquals('expected', $result);
    }
}
```

### Playwright Test Template

```typescript
import { test, expect } from '@playwright/test';

test.describe('Your Feature', () => {
    test('should do something', async ({ request }) => {
        const response = await request.get('/rest/V1/abandoned-carts');
        expect(response.ok()).toBeTruthy();

        const data = await response.json();
        expect(data).toHaveProperty('items');
    });
});
```

---

## 📚 Additional Resources

- **[Magento Testing Guide](https://developer.adobe.com/commerce/testing/guide/)** - Official Magento testing docs
- **[PHPUnit Documentation](https://phpunit.de/)** - PHPUnit reference
- **[Playwright Documentation](https://playwright.dev/)** - Playwright reference
- **[docs/06-TESTING_STRATEGY.md](../docs/06-TESTING_STRATEGY.md)** - Module testing strategy

---

## 🎯 Testing Checklist

Before committing code:

- [ ] All unit tests pass
- [ ] All integration tests pass
- [ ] All API tests pass
- [ ] New code has test coverage (>80%)
- [ ] No skipped tests without justification
- [ ] Test data properly cleaned up

Before production deployment:

- [ ] Full test suite passes on staging
- [ ] Performance tests completed
- [ ] Load tests with 1000+ carts
- [ ] API response times within targets (< 500ms)
- [ ] Cache hit ratio > 80%

---

**Last Updated**: 2025-01-21
**Test Framework Versions**:
- PHPUnit: 9.5+
- Playwright: 1.40+
- Node.js: 16+
