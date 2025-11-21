<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Unit\Model\Data;

use Magento\Framework\Api\AttributeValueFactory;
use Magento\Framework\Api\ExtensionAttributesFactory;
use Magendoo\AbandonedCart\Api\Data\CartItemExtensionInterface;
use Magendoo\AbandonedCart\Api\Data\ProductOptionInterface;
use Magendoo\AbandonedCart\Model\Data\CartItem;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Magendoo\AbandonedCart\Model\Data\CartItem
 */
class CartItemTest extends TestCase
{
    private CartItem $cartItem;

    protected function setUp(): void
    {
        $extensionFactoryMock = $this->createMock(ExtensionAttributesFactory::class);
        $attributeValueFactoryMock = $this->createMock(AttributeValueFactory::class);

        $this->cartItem = new CartItem(
            $extensionFactoryMock,
            $attributeValueFactoryMock
        );
    }

    public function testSetAndGetItemId(): void
    {
        $itemId = 123;

        $result = $this->cartItem->setItemId($itemId);

        $this->assertSame($this->cartItem, $result);
        $this->assertSame($itemId, $this->cartItem->getItemId());
    }

    public function testSetAndGetSku(): void
    {
        $sku = 'PROD-123';

        $result = $this->cartItem->setSku($sku);

        $this->assertSame($this->cartItem, $result);
        $this->assertSame($sku, $this->cartItem->getSku());
    }

    public function testSetAndGetName(): void
    {
        $name = 'Product Name';

        $result = $this->cartItem->setName($name);

        $this->assertSame($this->cartItem, $result);
        $this->assertSame($name, $this->cartItem->getName());
    }

    public function testSetAndGetQty(): void
    {
        $qty = 2.5;

        $result = $this->cartItem->setQty($qty);

        $this->assertSame($this->cartItem, $result);
        $this->assertSame($qty, $this->cartItem->getQty());
    }

    public function testSetAndGetPrice(): void
    {
        $price = 49.99;

        $result = $this->cartItem->setPrice($price);

        $this->assertSame($this->cartItem, $result);
        $this->assertSame($price, $this->cartItem->getPrice());
    }

    public function testSetAndGetBasePrice(): void
    {
        $basePrice = 45.00;

        $result = $this->cartItem->setBasePrice($basePrice);

        $this->assertSame($this->cartItem, $result);
        $this->assertSame($basePrice, $this->cartItem->getBasePrice());
    }

    public function testSetAndGetRowTotal(): void
    {
        $rowTotal = 124.97;

        $result = $this->cartItem->setRowTotal($rowTotal);

        $this->assertSame($this->cartItem, $result);
        $this->assertSame($rowTotal, $this->cartItem->getRowTotal());
    }

    public function testSetAndGetBaseRowTotal(): void
    {
        $baseRowTotal = 112.50;

        $result = $this->cartItem->setBaseRowTotal($baseRowTotal);

        $this->assertSame($this->cartItem, $result);
        $this->assertSame($baseRowTotal, $this->cartItem->getBaseRowTotal());
    }

    public function testSetAndGetProductType(): void
    {
        $productType = 'configurable';

        $result = $this->cartItem->setProductType($productType);

        $this->assertSame($this->cartItem, $result);
        $this->assertSame($productType, $this->cartItem->getProductType());
    }

    public function testSetAndGetProductOptions(): void
    {
        $optionMock = $this->createMock(ProductOptionInterface::class);
        $options = [$optionMock];

        $result = $this->cartItem->setProductOptions($options);

        $this->assertSame($this->cartItem, $result);
        $this->assertSame($options, $this->cartItem->getProductOptions());
    }

    public function testGetProductOptionsReturnsEmptyArrayWhenNotSet(): void
    {
        $this->assertIsArray($this->cartItem->getProductOptions());
        $this->assertEmpty($this->cartItem->getProductOptions());
    }

    public function testSetAndGetExtensionAttributes(): void
    {
        $extensionMock = $this->createMock(CartItemExtensionInterface::class);

        $result = $this->cartItem->setExtensionAttributes($extensionMock);

        $this->assertSame($this->cartItem, $result);
        $this->assertSame($extensionMock, $this->cartItem->getExtensionAttributes());
    }
}
