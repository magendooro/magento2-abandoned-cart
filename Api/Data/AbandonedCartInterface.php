<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

/**
 * Abandoned Cart Data Transfer Object Interface
 *
 * Represents a single abandoned shopping cart with complete cart data,
 * customer information, and enriched metadata (customer activity, opt-in status).
 *
 * @api
 */
interface AbandonedCartInterface extends ExtensibleDataInterface
{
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
     * Returns null for guest carts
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
     * @param string $customerEmail
     * @return $this
     */
    public function setCustomerEmail(string $customerEmail): self;

    /**
     * Get customer first name
     *
     * @return string|null
     */
    public function getCustomerFirstname(): ?string;

    /**
     * Set customer first name
     *
     * @param string|null $customerFirstname
     * @return $this
     */
    public function setCustomerFirstname(?string $customerFirstname): self;

    /**
     * Get customer last name
     *
     * @return string|null
     */
    public function getCustomerLastname(): ?string;

    /**
     * Set customer last name
     *
     * @param string|null $customerLastname
     * @return $this
     */
    public function setCustomerLastname(?string $customerLastname): self;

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
     * Get cart creation timestamp
     *
     * @return string ISO 8601 format (e.g., "2024-01-15T10:30:00+00:00")
     */
    public function getCreatedAt(): string;

    /**
     * Set cart creation timestamp
     *
     * @param string $createdAt ISO 8601 format
     * @return $this
     */
    public function setCreatedAt(string $createdAt): self;

    /**
     * Get cart last update timestamp
     *
     * @return string ISO 8601 format (e.g., "2024-01-15T10:30:00+00:00")
     */
    public function getUpdatedAt(): string;

    /**
     * Set cart last update timestamp
     *
     * @param string $updatedAt ISO 8601 format
     * @return $this
     */
    public function setUpdatedAt(string $updatedAt): self;

    /**
     * Get number of unique items in cart
     *
     * @return int
     */
    public function getItemsCount(): int;

    /**
     * Set number of unique items in cart
     *
     * @param int $itemsCount
     * @return $this
     */
    public function setItemsCount(int $itemsCount): self;

    /**
     * Get total quantity of all items in cart
     *
     * @return float
     */
    public function getItemsQty(): float;

    /**
     * Set total quantity of all items in cart
     *
     * @param float $itemsQty
     * @return $this
     */
    public function setItemsQty(float $itemsQty): self;

    /**
     * Get grand total in base currency
     *
     * @return float
     */
    public function getBaseGrandTotal(): float;

    /**
     * Set grand total in base currency
     *
     * @param float $baseGrandTotal
     * @return $this
     */
    public function setBaseGrandTotal(float $baseGrandTotal): self;

    /**
     * Get grand total in quote currency
     *
     * @return float
     */
    public function getGrandTotal(): float;

    /**
     * Set grand total in quote currency
     *
     * @param float $grandTotal
     * @return $this
     */
    public function setGrandTotal(float $grandTotal): self;

    /**
     * Get base currency code
     *
     * @return string Currency code (e.g., "USD", "EUR")
     */
    public function getBaseCurrencyCode(): string;

    /**
     * Set base currency code
     *
     * @param string $baseCurrencyCode
     * @return $this
     */
    public function setBaseCurrencyCode(string $baseCurrencyCode): self;

    /**
     * Get quote currency code
     *
     * @return string Currency code (e.g., "USD", "EUR")
     */
    public function getQuoteCurrencyCode(): string;

    /**
     * Set quote currency code
     *
     * @param string $quoteCurrencyCode
     * @return $this
     */
    public function setQuoteCurrencyCode(string $quoteCurrencyCode): self;

    /**
     * Check if customer is guest
     *
     * @return bool
     */
    public function getCustomerIsGuest(): bool;

    /**
     * Set whether customer is guest
     *
     * @param bool $customerIsGuest
     * @return $this
     */
    public function setCustomerIsGuest(bool $customerIsGuest): self;

    /**
     * Get customer group ID
     *
     * @return int
     */
    public function getCustomerGroupId(): int;

    /**
     * Set customer group ID
     *
     * @param int $customerGroupId
     * @return $this
     */
    public function setCustomerGroupId(int $customerGroupId): self;

    /**
     * Get cart items
     *
     * @return \Magendoo\AbandonedCart\Api\Data\CartItemInterface[]
     */
    public function getItems(): array;

    /**
     * Set cart items
     *
     * @param \Magendoo\AbandonedCart\Api\Data\CartItemInterface[] $items
     * @return $this
     */
    public function setItems(array $items): self;

    /**
     * Get customer activity data
     *
     * Returns null for guest customers or when activity data is not loaded
     *
     * @return \Magendoo\AbandonedCart\Api\Data\CustomerActivityInterface|null
     */
    public function getCustomerActivity(): ?CustomerActivityInterface;

    /**
     * Set customer activity data
     *
     * @param \Magendoo\AbandonedCart\Api\Data\CustomerActivityInterface|null $customerActivity
     * @return $this
     */
    public function setCustomerActivity(?CustomerActivityInterface $customerActivity): self;

    /**
     * Get opt-in status data
     *
     * @return \Magendoo\AbandonedCart\Api\Data\OptInStatusInterface|null
     */
    public function getOptInStatus(): ?OptInStatusInterface;

    /**
     * Set opt-in status data
     *
     * @param \Magendoo\AbandonedCart\Api\Data\OptInStatusInterface|null $optInStatus
     * @return $this
     */
    public function setOptInStatus(?OptInStatusInterface $optInStatus): self;

    /**
     * Retrieve existing extension attributes object or create a new one
     *
     * @return \Magendoo\AbandonedCart\Api\Data\AbandonedCartExtensionInterface|null
     */
    public function getExtensionAttributes(): ?AbandonedCartExtensionInterface;

    /**
     * Set an extension attributes object
     *
     * @param \Magendoo\AbandonedCart\Api\Data\AbandonedCartExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(
        AbandonedCartExtensionInterface $extensionAttributes
    ): self;
}
