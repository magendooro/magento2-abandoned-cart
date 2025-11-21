# Data Model Specification

## Overview

This document defines all Data Transfer Objects (DTOs), interfaces, and data structures used in the Abandoned Cart module.

---

## Core Interfaces

### AbandonedCartInterface

**Location**: `Api/Data/AbandonedCartInterface.php`

```php
<?php
namespace Vendor\AbandonedCart\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

/**
 * Abandoned cart data interface
 * @api
 */
interface AbandonedCartInterface extends ExtensibleDataInterface
{
    /**#@+
     * Constants for keys of data array
     */
    public const QUOTE_ID = 'quote_id';
    public const CUSTOMER_ID = 'customer_id';
    public const CUSTOMER_EMAIL = 'customer_email';
    public const CUSTOMER_FIRSTNAME = 'customer_firstname';
    public const CUSTOMER_LASTNAME = 'customer_lastname';
    public const STORE_ID = 'store_id';
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = 'updated_at';
    public const ITEMS_COUNT = 'items_count';
    public const ITEMS_QTY = 'items_qty';
    public const BASE_GRAND_TOTAL = 'base_grand_total';
    public const GRAND_TOTAL = 'grand_total';
    public const BASE_CURRENCY_CODE = 'base_currency_code';
    public const QUOTE_CURRENCY_CODE = 'quote_currency_code';
    public const CUSTOMER_IS_GUEST = 'customer_is_guest';
    public const CUSTOMER_GROUP_ID = 'customer_group_id';
    public const ITEMS = 'items';
    public const CUSTOMER_ACTIVITY = 'customer_activity';
    public const OPT_IN_STATUS = 'opt_in_status';
    /**#@-*/

    /**
     * Get quote ID
     *
     * @return int
     */
    public function getQuoteId(): int;

    /**
     * Set quote ID
     *
     * @param int $quoteId
     * @return $this
     */
    public function setQuoteId(int $quoteId): self;

    /**
     * Get customer ID
     *
     * @return int|null
     */
    public function getCustomerId(): ?int;

    /**
     * Set customer ID
     *
     * @param int|null $customerId
     * @return $this
     */
    public function setCustomerId(?int $customerId): self;

    /**
     * Get customer email
     *
     * @return string
     */
    public function getCustomerEmail(): string;

    /**
     * Set customer email
     *
     * @param string $email
     * @return $this
     */
    public function setCustomerEmail(string $email): self;

    /**
     * Get customer first name
     *
     * @return string|null
     */
    public function getCustomerFirstname(): ?string;

    /**
     * Set customer first name
     *
     * @param string|null $firstname
     * @return $this
     */
    public function setCustomerFirstname(?string $firstname): self;

    /**
     * Get customer last name
     *
     * @return string|null
     */
    public function getCustomerLastname(): ?string;

    /**
     * Set customer last name
     *
     * @param string|null $lastname
     * @return $this
     */
    public function setCustomerLastname(?string $lastname): self;

    /**
     * Get store ID
     *
     * @return int
     */
    public function getStoreId(): int;

    /**
     * Set store ID
     *
     * @param int $storeId
     * @return $this
     */
    public function setStoreId(int $storeId): self;

    /**
     * Get creation timestamp
     *
     * @return string ISO 8601 format
     */
    public function getCreatedAt(): string;

    /**
     * Set creation timestamp
     *
     * @param string $createdAt ISO 8601 format
     * @return $this
     */
    public function setCreatedAt(string $createdAt): self;

    /**
     * Get update timestamp
     *
     * @return string ISO 8601 format
     */
    public function getUpdatedAt(): string;

    /**
     * Set update timestamp
     *
     * @param string $updatedAt ISO 8601 format
     * @return $this
     */
    public function setUpdatedAt(string $updatedAt): self;

    /**
     * Get items count
     *
     * @return int
     */
    public function getItemsCount(): int;

    /**
     * Set items count
     *
     * @param int $count
     * @return $this
     */
    public function setItemsCount(int $count): self;

    /**
     * Get items quantity
     *
     * @return float
     */
    public function getItemsQty(): float;

    /**
     * Set items quantity
     *
     * @param float $qty
     * @return $this
     */
    public function setItemsQty(float $qty): self;

    /**
     * Get base grand total
     *
     * @return float
     */
    public function getBaseGrandTotal(): float;

    /**
     * Set base grand total
     *
     * @param float $total
     * @return $this
     */
    public function setBaseGrandTotal(float $total): self;

    /**
     * Get grand total
     *
     * @return float
     */
    public function getGrandTotal(): float;

    /**
     * Set grand total
     *
     * @param float $total
     * @return $this
     */
    public function setGrandTotal(float $total): self;

    /**
     * Get base currency code
     *
     * @return string
     */
    public function getBaseCurrencyCode(): string;

    /**
     * Set base currency code
     *
     * @param string $code
     * @return $this
     */
    public function setBaseCurrencyCode(string $code): self;

    /**
     * Get quote currency code
     *
     * @return string
     */
    public function getQuoteCurrencyCode(): string;

    /**
     * Set quote currency code
     *
     * @param string $code
     * @return $this
     */
    public function setQuoteCurrencyCode(string $code): self;

    /**
     * Check if customer is guest
     *
     * @return bool
     */
    public function getCustomerIsGuest(): bool;

    /**
     * Set customer is guest
     *
     * @param bool $isGuest
     * @return $this
     */
    public function setCustomerIsGuest(bool $isGuest): self;

    /**
     * Get customer group ID
     *
     * @return int|null
     */
    public function getCustomerGroupId(): ?int;

    /**
     * Set customer group ID
     *
     * @param int|null $groupId
     * @return $this
     */
    public function setCustomerGroupId(?int $groupId): self;

    /**
     * Get cart items
     *
     * @return \Vendor\AbandonedCart\Api\Data\CartItemInterface[]
     */
    public function getItems(): array;

    /**
     * Set cart items
     *
     * @param \Vendor\AbandonedCart\Api\Data\CartItemInterface[] $items
     * @return $this
     */
    public function setItems(array $items): self;

    /**
     * Get customer activity data
     *
     * @return \Vendor\AbandonedCart\Api\Data\CustomerActivityInterface|null
     */
    public function getCustomerActivity(): ?CustomerActivityInterface;

    /**
     * Set customer activity data
     *
     * @param \Vendor\AbandonedCart\Api\Data\CustomerActivityInterface|null $activity
     * @return $this
     */
    public function setCustomerActivity(?CustomerActivityInterface $activity): self;

    /**
     * Get opt-in status
     *
     * @return \Vendor\AbandonedCart\Api\Data\OptInStatusInterface|null
     */
    public function getOptInStatus(): ?OptInStatusInterface;

    /**
     * Set opt-in status
     *
     * @param \Vendor\AbandonedCart\Api\Data\OptInStatusInterface|null $status
     * @return $this
     */
    public function setOptInStatus(?OptInStatusInterface $status): self;

    /**
     * Retrieve existing extension attributes object or create a new one
     *
     * @return \Vendor\AbandonedCart\Api\Data\AbandonedCartExtensionInterface|null
     */
    public function getExtensionAttributes(): ?AbandonedCartExtensionInterface;

    /**
     * Set an extension attributes object
     *
     * @param \Vendor\AbandonedCart\Api\Data\AbandonedCartExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(
        AbandonedCartExtensionInterface $extensionAttributes
    ): self;
}
```

---

### CartItemInterface

**Location**: `Api/Data/CartItemInterface.php`

```php
<?php
namespace Vendor\AbandonedCart\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

/**
 * Cart item data interface
 * @api
 */
interface CartItemInterface extends ExtensibleDataInterface
{
    public const ITEM_ID = 'item_id';
    public const SKU = 'sku';
    public const NAME = 'name';
    public const QTY = 'qty';
    public const PRICE = 'price';
    public const BASE_PRICE = 'base_price';
    public const ROW_TOTAL = 'row_total';
    public const BASE_ROW_TOTAL = 'base_row_total';
    public const PRODUCT_TYPE = 'product_type';
    public const PRODUCT_OPTIONS = 'product_options';

    /**
     * Get item ID
     *
     * @return int
     */
    public function getItemId(): int;

    /**
     * Set item ID
     *
     * @param int $itemId
     * @return $this
     */
    public function setItemId(int $itemId): self;

    /**
     * Get SKU
     *
     * @return string
     */
    public function getSku(): string;

    /**
     * Set SKU
     *
     * @param string $sku
     * @return $this
     */
    public function setSku(string $sku): self;

    /**
     * Get product name
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Set product name
     *
     * @param string $name
     * @return $this
     */
    public function setName(string $name): self;

    /**
     * Get quantity
     *
     * @return float
     */
    public function getQty(): float;

    /**
     * Set quantity
     *
     * @param float $qty
     * @return $this
     */
    public function setQty(float $qty): self;

    /**
     * Get price
     *
     * @return float
     */
    public function getPrice(): float;

    /**
     * Set price
     *
     * @param float $price
     * @return $this
     */
    public function setPrice(float $price): self;

    /**
     * Get base price
     *
     * @return float
     */
    public function getBasePrice(): float;

    /**
     * Set base price
     *
     * @param float $price
     * @return $this
     */
    public function setBasePrice(float $price): self;

    /**
     * Get row total
     *
     * @return float
     */
    public function getRowTotal(): float;

    /**
     * Set row total
     *
     * @param float $total
     * @return $this
     */
    public function setRowTotal(float $total): self;

    /**
     * Get base row total
     *
     * @return float
     */
    public function getBaseRowTotal(): float;

    /**
     * Set base row total
     *
     * @param float $total
     * @return $this
     */
    public function setBaseRowTotal(float $total): self;

    /**
     * Get product type
     *
     * @return string
     */
    public function getProductType(): string;

    /**
     * Set product type
     *
     * @param string $type
     * @return $this
     */
    public function setProductType(string $type): self;

    /**
     * Get product options
     *
     * @return \Vendor\AbandonedCart\Api\Data\ProductOptionInterface[]
     */
    public function getProductOptions(): array;

    /**
     * Set product options
     *
     * @param \Vendor\AbandonedCart\Api\Data\ProductOptionInterface[] $options
     * @return $this
     */
    public function setProductOptions(array $options): self;

    /**
     * Retrieve existing extension attributes object or create a new one
     *
     * @return \Vendor\AbandonedCart\Api\Data\CartItemExtensionInterface|null
     */
    public function getExtensionAttributes(): ?CartItemExtensionInterface;

    /**
     * Set an extension attributes object
     *
     * @param \Vendor\AbandonedCart\Api\Data\CartItemExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(
        CartItemExtensionInterface $extensionAttributes
    ): self;
}
```

---

### ProductOptionInterface

**Location**: `Api/Data/ProductOptionInterface.php`

```php
<?php
namespace Vendor\AbandonedCart\Api\Data;

/**
 * Product option data interface
 * @api
 */
interface ProductOptionInterface
{
    public const OPTION_CODE = 'option_code';
    public const OPTION_VALUE = 'option_value';
    public const OPTION_LABEL = 'option_label';

    /**
     * Get option code
     *
     * @return string
     */
    public function getOptionCode(): string;

    /**
     * Set option code
     *
     * @param string $code
     * @return $this
     */
    public function setOptionCode(string $code): self;

    /**
     * Get option value
     *
     * @return string
     */
    public function getOptionValue(): string;

    /**
     * Set option value
     *
     * @param string $value
     * @return $this
     */
    public function setOptionValue(string $value): self;

    /**
     * Get option label
     *
     * @return string|null
     */
    public function getOptionLabel(): ?string;

    /**
     * Set option label
     *
     * @param string|null $label
     * @return $this
     */
    public function setOptionLabel(?string $label): self;
}
```

---

### CustomerActivityInterface

**Location**: `Api/Data/CustomerActivityInterface.php`

```php
<?php
namespace Vendor\AbandonedCart\Api\Data;

/**
 * Customer activity data interface
 * @api
 */
interface CustomerActivityInterface
{
    public const LAST_LOGIN_AT = 'last_login_at';
    public const LAST_ORDER_AT = 'last_order_at';
    public const TOTAL_ORDERS = 'total_orders';

    /**
     * Get last login timestamp
     *
     * @return string|null ISO 8601 format
     */
    public function getLastLoginAt(): ?string;

    /**
     * Set last login timestamp
     *
     * @param string|null $timestamp ISO 8601 format
     * @return $this
     */
    public function setLastLoginAt(?string $timestamp): self;

    /**
     * Get last order timestamp
     *
     * @return string|null ISO 8601 format
     */
    public function getLastOrderAt(): ?string;

    /**
     * Set last order timestamp
     *
     * @param string|null $timestamp ISO 8601 format
     * @return $this
     */
    public function setLastOrderAt(?string $timestamp): self;

    /**
     * Get total orders count
     *
     * @return int
     */
    public function getTotalOrders(): int;

    /**
     * Set total orders count
     *
     * @param int $count
     * @return $this
     */
    public function setTotalOrders(int $count): self;
}
```

---

### OptInStatusInterface

**Location**: `Api/Data/OptInStatusInterface.php`

```php
<?php
namespace Vendor\AbandonedCart\Api\Data;

/**
 * Opt-in status data interface
 * @api
 */
interface OptInStatusInterface
{
    public const NEWSLETTER_SUBSCRIBED = 'newsletter_subscribed';
    public const SUBSCRIPTION_STATUS = 'subscription_status';
    public const SUBSCRIPTION_STATUS_LABEL = 'subscription_status_label';

    /**
     * Check if subscribed to newsletter
     *
     * @return bool
     */
    public function getNewsletterSubscribed(): bool;

    /**
     * Set newsletter subscription status
     *
     * @param bool $subscribed
     * @return $this
     */
    public function setNewsletterSubscribed(bool $subscribed): self;

    /**
     * Get subscription status code
     *
     * @return int
     */
    public function getSubscriptionStatus(): int;

    /**
     * Set subscription status code
     *
     * @param int $status
     * @return $this
     */
    public function setSubscriptionStatus(int $status): self;

    /**
     * Get subscription status label
     *
     * @return string
     */
    public function getSubscriptionStatusLabel(): string;

    /**
     * Set subscription status label
     *
     * @param string $label
     * @return $this
     */
    public function setSubscriptionStatusLabel(string $label): self;
}
```

---

### AbandonedCartSearchResultsInterface

**Location**: `Api/Data/AbandonedCartSearchResultsInterface.php`

```php
<?php
namespace Vendor\AbandonedCart\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * Abandoned cart search results interface
 * @api
 */
interface AbandonedCartSearchResultsInterface extends SearchResultsInterface
{
    /**
     * Get abandoned carts list
     *
     * @return \Vendor\AbandonedCart\Api\Data\AbandonedCartInterface[]
     */
    public function getItems();

    /**
     * Set abandoned carts list
     *
     * @param \Vendor\AbandonedCart\Api\Data\AbandonedCartInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
```

---

## Model Implementations

### AbandonedCart Model

**Location**: `Model/Data/AbandonedCart.php`

```php
<?php
namespace Vendor\AbandonedCart\Model\Data;

use Magento\Framework\Api\AbstractExtensibleObject;
use Vendor\AbandonedCart\Api\Data\AbandonedCartInterface;

/**
 * Abandoned cart data model
 */
class AbandonedCart extends AbstractExtensibleObject implements AbandonedCartInterface
{
    /**
     * @inheritdoc
     */
    public function getQuoteId(): int
    {
        return (int) $this->_get(self::QUOTE_ID);
    }

    /**
     * @inheritdoc
     */
    public function setQuoteId(int $quoteId): AbandonedCartInterface
    {
        return $this->setData(self::QUOTE_ID, $quoteId);
    }

    // ... implement all interface methods following same pattern

    /**
     * @inheritdoc
     */
    public function getExtensionAttributes(): ?AbandonedCartExtensionInterface
    {
        return $this->_getExtensionAttributes();
    }

    /**
     * @inheritdoc
     */
    public function setExtensionAttributes(
        AbandonedCartExtensionInterface $extensionAttributes
    ): AbandonedCartInterface {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
```

---

## Database Schema

### Indexes Required

**File**: `etc/db_schema.xml`

```xml
<?xml version="1.0"?>
<schema xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:Setup/Declaration/Schema/etc/schema.xsd">

    <!-- Add indexes to existing quote table -->
    <table name="quote">
        <index referenceId="QUOTE_ABANDONED_CART_FILTER" indexType="btree">
            <column name="is_active"/>
            <column name="items_count"/>
            <column name="customer_id"/>
            <column name="created_at"/>
            <column name="store_id"/>
        </index>

        <index referenceId="QUOTE_ABANDONED_CART_CUSTOMER_EMAIL" indexType="btree">
            <column name="customer_email"/>
            <column name="is_active"/>
        </index>
    </table>

    <!-- Optional: Create cache table for metadata -->
    <table name="abandoned_cart_metadata_cache" resource="default" engine="innodb"
           comment="Abandoned Cart Metadata Cache">
        <column xsi:type="int" name="cache_id" unsigned="true" nullable="false"
                identity="true" comment="Cache ID"/>
        <column xsi:type="smallint" name="store_id" unsigned="true" nullable="false"
                comment="Store ID"/>
        <column xsi:type="text" name="metadata_json" nullable="false"
                comment="Serialized Metadata"/>
        <column xsi:type="timestamp" name="created_at" nullable="false" default="CURRENT_TIMESTAMP"
                comment="Creation Time"/>
        <constraint xsi:type="primary" referenceId="PRIMARY">
            <column name="cache_id"/>
        </constraint>
        <constraint xsi:type="unique" referenceId="ABANDONED_CART_METADATA_CACHE_STORE_ID">
            <column name="store_id"/>
        </constraint>
        <index referenceId="ABANDONED_CART_METADATA_CACHE_CREATED_AT" indexType="btree">
            <column name="created_at"/>
        </index>
    </table>
</schema>
```

---

## Extension Attributes Configuration

**File**: `etc/extension_attributes.xml`

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:Api/etc/extension_attributes.xsd">

    <extension_attributes for="Vendor\AbandonedCart\Api\Data\AbandonedCartInterface">
        <!-- Example: Custom attributes that third-party modules can add -->
        <!-- <attribute code="custom_field" type="string"/> -->
    </extension_attributes>

    <extension_attributes for="Vendor\AbandonedCart\Api\Data\CartItemInterface">
        <!-- Example: Product image URL -->
        <!-- <attribute code="product_image_url" type="string"/> -->
    </extension_attributes>
</config>
```

---

## Data Mapping Strategy

### Quote to AbandonedCart Conversion

**Location**: `Model/Converter/QuoteToAbandonedCart.php`

```php
<?php
namespace Vendor\AbandonedCart\Model\Converter;

use Magento\Quote\Api\Data\CartInterface;
use Vendor\AbandonedCart\Api\Data\AbandonedCartInterface;
use Vendor\AbandonedCart\Api\Data\AbandonedCartInterfaceFactory;

/**
 * Converts Quote entity to AbandonedCart DTO
 */
class QuoteToAbandonedCart
{
    public function __construct(
        private AbandonedCartInterfaceFactory $abandonedCartFactory,
        private QuoteItemConverter $itemConverter
    ) {}

    /**
     * Convert quote to abandoned cart DTO
     *
     * @param CartInterface $quote
     * @return AbandonedCartInterface
     */
    public function convert(CartInterface $quote): AbandonedCartInterface
    {
        $abandonedCart = $this->abandonedCartFactory->create();

        $abandonedCart->setQuoteId((int) $quote->getId());
        $abandonedCart->setCustomerId($quote->getCustomerId() ? (int) $quote->getCustomerId() : null);
        $abandonedCart->setCustomerEmail($quote->getCustomerEmail() ?? '');
        $abandonedCart->setCustomerFirstname($quote->getCustomerFirstname());
        $abandonedCart->setCustomerLastname($quote->getCustomerLastname());
        $abandonedCart->setStoreId((int) $quote->getStoreId());
        $abandonedCart->setCreatedAt($this->formatDate($quote->getCreatedAt()));
        $abandonedCart->setUpdatedAt($this->formatDate($quote->getUpdatedAt()));
        $abandonedCart->setItemsCount((int) $quote->getItemsCount());
        $abandonedCart->setItemsQty((float) $quote->getItemsQty());
        $abandonedCart->setBaseGrandTotal((float) $quote->getBaseGrandTotal());
        $abandonedCart->setGrandTotal((float) $quote->getGrandTotal());
        $abandonedCart->setBaseCurrencyCode($quote->getBaseCurrencyCode() ?? '');
        $abandonedCart->setQuoteCurrencyCode($quote->getQuoteCurrencyCode() ?? '');
        $abandonedCart->setCustomerIsGuest((bool) $quote->getCustomerIsGuest());
        $abandonedCart->setCustomerGroupId($quote->getCustomerGroupId() ? (int) $quote->getCustomerGroupId() : null);

        // Convert quote items
        $items = [];
        foreach ($quote->getAllVisibleItems() as $quoteItem) {
            $items[] = $this->itemConverter->convert($quoteItem);
        }
        $abandonedCart->setItems($items);

        return $abandonedCart;
    }

    /**
     * Format date to ISO 8601
     *
     * @param string|null $date
     * @return string
     */
    private function formatDate(?string $date): string
    {
        if (!$date) {
            return '';
        }
        return (new \DateTime($date))->format(\DateTime::ATOM);
    }
}
```

---

## Serialization

All DTOs must be JSON serializable for API responses:

```json
{
  "quote_id": 12345,
  "customer_id": 678,
  "customer_email": "customer@example.com",
  "items": [...]
}
```

The `AbstractExtensibleObject` base class handles serialization automatically.
