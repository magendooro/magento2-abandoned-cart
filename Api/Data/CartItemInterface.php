<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;

/**
 * Cart Item Data Transfer Object Interface
 *
 * Represents a single item in an abandoned cart with product details,
 * pricing information, and configurable product options.
 *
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
     * Get quote item ID
     *
     * @return int
     */
    public function getItemId(): int;

    /**
     * Set quote item ID
     *
     * @param int $itemId
     * @return $this
     */
    public function setItemId(int $itemId): self;

    /**
     * Get product SKU
     *
     * @return string
     */
    public function getSku(): string;

    /**
     * Set product SKU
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
     * Get item quantity
     *
     * @return float
     */
    public function getQty(): float;

    /**
     * Set item quantity
     *
     * @param float $qty
     * @return $this
     */
    public function setQty(float $qty): self;

    /**
     * Get item price in quote currency
     *
     * @return float
     */
    public function getPrice(): float;

    /**
     * Set item price in quote currency
     *
     * @param float $price
     * @return $this
     */
    public function setPrice(float $price): self;

    /**
     * Get item price in base currency
     *
     * @return float
     */
    public function getBasePrice(): float;

    /**
     * Set item price in base currency
     *
     * @param float $basePrice
     * @return $this
     */
    public function setBasePrice(float $basePrice): self;

    /**
     * Get row total (price * qty) in quote currency
     *
     * @return float
     */
    public function getRowTotal(): float;

    /**
     * Set row total in quote currency
     *
     * @param float $rowTotal
     * @return $this
     */
    public function setRowTotal(float $rowTotal): self;

    /**
     * Get row total (price * qty) in base currency
     *
     * @return float
     */
    public function getBaseRowTotal(): float;

    /**
     * Set row total in base currency
     *
     * @param float $baseRowTotal
     * @return $this
     */
    public function setBaseRowTotal(float $baseRowTotal): self;

    /**
     * Get product type
     *
     * @return string Product type (e.g., "simple", "configurable", "bundle")
     */
    public function getProductType(): string;

    /**
     * Set product type
     *
     * @param string $productType
     * @return $this
     */
    public function setProductType(string $productType): self;

    /**
     * Get product options (for configurable products)
     *
     * @return \Magendoo\AbandonedCart\Api\Data\ProductOptionInterface[]
     */
    public function getProductOptions(): array;

    /**
     * Set product options
     *
     * @param \Magendoo\AbandonedCart\Api\Data\ProductOptionInterface[] $productOptions
     * @return $this
     */
    public function setProductOptions(array $productOptions): self;

    /**
     * Retrieve existing extension attributes object or create a new one
     *
     * @return \Magendoo\AbandonedCart\Api\Data\CartItemExtensionInterface|null
     */
    public function getExtensionAttributes(): ?CartItemExtensionInterface;

    /**
     * Set an extension attributes object
     *
     * @param \Magendoo\AbandonedCart\Api\Data\CartItemExtensionInterface $extensionAttributes
     * @return $this
     */
    public function setExtensionAttributes(
        CartItemExtensionInterface $extensionAttributes
    ): self;
}
