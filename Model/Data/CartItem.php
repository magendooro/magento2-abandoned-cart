<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Model\Data;

use Magento\Framework\Api\AbstractExtensibleObject;
use Magendoo\AbandonedCart\Api\Data\CartItemInterface;
use Magendoo\AbandonedCart\Api\Data\CartItemExtensionInterface;

/**
 * Cart Item Data Transfer Object Implementation
 */
class CartItem extends AbstractExtensibleObject implements CartItemInterface
{
    /**
     * @inheritdoc
     */
    public function getItemId(): int
    {
        return (int)$this->_get(self::ITEM_ID);
    }

    /**
     * @inheritdoc
     */
    public function setItemId(int $itemId): self
    {
        return $this->setData(self::ITEM_ID, $itemId);
    }

    /**
     * @inheritdoc
     */
    public function getSku(): string
    {
        return (string)$this->_get(self::SKU);
    }

    /**
     * @inheritdoc
     */
    public function setSku(string $sku): self
    {
        return $this->setData(self::SKU, $sku);
    }

    /**
     * @inheritdoc
     */
    public function getName(): string
    {
        return (string)$this->_get(self::NAME);
    }

    /**
     * @inheritdoc
     */
    public function setName(string $name): self
    {
        return $this->setData(self::NAME, $name);
    }

    /**
     * @inheritdoc
     */
    public function getQty(): float
    {
        return (float)$this->_get(self::QTY);
    }

    /**
     * @inheritdoc
     */
    public function setQty(float $qty): self
    {
        return $this->setData(self::QTY, $qty);
    }

    /**
     * @inheritdoc
     */
    public function getPrice(): float
    {
        return (float)$this->_get(self::PRICE);
    }

    /**
     * @inheritdoc
     */
    public function setPrice(float $price): self
    {
        return $this->setData(self::PRICE, $price);
    }

    /**
     * @inheritdoc
     */
    public function getBasePrice(): float
    {
        return (float)$this->_get(self::BASE_PRICE);
    }

    /**
     * @inheritdoc
     */
    public function setBasePrice(float $basePrice): self
    {
        return $this->setData(self::BASE_PRICE, $basePrice);
    }

    /**
     * @inheritdoc
     */
    public function getRowTotal(): float
    {
        return (float)$this->_get(self::ROW_TOTAL);
    }

    /**
     * @inheritdoc
     */
    public function setRowTotal(float $rowTotal): self
    {
        return $this->setData(self::ROW_TOTAL, $rowTotal);
    }

    /**
     * @inheritdoc
     */
    public function getBaseRowTotal(): float
    {
        return (float)$this->_get(self::BASE_ROW_TOTAL);
    }

    /**
     * @inheritdoc
     */
    public function setBaseRowTotal(float $baseRowTotal): self
    {
        return $this->setData(self::BASE_ROW_TOTAL, $baseRowTotal);
    }

    /**
     * @inheritdoc
     */
    public function getProductType(): string
    {
        return (string)$this->_get(self::PRODUCT_TYPE);
    }

    /**
     * @inheritdoc
     */
    public function setProductType(string $productType): self
    {
        return $this->setData(self::PRODUCT_TYPE, $productType);
    }

    /**
     * @inheritdoc
     */
    public function getProductOptions(): array
    {
        return $this->_get(self::PRODUCT_OPTIONS) ?? [];
    }

    /**
     * @inheritdoc
     */
    public function setProductOptions(array $productOptions): self
    {
        return $this->setData(self::PRODUCT_OPTIONS, $productOptions);
    }

    /**
     * @inheritdoc
     */
    public function getExtensionAttributes(): ?CartItemExtensionInterface
    {
        return $this->_getExtensionAttributes();
    }

    /**
     * @inheritdoc
     */
    public function setExtensionAttributes(
        CartItemExtensionInterface $extensionAttributes
    ): self {
        return $this->_setExtensionAttributes($extensionAttributes);
    }
}
