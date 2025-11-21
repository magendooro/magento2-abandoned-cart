# Testing Strategy

## Overview

This document outlines the comprehensive testing strategy for the Abandoned Cart module, ensuring quality, reliability, and performance.

---

## Test Pyramid

```
         /\
        /  \  End-to-End (5%)
       /____\
      /      \  Integration (25%)
     /________\
    /          \ Unit (70%)
   /____________\
```

**Target Coverage**: 80% minimum code coverage

---

## Unit Testing

### Test Structure

**Location**: `Test/Unit/`

### Coverage Requirements

All classes must have unit tests covering:
- Constructor dependency injection
- Public method functionality
- Edge cases and error conditions
- Exception handling
- Data validation

### Example: ConfigInterface Unit Test

**Location**: `Test/Unit/Model/ConfigTest.php`

```php
<?php
namespace Vendor\AbandonedCart\Test\Unit\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;
use Vendor\AbandonedCart\Model\Config;

/**
 * @covers \Vendor\AbandonedCart\Model\Config
 */
class ConfigTest extends TestCase
{
    private Config $config;
    private ScopeConfigInterface $scopeConfig;

    protected function setUp(): void
    {
        $this->scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $this->config = new Config($this->scopeConfig);
    }

    public function testIsEnabled(): void
    {
        $this->scopeConfig->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/api/enabled', 'store', null)
            ->willReturn(true);

        $this->assertTrue($this->config->isEnabled());
    }

    public function testGetDefaultPageSize(): void
    {
        $this->scopeConfig->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/api/default_page_size', 'store', null)
            ->willReturn('50');

        $this->assertEquals(50, $this->config->getDefaultPageSize());
    }

    public function testGetAbandonmentThresholdDays(): void
    {
        $this->scopeConfig->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/criteria/threshold_days', 'store', 1)
            ->willReturn('7');

        $this->assertEquals(7, $this->config->getAbandonmentThresholdDays(1));
    }
}
```

### Example: Repository Unit Test

**Location**: `Test/Unit/Model/AbandonedCartRepositoryTest.php`

```php
<?php
namespace Vendor\AbandonedCart\Test\Unit\Model;

use Magento\Framework\Api\SearchCriteriaInterface;
use PHPUnit\Framework\TestCase;
use Vendor\AbandonedCart\Model\AbandonedCartRepository;
use Vendor\AbandonedCart\Api\ConfigInterface;
use Vendor\AbandonedCart\Service\AbandonedCartService;

/**
 * @covers \Vendor\AbandonedCart\Model\AbandonedCartRepository
 */
class AbandonedCartRepositoryTest extends TestCase
{
    private AbandonedCartRepository $repository;
    private ConfigInterface $config;
    private AbandonedCartService $service;
    private SearchCriteriaInterface $searchCriteria;

    protected function setUp(): void
    {
        $this->config = $this->createMock(ConfigInterface::class);
        $this->service = $this->createMock(AbandonedCartService::class);
        $this->searchCriteria = $this->createMock(SearchCriteriaInterface::class);

        $this->repository = new AbandonedCartRepository(
            $this->config,
            $this->service
        );
    }

    public function testGetListWhenDisabled(): void
    {
        $this->config->expects($this->once())
            ->method('isEnabled')
            ->willReturn(false);

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('Abandoned Cart API is disabled');

        $this->repository->getList($this->searchCriteria);
    }

    public function testGetListSuccess(): void
    {
        $this->config->expects($this->once())
            ->method('isEnabled')
            ->willReturn(true);

        $expectedResults = $this->createMock(
            \Vendor\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterface::class
        );

        $this->service->expects($this->once())
            ->method('getAbandonedCarts')
            ->with($this->searchCriteria)
            ->willReturn($expectedResults);

        $result = $this->repository->getList($this->searchCriteria);

        $this->assertSame($expectedResults, $result);
    }
}
```

### Running Unit Tests

```bash
# Run all unit tests
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist app/code/Vendor/AbandonedCart/Test/Unit

# Run with coverage
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist \
    --coverage-html var/coverage/unit \
    app/code/Vendor/AbandonedCart/Test/Unit

# Run specific test class
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist \
    app/code/Vendor/AbandonedCart/Test/Unit/Model/ConfigTest.php
```

---

## Integration Testing

### Test Structure

**Location**: `Test/Integration/`

### Coverage Areas

1. **Database Queries**: Verify quote filtering and indexing
2. **Service Contracts**: Test full business logic flow
3. **Configuration**: Test config value retrieval
4. **Data Converters**: Test entity-to-DTO conversion
5. **Cache Operations**: Test cache storage and invalidation

### Example: Repository Integration Test

**Location**: `Test/Integration/Model/AbandonedCartRepositoryTest.php`

```php
<?php
namespace Vendor\AbandonedCart\Test\Integration\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Vendor\AbandonedCart\Api\AbandonedCartRepositoryInterface;

/**
 * @magentoDbIsolation enabled
 * @magentoAppArea adminhtml
 */
class AbandonedCartRepositoryTest extends TestCase
{
    private AbandonedCartRepositoryInterface $repository;
    private SearchCriteriaBuilder $searchCriteriaBuilder;

    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->repository = $objectManager->get(AbandonedCartRepositoryInterface::class);
        $this->searchCriteriaBuilder = $objectManager->get(SearchCriteriaBuilder::class);
    }

    /**
     * @magentoDataFixture Vendor_AbandonedCart::Test/Integration/_files/abandoned_carts.php
     * @magentoConfigFixture current_store abandoned_cart/api/enabled 1
     */
    public function testGetListReturnsAbandonedCarts(): void
    {
        $searchCriteria = $this->searchCriteriaBuilder
            ->setPageSize(10)
            ->setCurrentPage(1)
            ->create();

        $result = $this->repository->getList($searchCriteria);

        $this->assertGreaterThan(0, $result->getTotalCount());
        $this->assertNotEmpty($result->getItems());
        $this->assertContainsOnlyInstancesOf(
            \Vendor\AbandonedCart\Api\Data\AbandonedCartInterface::class,
            $result->getItems()
        );
    }

    /**
     * @magentoDataFixture Vendor_AbandonedCart::Test/Integration/_files/abandoned_carts.php
     * @magentoConfigFixture current_store abandoned_cart/api/enabled 1
     * @magentoConfigFixture current_store abandoned_cart/criteria/include_guest_carts 0
     */
    public function testGetListExcludesGuestCarts(): void
    {
        $searchCriteria = $this->searchCriteriaBuilder
            ->setPageSize(100)
            ->setCurrentPage(1)
            ->create();

        $result = $this->repository->getList($searchCriteria);

        foreach ($result->getItems() as $cart) {
            $this->assertFalse(
                $cart->getCustomerIsGuest(),
                'Guest carts should be excluded when config disabled'
            );
        }
    }

    /**
     * @magentoConfigFixture current_store abandoned_cart/api/enabled 0
     */
    public function testGetListThrowsExceptionWhenDisabled(): void
    {
        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);

        $searchCriteria = $this->searchCriteriaBuilder->create();
        $this->repository->getList($searchCriteria);
    }
}
```

### Test Fixtures

**Location**: `Test/Integration/_files/abandoned_carts.php`

```php
<?php
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\TestFramework\Helper\Bootstrap;

$objectManager = Bootstrap::getObjectManager();
$quoteFactory = $objectManager->get(QuoteFactory::class);
$productRepository = $objectManager->get(ProductRepositoryInterface::class);

// Create abandoned cart for registered customer
$quote = $quoteFactory->create();
$quote->setStoreId(1)
    ->setIsActive(1)
    ->setCustomerId(1)
    ->setCustomerEmail('customer@example.com')
    ->setCustomerFirstname('John')
    ->setCustomerLastname('Doe')
    ->setCustomerIsGuest(false)
    ->setCustomerGroupId(1)
    ->setCreatedAt(date('Y-m-d H:i:s', strtotime('-2 days')))
    ->setUpdatedAt(date('Y-m-d H:i:s', strtotime('-1 day')));

// Add product to quote
$product = $productRepository->get('simple-product');
$quote->addProduct($product, 2);

$quote->collectTotals()->save();

// Create guest cart
$guestQuote = $quoteFactory->create();
$guestQuote->setStoreId(1)
    ->setIsActive(1)
    ->setCustomerEmail('guest@example.com')
    ->setCustomerIsGuest(true)
    ->setCreatedAt(date('Y-m-d H:i:s', strtotime('-3 days')))
    ->setUpdatedAt(date('Y-m-d H:i:s', strtotime('-2 days')));

$guestQuote->addProduct($product, 1);
$guestQuote->collectTotals()->save();
```

### Running Integration Tests

```bash
# Run all integration tests
cd dev/tests/integration
php ../../../vendor/bin/phpunit ../../../app/code/Vendor/AbandonedCart/Test/Integration

# Run with specific configuration
php ../../../vendor/bin/phpunit \
    --testsuite "Vendor AbandonedCart Integration Tests" \
    ../../../app/code/Vendor/AbandonedCart/Test/Integration
```

---

## API Testing

### Test Structure

**Location**: `Test/Api/`

### Example: REST API Test

**Location**: `Test/Api/AbandonedCartRepositoryTest.php`

```php
<?php
namespace Vendor\AbandonedCart\Test\Api;

use Magento\TestFramework\TestCase\WebapiAbstract;

/**
 * @magentoAppArea webapi_rest
 */
class AbandonedCartRepositoryTest extends WebapiAbstract
{
    const RESOURCE_PATH = '/V1/abandoned-carts';

    /**
     * @magentoApiDataFixture Vendor_AbandonedCart::Test/Integration/_files/abandoned_carts.php
     * @magentoConfigFixture current_store abandoned_cart/api/enabled 1
     */
    public function testGetList(): void
    {
        $serviceInfo = [
            'rest' => [
                'resourcePath' => self::RESOURCE_PATH . '?' . http_build_query([
                    'searchCriteria' => [
                        'pageSize' => 10,
                        'currentPage' => 1
                    ]
                ]),
                'httpMethod' => \Magento\Framework\Webapi\Rest\Request::HTTP_METHOD_GET,
            ],
        ];

        $response = $this->_webApiCall($serviceInfo);

        $this->assertArrayHasKey('items', $response);
        $this->assertArrayHasKey('total_count', $response);
        $this->assertArrayHasKey('search_criteria', $response);
        $this->assertIsArray($response['items']);
        $this->assertGreaterThan(0, $response['total_count']);
    }

    /**
     * @magentoApiDataFixture Vendor_AbandonedCart::Test/Integration/_files/abandoned_carts.php
     * @magentoConfigFixture current_store abandoned_cart/api/enabled 1
     */
    public function testGetByQuoteId(): void
    {
        $quoteId = 1; // From fixture

        $serviceInfo = [
            'rest' => [
                'resourcePath' => self::RESOURCE_PATH . '/' . $quoteId,
                'httpMethod' => \Magento\Framework\Webapi\Rest\Request::HTTP_METHOD_GET,
            ],
        ];

        $response = $this->_webApiCall($serviceInfo);

        $this->assertEquals($quoteId, $response['quote_id']);
        $this->assertArrayHasKey('customer_email', $response);
        $this->assertArrayHasKey('items', $response);
        $this->assertArrayHasKey('grand_total', $response);
    }

    /**
     * Test authentication requirement
     */
    public function testGetListRequiresAuthentication(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionCode(401);

        $serviceInfo = [
            'rest' => [
                'resourcePath' => self::RESOURCE_PATH,
                'httpMethod' => \Magento\Framework\Webapi\Rest\Request::HTTP_METHOD_GET,
            ],
        ];

        // Call without authentication
        $this->_webApiCall($serviceInfo, [], null, null);
    }

    /**
     * Test ACL authorization
     * @magentoConfigFixture current_store abandoned_cart/api/enabled 1
     */
    public function testGetListRequiresAuthorization(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionCode(403);

        // Create service user without permission
        // ... implementation depends on test framework setup
    }

    /**
     * Test pagination
     * @magentoApiDataFixture Vendor_AbandonedCart::Test/Integration/_files/multiple_abandoned_carts.php
     * @magentoConfigFixture current_store abandoned_cart/api/enabled 1
     */
    public function testPagination(): void
    {
        $pageSize = 5;

        // Get first page
        $serviceInfo = [
            'rest' => [
                'resourcePath' => self::RESOURCE_PATH . '?' . http_build_query([
                    'searchCriteria' => [
                        'pageSize' => $pageSize,
                        'currentPage' => 1
                    ]
                ]),
                'httpMethod' => \Magento\Framework\Webapi\Rest\Request::HTTP_METHOD_GET,
            ],
        ];

        $page1 = $this->_webApiCall($serviceInfo);
        $this->assertCount($pageSize, $page1['items']);

        // Get second page
        $serviceInfo['rest']['resourcePath'] = self::RESOURCE_PATH . '?' . http_build_query([
            'searchCriteria' => [
                'pageSize' => $pageSize,
                'currentPage' => 2
            ]
        ]);

        $page2 = $this->_webApiCall($serviceInfo);

        // Verify pages contain different items
        $page1Ids = array_column($page1['items'], 'quote_id');
        $page2Ids = array_column($page2['items'], 'quote_id');
        $this->assertEmpty(array_intersect($page1Ids, $page2Ids));
    }
}
```

### Running API Tests

```bash
# Run API tests
cd dev/tests/api-functional
php ../../../vendor/bin/phpunit ../../../app/code/Vendor/AbandonedCart/Test/Api
```

---

## Performance Testing

### Load Testing Strategy

**Tools**: Apache JMeter, Artillery.io, or k6

### Test Scenarios

1. **Baseline**: 10 concurrent users, 100 requests
2. **Standard Load**: 50 concurrent users, 1000 requests
3. **Stress Test**: 200 concurrent users, 5000 requests
4. **Spike Test**: Sudden burst to 500 concurrent users

### Performance Metrics

| Metric | Target | Threshold |
|--------|--------|-----------|
| Average Response Time | < 500ms | < 1000ms |
| 95th Percentile | < 1000ms | < 2000ms |
| Error Rate | < 0.1% | < 1% |
| Throughput | > 100 req/sec | > 50 req/sec |

### Example JMeter Test Plan

```xml
<!-- saved as abandoned_cart_load_test.jmx -->
<jmeterTestPlan>
  <ThreadGroup>
    <stringProp name="ThreadGroup.num_threads">50</stringProp>
    <stringProp name="ThreadGroup.ramp_time">10</stringProp>
    <stringProp name="ThreadGroup.duration">300</stringProp>
    <!-- HTTP Request to /V1/abandoned-carts -->
    <!-- Add authentication headers -->
    <!-- Add assertions for response time and status -->
  </ThreadGroup>
</jmeterTestPlan>
```

### Database Performance Testing

```sql
-- Test query performance with EXPLAIN
EXPLAIN SELECT * FROM quote
WHERE is_active = 1
  AND items_count > 0
  AND customer_id IS NOT NULL
  AND created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)
ORDER BY created_at DESC
LIMIT 50;

-- Should use index: QUOTE_ABANDONED_CART_FILTER
-- Key_len should show all indexed columns used
-- Rows examined should be minimal
```

---

## Static Analysis

### PHPStan

**Configuration**: `phpstan.neon`

```neon
parameters:
    level: 8
    paths:
        - app/code/Vendor/AbandonedCart
    excludePaths:
        - app/code/Vendor/AbandonedCart/Test
```

```bash
# Run PHPStan
vendor/bin/phpstan analyze
```

### PHP Code Sniffer

```bash
# Check coding standards
vendor/bin/phpcs --standard=Magento2 app/code/Vendor/AbandonedCart

# Auto-fix issues
vendor/bin/phpcbf --standard=Magento2 app/code/Vendor/AbandonedCart
```

### PHP Mess Detector

```bash
# Detect code smells
vendor/bin/phpmd app/code/Vendor/AbandonedCart text cleancode,codesize,controversial,design,naming,unusedcode
```

---

## Test Automation

### CI/CD Pipeline

**Example GitLab CI**:

```yaml
# .gitlab-ci.yml
stages:
  - test
  - quality
  - integration

unit_tests:
  stage: test
  script:
    - vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist app/code/Vendor/AbandonedCart/Test/Unit
  coverage: '/^\s*Lines:\s*\d+.\d+\%/'

static_analysis:
  stage: quality
  script:
    - vendor/bin/phpstan analyze
    - vendor/bin/phpcs --standard=Magento2 app/code/Vendor/AbandonedCart

integration_tests:
  stage: integration
  script:
    - cd dev/tests/integration
    - php ../../../vendor/bin/phpunit ../../../app/code/Vendor/AbandonedCart/Test/Integration

api_tests:
  stage: integration
  script:
    - cd dev/tests/api-functional
    - php ../../../vendor/bin/phpunit ../../../app/code/Vendor/AbandonedCart/Test/Api
```

---

## Manual Testing Checklist

### Functional Testing

- [ ] API returns abandoned carts when enabled
- [ ] API returns empty array when disabled
- [ ] Pagination works correctly
- [ ] Filters are applied correctly
- [ ] Guest carts included/excluded based on config
- [ ] Customer activity data is accurate
- [ ] Opt-in status is accurate
- [ ] Custom product options are returned
- [ ] Multi-store configuration works
- [ ] Cache invalidation works on quote update

### Security Testing

- [ ] Requires authentication
- [ ] Enforces ACL permissions
- [ ] No SQL injection vulnerabilities
- [ ] No XSS vulnerabilities
- [ ] Rate limiting works (if enabled)
- [ ] No sensitive data in error messages
- [ ] Proper input validation

### Performance Testing

- [ ] Response time under load
- [ ] Database query efficiency
- [ ] Cache effectiveness
- [ ] Memory usage acceptable
- [ ] No N+1 query issues

---

## Test Data Generation

### Script to Generate Test Carts

```php
<?php
// dev/tests/integration/_files/generate_abandoned_carts.php

use Magento\TestFramework\Helper\Bootstrap;

$objectManager = Bootstrap::getObjectManager();
$quoteFactory = $objectManager->get(\Magento\Quote\Model\QuoteFactory::class);
$productRepository = $objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);

$product = $productRepository->get('simple-product');

for ($i = 1; $i <= 100; $i++) {
    $quote = $quoteFactory->create();
    $quote->setStoreId(1)
        ->setIsActive(1)
        ->setCustomerId($i)
        ->setCustomerEmail("customer{$i}@example.com")
        ->setCustomerIsGuest(false)
        ->setCreatedAt(date('Y-m-d H:i:s', strtotime("-{$i} days")));

    $quote->addProduct($product, rand(1, 5));
    $quote->collectTotals()->save();

    echo "Created cart {$i}\n";
}
```

---

## Code Coverage Reports

```bash
# Generate HTML coverage report
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist \
    --coverage-html var/coverage/html \
    --coverage-clover var/coverage/clover.xml \
    app/code/Vendor/AbandonedCart/Test/Unit

# View report
open var/coverage/html/index.html
```

### Coverage Goals

- **Overall**: 80% minimum
- **Critical Classes**: 90% minimum (Repository, Service, Config)
- **DTOs**: 100% (simple getters/setters)
