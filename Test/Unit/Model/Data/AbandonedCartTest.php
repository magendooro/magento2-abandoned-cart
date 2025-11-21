<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Unit\Model\Data;

use Magento\Framework\Api\AttributeValueFactory;
use Magento\Framework\Api\ExtensionAttributesFactory;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartExtensionInterface;
use Magendoo\AbandonedCart\Api\Data\CartItemInterface;
use Magendoo\AbandonedCart\Api\Data\CustomerActivityInterface;
use Magendoo\AbandonedCart\Api\Data\OptInStatusInterface;
use Magendoo\AbandonedCart\Model\Data\AbandonedCart;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Magendoo\AbandonedCart\Model\Data\AbandonedCart
 */
class AbandonedCartTest extends TestCase
{
    private AbandonedCart $abandonedCart;

    protected function setUp(): void
    {
        $extensionFactoryMock = $this->createMock(ExtensionAttributesFactory::class);
        $attributeValueFactoryMock = $this->createMock(AttributeValueFactory::class);

        // Configure extension factory to return null (extension attributes not set by default)
        $extensionFactoryMock->method('create')->willReturn(null);

        $this->abandonedCart = new AbandonedCart(
            $extensionFactoryMock,
            $attributeValueFactoryMock
        );
    }

    public function testSetAndGetQuoteId(): void
    {
        $quoteId = 123;

        $result = $this->abandonedCart->setQuoteId($quoteId);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($quoteId, $this->abandonedCart->getQuoteId());
    }

    public function testGetQuoteIdCastsToInt(): void
    {
        $this->abandonedCart->setData('quote_id', '456');

        $this->assertSame(456, $this->abandonedCart->getQuoteId());
    }

    public function testSetAndGetCustomerId(): void
    {
        $customerId = 789;

        $result = $this->abandonedCart->setCustomerId($customerId);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($customerId, $this->abandonedCart->getCustomerId());
    }

    public function testGetCustomerIdReturnsNullWhenNotSet(): void
    {
        $this->assertNull($this->abandonedCart->getCustomerId());
    }

    public function testSetAndGetCustomerEmail(): void
    {
        $email = 'test@example.com';

        $result = $this->abandonedCart->setCustomerEmail($email);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($email, $this->abandonedCart->getCustomerEmail());
    }

    public function testSetAndGetCustomerFirstname(): void
    {
        $firstname = 'John';

        $result = $this->abandonedCart->setCustomerFirstname($firstname);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($firstname, $this->abandonedCart->getCustomerFirstname());
    }

    public function testGetCustomerFirstnameReturnsNullWhenNotSet(): void
    {
        $this->assertNull($this->abandonedCart->getCustomerFirstname());
    }

    public function testSetAndGetCustomerLastname(): void
    {
        $lastname = 'Doe';

        $result = $this->abandonedCart->setCustomerLastname($lastname);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($lastname, $this->abandonedCart->getCustomerLastname());
    }

    public function testSetAndGetStoreId(): void
    {
        $storeId = 2;

        $result = $this->abandonedCart->setStoreId($storeId);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($storeId, $this->abandonedCart->getStoreId());
    }

    public function testSetAndGetCreatedAt(): void
    {
        $createdAt = '2024-01-15T10:30:00+00:00';

        $result = $this->abandonedCart->setCreatedAt($createdAt);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($createdAt, $this->abandonedCart->getCreatedAt());
    }

    public function testSetAndGetUpdatedAt(): void
    {
        $updatedAt = '2024-01-16T11:30:00+00:00';

        $result = $this->abandonedCart->setUpdatedAt($updatedAt);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($updatedAt, $this->abandonedCart->getUpdatedAt());
    }

    public function testSetAndGetItemsCount(): void
    {
        $itemsCount = 5;

        $result = $this->abandonedCart->setItemsCount($itemsCount);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($itemsCount, $this->abandonedCart->getItemsCount());
    }

    public function testSetAndGetItemsQty(): void
    {
        $itemsQty = 10.5;

        $result = $this->abandonedCart->setItemsQty($itemsQty);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($itemsQty, $this->abandonedCart->getItemsQty());
    }

    public function testSetAndGetBaseGrandTotal(): void
    {
        $baseGrandTotal = 199.99;

        $result = $this->abandonedCart->setBaseGrandTotal($baseGrandTotal);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($baseGrandTotal, $this->abandonedCart->getBaseGrandTotal());
    }

    public function testSetAndGetGrandTotal(): void
    {
        $grandTotal = 219.99;

        $result = $this->abandonedCart->setGrandTotal($grandTotal);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($grandTotal, $this->abandonedCart->getGrandTotal());
    }

    public function testSetAndGetBaseCurrencyCode(): void
    {
        $baseCurrencyCode = 'USD';

        $result = $this->abandonedCart->setBaseCurrencyCode($baseCurrencyCode);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($baseCurrencyCode, $this->abandonedCart->getBaseCurrencyCode());
    }

    public function testSetAndGetQuoteCurrencyCode(): void
    {
        $quoteCurrencyCode = 'EUR';

        $result = $this->abandonedCart->setQuoteCurrencyCode($quoteCurrencyCode);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($quoteCurrencyCode, $this->abandonedCart->getQuoteCurrencyCode());
    }

    public function testSetAndGetCustomerIsGuest(): void
    {
        $isGuest = true;

        $result = $this->abandonedCart->setCustomerIsGuest($isGuest);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertTrue($this->abandonedCart->getCustomerIsGuest());
    }

    public function testSetAndGetCustomerGroupId(): void
    {
        $groupId = 3;

        $result = $this->abandonedCart->setCustomerGroupId($groupId);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($groupId, $this->abandonedCart->getCustomerGroupId());
    }

    public function testSetAndGetItems(): void
    {
        $itemMock = $this->createMock(CartItemInterface::class);
        $items = [$itemMock];

        $result = $this->abandonedCart->setItems($items);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($items, $this->abandonedCart->getItems());
    }

    public function testGetItemsReturnsEmptyArrayWhenNotSet(): void
    {
        $this->assertIsArray($this->abandonedCart->getItems());
        $this->assertEmpty($this->abandonedCart->getItems());
    }

    public function testSetAndGetCustomerActivity(): void
    {
        $activityMock = $this->createMock(CustomerActivityInterface::class);

        $result = $this->abandonedCart->setCustomerActivity($activityMock);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($activityMock, $this->abandonedCart->getCustomerActivity());
    }

    public function testSetAndGetOptInStatus(): void
    {
        $optInMock = $this->createMock(OptInStatusInterface::class);

        $result = $this->abandonedCart->setOptInStatus($optInMock);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($optInMock, $this->abandonedCart->getOptInStatus());
    }

    public function testSetAndGetExtensionAttributes(): void
    {
        $extensionMock = $this->createMock(AbandonedCartExtensionInterface::class);

        $result = $this->abandonedCart->setExtensionAttributes($extensionMock);

        $this->assertSame($this->abandonedCart, $result);
        $this->assertSame($extensionMock, $this->abandonedCart->getExtensionAttributes());
    }

    public function testDataInitializationFromArray(): void
    {
        $data = [
            'quote_id' => 123,
            'customer_id' => 456,
            'customer_email' => 'test@example.com',
            'grand_total' => 99.99,
        ];

        $extensionFactoryMock = $this->createMock(ExtensionAttributesFactory::class);
        $attributeValueFactoryMock = $this->createMock(AttributeValueFactory::class);

        $cart = new AbandonedCart($extensionFactoryMock, $attributeValueFactoryMock, $data);

        $this->assertSame(123, $cart->getQuoteId());
        $this->assertSame(456, $cart->getCustomerId());
        $this->assertSame('test@example.com', $cart->getCustomerEmail());
        $this->assertSame(99.99, $cart->getGrandTotal());
    }
}
