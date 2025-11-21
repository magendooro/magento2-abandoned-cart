# Extension Points & Customization Guide

## Overview

This document describes how to extend and customize the Abandoned Cart module without modifying core files.

---

## Extension Attributes

### Adding Custom Data to Abandoned Cart

**Use Case**: Add custom fields to the API response (e.g., customer lifetime value, recommended products)

#### Step 1: Define Extension Attribute

**File**: `YourModule/etc/extension_attributes.xml`

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:Api/etc/extension_attributes.xsd">

    <extension_attributes for="Vendor\AbandonedCart\Api\Data\AbandonedCartInterface">
        <attribute code="customer_lifetime_value" type="float"/>
        <attribute code="recommended_products" type="string[]"/>
        <attribute code="cart_recovery_url" type="string"/>
    </extension_attributes>

    <extension_attributes for="Vendor\AbandonedCart\Api\Data\CartItemInterface">
        <attribute code="product_image_url" type="string"/>
        <attribute code="in_stock" type="bool"/>
    </extension_attributes>
</config>
```

#### Step 2: Create Plugin to Populate Extension Attributes

**File**: `YourModule/Plugin/EnrichAbandonedCartData.php`

```php
<?php
namespace YourModule\Plugin;

use Vendor\AbandonedCart\Api\Data\AbandonedCartInterface;
use Vendor\AbandonedCart\Api\Data\AbandonedCartExtensionFactory;
use Magento\Customer\Api\CustomerRepositoryInterface;

class EnrichAbandonedCartData
{
    public function __construct(
        private AbandonedCartExtensionFactory $extensionFactory,
        private CustomerRepositoryInterface $customerRepository,
        private \YourModule\Service\CustomerLifetimeValueCalculator $clvCalculator,
        private \YourModule\Service\RecommendationEngine $recommendationEngine,
        private \YourModule\Service\CartRecoveryUrlGenerator $urlGenerator
    ) {}

    /**
     * Add extension attributes after cart is loaded
     *
     * @param mixed $subject
     * @param AbandonedCartInterface $result
     * @return AbandonedCartInterface
     */
    public function afterGetByQuoteId(
        $subject,
        AbandonedCartInterface $result
    ): AbandonedCartInterface {
        return $this->enrichCart($result);
    }

    /**
     * Add extension attributes after list is loaded
     *
     * @param mixed $subject
     * @param \Vendor\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterface $result
     * @return \Vendor\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterface
     */
    public function afterGetList($subject, $result)
    {
        foreach ($result->getItems() as $cart) {
            $this->enrichCart($cart);
        }
        return $result;
    }

    /**
     * Enrich cart with custom data
     */
    private function enrichCart(AbandonedCartInterface $cart): AbandonedCartInterface
    {
        $extensionAttributes = $cart->getExtensionAttributes()
            ?? $this->extensionFactory->create();

        // Add customer lifetime value
        if ($cart->getCustomerId()) {
            $clv = $this->clvCalculator->calculate($cart->getCustomerId());
            $extensionAttributes->setCustomerLifetimeValue($clv);
        }

        // Add recommended products
        $recommendations = $this->recommendationEngine->getRecommendations(
            $cart->getQuoteId()
        );
        $extensionAttributes->setRecommendedProducts($recommendations);

        // Add cart recovery URL
        $recoveryUrl = $this->urlGenerator->generate($cart->getQuoteId());
        $extensionAttributes->setCartRecoveryUrl($recoveryUrl);

        $cart->setExtensionAttributes($extensionAttributes);

        return $cart;
    }
}
```

#### Step 3: Register Plugin

**File**: `YourModule/etc/di.xml`

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:ObjectManager/etc/config.xsd">

    <type name="Vendor\AbandonedCart\Api\AbandonedCartRepositoryInterface">
        <plugin name="your_module_enrich_abandoned_cart"
                type="YourModule\Plugin\EnrichAbandonedCartData"
                sortOrder="10"/>
    </type>
</config>
```

---

## Events

### Available Events

The module dispatches events at key points in the data retrieval lifecycle:

#### Event: `abandoned_cart_search_criteria_build_before`

**When**: Before search criteria is applied to quote query
**Use Case**: Modify search criteria, add custom filters

**Observer Example:**

```php
<?php
namespace YourModule\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class ModifySearchCriteriaObserver implements ObserverInterface
{
    public function execute(Observer $observer)
    {
        /** @var \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria */
        $searchCriteria = $observer->getData('search_criteria');

        /** @var int $storeId */
        $storeId = $observer->getData('store_id');

        // Add custom filter logic
        // Note: SearchCriteria is immutable, use builder if needed
    }
}
```

#### Event: `abandoned_cart_collection_load_after`

**When**: After quote collection is loaded
**Use Case**: Filter results, add custom data

**Observer Example:**

```php
<?php
namespace YourModule\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class FilterCollectionObserver implements ObserverInterface
{
    public function execute(Observer $observer)
    {
        /** @var \Magento\Quote\Model\ResourceModel\Quote\Collection $collection */
        $collection = $observer->getData('collection');

        // Example: Exclude carts from specific customer group
        $collection->addFieldToFilter('customer_group_id', ['neq' => 2]);
    }
}
```

#### Event: `abandoned_cart_data_enrichment_before`

**When**: Before customer activity and opt-in data is added
**Use Case**: Add custom enrichment logic

**Observer Example:**

```php
<?php
namespace YourModule\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class CustomEnrichmentObserver implements ObserverInterface
{
    public function execute(Observer $observer)
    {
        /** @var array $customerIds */
        $customerIds = $observer->getData('customer_ids');

        /** @var array $abandonedCarts */
        $abandonedCarts = $observer->getData('abandoned_carts');

        // Perform batch data loading
        // Modify $abandonedCarts array (passed by reference)
    }
}
```

#### Event: `abandoned_cart_list_loaded`

**When**: After abandoned cart list is fully loaded and enriched
**Use Case**: Logging, analytics, notifications

**Observer Example:**

```php
<?php
namespace YourModule\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

class LogApiUsageObserver implements ObserverInterface
{
    public function __construct(
        private LoggerInterface $logger
    ) {}

    public function execute(Observer $observer)
    {
        /** @var \Vendor\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterface $results */
        $results = $observer->getData('results');

        /** @var int $storeId */
        $storeId = $observer->getData('store_id');

        $this->logger->info('Abandoned cart API called', [
            'store_id' => $storeId,
            'result_count' => $results->getTotalCount(),
            'page_size' => $results->getSearchCriteria()->getPageSize()
        ]);
    }
}
```

### Registering Event Observers

**File**: `YourModule/etc/events.xml`

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:Event/etc/events.xsd">

    <event name="abandoned_cart_search_criteria_build_before">
        <observer name="your_module_modify_search_criteria"
                  instance="YourModule\Observer\ModifySearchCriteriaObserver"/>
    </event>

    <event name="abandoned_cart_collection_load_after">
        <observer name="your_module_filter_collection"
                  instance="YourModule\Observer\FilterCollectionObserver"/>
    </event>

    <event name="abandoned_cart_data_enrichment_before">
        <observer name="your_module_custom_enrichment"
                  instance="YourModule\Observer\CustomEnrichmentObserver"/>
    </event>

    <event name="abandoned_cart_list_loaded">
        <observer name="your_module_log_api_usage"
                  instance="YourModule\Observer\LogApiUsageObserver"/>
    </event>
</config>
```

---

## Plugins (Interceptors)

### Around Plugin: Custom Data Filtering

**Use Case**: Anonymize email addresses for certain user roles

```php
<?php
namespace YourModule\Plugin;

use Vendor\AbandonedCart\Api\AbandonedCartRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaInterface;

class AnonymizeEmailPlugin
{
    public function __construct(
        private \Magento\Authorization\Model\UserContextInterface $userContext
    ) {}

    /**
     * Anonymize emails for non-admin users
     */
    public function aroundGetList(
        AbandonedCartRepositoryInterface $subject,
        callable $proceed,
        SearchCriteriaInterface $searchCriteria
    ) {
        $result = $proceed($searchCriteria);

        // If user is not admin, anonymize emails
        if ($this->userContext->getUserType() !== \Magento\Authorization\Model\UserContextInterface::USER_TYPE_ADMIN) {
            foreach ($result->getItems() as $cart) {
                $email = $cart->getCustomerEmail();
                $anonymized = $this->anonymizeEmail($email);
                $cart->setCustomerEmail($anonymized);
            }
        }

        return $result;
    }

    private function anonymizeEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email);
        $anonymized = substr($local, 0, 1) . str_repeat('*', strlen($local) - 1);
        return $anonymized . '@' . $domain;
    }
}
```

**Register in di.xml:**

```xml
<type name="Vendor\AbandonedCart\Api\AbandonedCartRepositoryInterface">
    <plugin name="your_module_anonymize_email"
            type="YourModule\Plugin\AnonymizeEmailPlugin"
            sortOrder="100"/>
</type>
```

### Before Plugin: Validate Search Criteria

**Use Case**: Add custom validation rules

```php
<?php
namespace YourModule\Plugin;

use Vendor\AbandonedCart\Api\AbandonedCartRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\InputException;

class ValidateSearchCriteriaPlugin
{
    /**
     * Validate search criteria before processing
     *
     * @throws InputException
     */
    public function beforeGetList(
        AbandonedCartRepositoryInterface $subject,
        SearchCriteriaInterface $searchCriteria
    ): array {
        $pageSize = $searchCriteria->getPageSize();

        // Custom business rule: Limit large page sizes during business hours
        if ($this->isBusinessHours() && $pageSize > 100) {
            throw new InputException(
                __('Page size cannot exceed 100 during business hours (9 AM - 5 PM UTC)')
            );
        }

        return [$searchCriteria];
    }

    private function isBusinessHours(): bool
    {
        $hour = (int) gmdate('G');
        return $hour >= 9 && $hour < 17;
    }
}
```

### After Plugin: Add Tracking

**Use Case**: Track API usage metrics

```php
<?php
namespace YourModule\Plugin;

use Vendor\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterface;
use YourModule\Service\MetricsTracker;

class TrackApiUsagePlugin
{
    public function __construct(
        private MetricsTracker $metricsTracker
    ) {}

    /**
     * Track metrics after successful request
     */
    public function afterGetList(
        $subject,
        AbandonedCartSearchResultsInterface $result
    ): AbandonedCartSearchResultsInterface {
        $this->metricsTracker->increment('abandoned_cart_api.requests');
        $this->metricsTracker->gauge('abandoned_cart_api.result_count', $result->getTotalCount());

        return $result;
    }
}
```

---

## Custom Data Enrichers

### Creating a Custom Enricher

**Interface**: Implement `Vendor\AbandonedCart\Api\Data\EnricherInterface`

```php
<?php
namespace YourModule\Service;

use Vendor\AbandonedCart\Api\Data\AbandonedCartInterface;

class CustomEnricher implements \Vendor\AbandonedCart\Api\Data\EnricherInterface
{
    public function enrich(AbandonedCartInterface $cart): AbandonedCartInterface
    {
        // Add custom data
        $extensionAttributes = $cart->getExtensionAttributes();

        // Your enrichment logic here
        // Example: Add customer segment
        if ($cart->getCustomerId()) {
            $segment = $this->getCustomerSegment($cart->getCustomerId());
            $extensionAttributes->setCustomerSegment($segment);
        }

        $cart->setExtensionAttributes($extensionAttributes);
        return $cart;
    }

    /**
     * Get customer segment
     */
    private function getCustomerSegment(int $customerId): string
    {
        // Your logic here
        return 'VIP';
    }
}
```

### Register Enricher

**File**: `YourModule/etc/di.xml`

```xml
<type name="Vendor\AbandonedCart\Service\CartDataEnricher">
    <arguments>
        <argument name="enrichers" xsi:type="array">
            <item name="custom_enricher" xsi:type="object">
                YourModule\Service\CustomEnricher
            </item>
        </argument>
    </arguments>
</type>
```

---

## Preference Override (Use Sparingly)

### Replacing the Repository Implementation

**Use Case**: Complete custom implementation (NOT recommended, use plugins instead)

```xml
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:ObjectManager/etc/config.xsd">

    <preference for="Vendor\AbandonedCart\Api\AbandonedCartRepositoryInterface"
                type="YourModule\Model\CustomAbandonedCartRepository"/>
</config>
```

**Warning**: Only use preferences when absolutely necessary. Plugins are preferred.

---

## GraphQL Resolver Extension

### Adding Custom Fields to GraphQL

**File**: `YourModule/etc/schema.graphqls`

```graphql
type AbandonedCart {
    customer_segment: String @doc(description: "Customer segment") @resolver(class: "YourModule\\Model\\Resolver\\CustomerSegment")
    predicted_recovery_probability: Float @doc(description: "ML prediction of cart recovery") @resolver(class: "YourModule\\Model\\Resolver\\RecoveryProbability")
}
```

**Resolver Example:**

```php
<?php
namespace YourModule\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

class CustomerSegment implements ResolverInterface
{
    public function __construct(
        private \YourModule\Service\SegmentationService $segmentationService
    ) {}

    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        array $value = null,
        array $args = null
    ) {
        if (!isset($value['customer_id'])) {
            return null;
        }

        return $this->segmentationService->getSegment($value['customer_id']);
    }
}
```

---

## Custom Filters

### Adding Custom Filter to Search Criteria

**Use Case**: Filter by custom quote attribute

```php
<?php
namespace YourModule\Model\SearchCriteria;

use Magento\Framework\Api\SearchCriteriaBuilder;

class CustomFilterBuilder
{
    public function __construct(
        private SearchCriteriaBuilder $searchCriteriaBuilder
    ) {}

    /**
     * Add filter for carts with specific source
     */
    public function addSourceFilter(string $source): self
    {
        $this->searchCriteriaBuilder->addFilter(
            'source',
            $source,
            'eq'
        );

        return $this;
    }

    /**
     * Add filter for high-value carts
     */
    public function addHighValueFilter(float $minValue = 500.00): self
    {
        $this->searchCriteriaBuilder->addFilter(
            'grand_total',
            $minValue,
            'gteq'
        );

        return $this;
    }

    public function build(): \Magento\Framework\Api\SearchCriteriaInterface
    {
        return $this->searchCriteriaBuilder->create();
    }
}
```

---

## Message Queue Integration

### Publishing Cart Abandonment Events

**File**: `YourModule/etc/communication.xml`

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:Communication/etc/communication.xsd">
    <topic name="abandoned_cart.export" request="Vendor\AbandonedCart\Api\Data\AbandonedCartInterface">
        <handler name="exportToDataWarehouse" type="YourModule\Model\Queue\ExportHandler" method="execute"/>
    </topic>
</config>
```

**Publisher:**

```php
<?php
namespace YourModule\Observer;

use Magento\Framework\MessageQueue\PublisherInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class PublishAbandonedCartObserver implements ObserverInterface
{
    public function __construct(
        private PublisherInterface $publisher
    ) {}

    public function execute(Observer $observer)
    {
        $results = $observer->getData('results');

        foreach ($results->getItems() as $cart) {
            // Publish to message queue for async processing
            $this->publisher->publish('abandoned_cart.export', $cart);
        }
    }
}
```

---

## Testing Custom Extensions

### Unit Test for Plugin

```php
<?php
namespace YourModule\Test\Unit\Plugin;

use PHPUnit\Framework\TestCase;
use YourModule\Plugin\AnonymizeEmailPlugin;

class AnonymizeEmailPluginTest extends TestCase
{
    private AnonymizeEmailPlugin $plugin;

    protected function setUp(): void
    {
        $userContext = $this->createMock(\Magento\Authorization\Model\UserContextInterface::class);
        $userContext->method('getUserType')->willReturn(
            \Magento\Authorization\Model\UserContextInterface::USER_TYPE_INTEGRATION
        );

        $this->plugin = new AnonymizeEmailPlugin($userContext);
    }

    public function testEmailIsAnonymized(): void
    {
        $repository = $this->createMock(\Vendor\AbandonedCart\Api\AbandonedCartRepositoryInterface::class);
        $searchCriteria = $this->createMock(\Magento\Framework\Api\SearchCriteriaInterface::class);

        $cart = $this->createMock(\Vendor\AbandonedCart\Api\Data\AbandonedCartInterface::class);
        $cart->method('getCustomerEmail')->willReturn('john.doe@example.com');

        $results = $this->createMock(\Vendor\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterface::class);
        $results->method('getItems')->willReturn([$cart]);

        $proceed = function() use ($results) {
            return $results;
        };

        $result = $this->plugin->aroundGetList($repository, $proceed, $searchCriteria);

        // Verify email was anonymized
        // This would need actual implementation verification
        $this->assertInstanceOf(
            \Vendor\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterface::class,
            $result
        );
    }
}
```

---

## Best Practices

1. **Always use plugins over preferences** unless you need to completely replace functionality
2. **Use extension attributes** for adding data instead of modifying DTOs
3. **Dispatch events** at key points in your custom logic for extensibility
4. **Follow Magento coding standards** in custom code
5. **Write tests** for all customizations
6. **Document** custom extension points for future developers
7. **Version your extensions** following semantic versioning
8. **Check for plugin conflicts** by testing sortOrder
9. **Use dependency injection** instead of direct instantiation
10. **Cache expensive operations** in custom enrichers
