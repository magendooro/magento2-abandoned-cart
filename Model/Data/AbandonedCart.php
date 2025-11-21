<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Model\Data;

use Magento\Framework\Api\AbstractExtensibleObject;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartExtensionInterface;
use Magendoo\AbandonedCart\Api\Data\CartItemInterface;
use Magendoo\AbandonedCart\Api\Data\CustomerActivityInterface;
use Magendoo\AbandonedCart\Api\Data\OptInStatusInterface;

/**
 * Abandoned Cart Data Transfer Object Implementation
 */
class AbandonedCart extends AbstractExtensibleObject implements AbandonedCartInterface
{
    /**
     * @inheritdoc
     */
    public function getQuoteId(): int
    {
        return (int)$this->_get(self::QUOTE_ID);
    }

    /**
     * @inheritdoc
     */
    public function setQuoteId(int $quoteId): self
    {
        return $this->setData(self::QUOTE_ID, $quoteId);
    }

    /**
     * @inheritdoc
     */
    public function getCustomerId(): ?int
    {
        $customerId = $this->_get(self::CUSTOMER_ID);
        return $customerId !== null ? (int)$customerId : null;
    }

    /**
     * @inheritdoc
     */
    public function setCustomerId(?int $customerId): self
    {
        return $this->setData(self::CUSTOMER_ID, $customerId);
    }

    /**
     * @inheritdoc
     */
    public function getCustomerEmail(): string
    {
        return (string)$this->_get(self::CUSTOMER_EMAIL);
    }

    /**
     * @inheritdoc
     */
    public function setCustomerEmail(string $customerEmail): self
    {
        return $this->setData(self::CUSTOMER_EMAIL, $customerEmail);
    }

    /**
     * @inheritdoc
     */
    public function getCustomerFirstname(): ?string
    {
        $firstname = $this->_get(self::CUSTOMER_FIRSTNAME);
        return $firstname !== null ? (string)$firstname : null;
    }

    /**
     * @inheritdoc
     */
    public function setCustomerFirstname(?string $customerFirstname): self
    {
        return $this->setData(self::CUSTOMER_FIRSTNAME, $customerFirstname);
    }

    /**
     * @inheritdoc
     */
    public function getCustomerLastname(): ?string
    {
        $lastname = $this->_get(self::CUSTOMER_LASTNAME);
        return $lastname !== null ? (string)$lastname : null;
    }

    /**
     * @inheritdoc
     */
    public function setCustomerLastname(?string $customerLastname): self
    {
        return $this->setData(self::CUSTOMER_LASTNAME, $customerLastname);
    }

    /**
     * @inheritdoc
     */
    public function getStoreId(): int
    {
        return (int)$this->_get(self::STORE_ID);
    }

    /**
     * @inheritdoc
     */
    public function setStoreId(int $storeId): self
    {
        return $this->setData(self::STORE_ID, $storeId);
    }

    /**
     * @inheritdoc
     */
    public function getCreatedAt(): string
    {
        return (string)$this->_get(self::CREATED_AT);
    }

    /**
     * @inheritdoc
     */
    public function setCreatedAt(string $createdAt): self
    {
        return $this->setData(self::CREATED_AT, $createdAt);
    }

    /**
     * @inheritdoc
     */
    public function getUpdatedAt(): string
    {
        return (string)$this->_get(self::UPDATED_AT);
    }

    /**
     * @inheritdoc
     */
    public function setUpdatedAt(string $updatedAt): self
    {
        return $this->setData(self::UPDATED_AT, $updatedAt);
    }

    /**
     * @inheritdoc
     */
    public function getItemsCount(): int
    {
        return (int)$this->_get(self::ITEMS_COUNT);
    }

    /**
     * @inheritdoc
     */
    public function setItemsCount(int $itemsCount): self
    {
        return $this->setData(self::ITEMS_COUNT, $itemsCount);
    }

    /**
     * @inheritdoc
     */
    public function getItemsQty(): float
    {
        return (float)$this->_get(self::ITEMS_QTY);
    }

    /**
     * @inheritdoc
     */
    public function setItemsQty(float $itemsQty): self
    {
        return $this->setData(self::ITEMS_QTY, $itemsQty);
    }

    /**
     * @inheritdoc
     */
    public function getBaseGrandTotal(): float
    {
        return (float)$this->_get(self::BASE_GRAND_TOTAL);
    }

    /**
     * @inheritdoc
     */
    public function setBaseGrandTotal(float $baseGrandTotal): self
    {
        return $this->setData(self::BASE_GRAND_TOTAL, $baseGrandTotal);
    }

    /**
     * @inheritdoc
     */
    public function getGrandTotal(): float
    {
        return (float)$this->_get(self::GRAND_TOTAL);
    }

    /**
     * @inheritdoc
     */
    public function setGrandTotal(float $grandTotal): self
    {
        return $this->setData(self::GRAND_TOTAL, $grandTotal);
    }

    /**
     * @inheritdoc
     */
    public function getBaseCurrencyCode(): string
    {
        return (string)$this->_get(self::BASE_CURRENCY_CODE);
    }

    /**
     * @inheritdoc
     */
    public function setBaseCurrencyCode(string $baseCurrencyCode): self
    {
        return $this->setData(self::BASE_CURRENCY_CODE, $baseCurrencyCode);
    }

    /**
     * @inheritdoc
     */
    public function getQuoteCurrencyCode(): string
    {
        return (string)$this->_get(self::QUOTE_CURRENCY_CODE);
    }

    /**
     * @inheritdoc
     */
    public function setQuoteCurrencyCode(string $quoteCurrencyCode): self
    {
        return $this->setData(self::QUOTE_CURRENCY_CODE, $quoteCurrencyCode);
    }

    /**
     * @inheritdoc
     */
    public function getCustomerIsGuest(): bool
    {
        return (bool)$this->_get(self::CUSTOMER_IS_GUEST);
    }

    /**
     * @inheritdoc
     */
    public function setCustomerIsGuest(bool $customerIsGuest): self
    {
        return $this->setData(self::CUSTOMER_IS_GUEST, $customerIsGuest);
    }

    /**
     * @inheritdoc
     */
    public function getCustomerGroupId(): int
    {
        return (int)$this->_get(self::CUSTOMER_GROUP_ID);
    }

    /**
     * @inheritdoc
     */
    public function setCustomerGroupId(int $customerGroupId): self
    {
        return $this->setData(self::CUSTOMER_GROUP_ID, $customerGroupId);
    }

    /**
     * @inheritdoc
     */
    public function getItems(): array
    {
        return $this->_get(self::ITEMS) ?? [];
    }

    /**
     * @inheritdoc
     */
    public function setItems(array $items): self
    {
        return $this->setData(self::ITEMS, $items);
    }

    /**
     * @inheritdoc
     */
    public function getCustomerActivity(): ?CustomerActivityInterface
    {
        return $this->_get(self::CUSTOMER_ACTIVITY);
    }

    /**
     * @inheritdoc
     */
    public function setCustomerActivity(?CustomerActivityInterface $customerActivity): self
    {
        return $this->setData(self::CUSTOMER_ACTIVITY, $customerActivity);
    }

    /**
     * @inheritdoc
     */
    public function getOptInStatus(): ?OptInStatusInterface
    {
        return $this->_get(self::OPT_IN_STATUS);
    }

    /**
     * @inheritdoc
     */
    public function setOptInStatus(?OptInStatusInterface $optInStatus): self
    {
        return $this->setData(self::OPT_IN_STATUS, $optInStatus);
    }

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
    ): self {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
