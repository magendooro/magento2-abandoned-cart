<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Unit\Model\Converter;

use Magendoo\AbandonedCart\Api\Data\AbandonedCartInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartInterfaceFactory;
use Magendoo\AbandonedCart\Api\Data\CartItemInterface;
use Magendoo\AbandonedCart\Model\Converter\QuoteItemConverter;
use Magendoo\AbandonedCart\Model\Converter\QuoteToAbandonedCart;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote\Item as QuoteItem;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Magendoo\AbandonedCart\Model\Converter\QuoteToAbandonedCart
 */
class QuoteToAbandonedCartTest extends TestCase
{
    private QuoteToAbandonedCart $converter;
    private AbandonedCartInterfaceFactory|MockObject $abandonedCartFactoryMock;
    private QuoteItemConverter|MockObject $itemConverterMock;
    private TimezoneInterface|MockObject $timezoneMock;
    private LoggerInterface|MockObject $loggerMock;

    protected function setUp(): void
    {
        $this->abandonedCartFactoryMock = $this->createMock(AbandonedCartInterfaceFactory::class);
        $this->itemConverterMock = $this->createMock(QuoteItemConverter::class);
        $this->timezoneMock = $this->createMock(TimezoneInterface::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->converter = new QuoteToAbandonedCart(
            $this->abandonedCartFactoryMock,
            $this->itemConverterMock,
            $this->timezoneMock,
            $this->loggerMock
        );
    }

    public function testConvertMapsAllFieldsCorrectly(): void
    {
        $quoteMock = $this->getMockBuilder(CartInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getCustomerId',
                'getCustomerEmail',
                'getCustomerFirstname',
                'getCustomerLastname',
                'getBaseGrandTotal',
                'getGrandTotal',
                'getBaseCurrencyCode',
                'getQuoteCurrencyCode',
                'getCustomerGroupId'
            ])
            ->getMockForAbstractClass();
        $quoteMock->method('getId')->willReturn(123);
        $quoteMock->method('getCustomerId')->willReturn(456);
        $quoteMock->method('getCustomerEmail')->willReturn('test@example.com');
        $quoteMock->method('getCustomerFirstname')->willReturn('John');
        $quoteMock->method('getCustomerLastname')->willReturn('Doe');
        $quoteMock->method('getStoreId')->willReturn(1);
        $quoteMock->method('getCreatedAt')->willReturn('2024-01-15 10:30:00');
        $quoteMock->method('getUpdatedAt')->willReturn('2024-01-16 11:30:00');
        $quoteMock->method('getItemsCount')->willReturn(3);
        $quoteMock->method('getItemsQty')->willReturn(5.0);
        $quoteMock->method('getBaseGrandTotal')->willReturn(199.99);
        $quoteMock->method('getGrandTotal')->willReturn(219.99);
        $quoteMock->method('getBaseCurrencyCode')->willReturn('USD');
        $quoteMock->method('getQuoteCurrencyCode')->willReturn('EUR');
        $quoteMock->method('getCustomerIsGuest')->willReturn(false);
        $quoteMock->method('getCustomerGroupId')->willReturn(2);
        $quoteMock->method('getItems')->willReturn([]);

        $abandonedCartMock = $this->createMock(AbandonedCartInterface::class);
        $this->abandonedCartFactoryMock->method('create')->willReturn($abandonedCartMock);

        $dateTimeMock = $this->createMock(\DateTime::class);
        $dateTimeMock->method('format')->willReturn('2024-01-15T10:30:00+00:00');
        $this->timezoneMock->method('date')->willReturn($dateTimeMock);

        $abandonedCartMock->expects($this->once())->method('setQuoteId')->with(123);
        $abandonedCartMock->expects($this->once())->method('setCustomerId')->with(456);
        $abandonedCartMock->expects($this->once())->method('setCustomerEmail')->with('test@example.com');
        $abandonedCartMock->expects($this->once())->method('setCustomerFirstname')->with('John');
        $abandonedCartMock->expects($this->once())->method('setCustomerLastname')->with('Doe');
        $abandonedCartMock->expects($this->once())->method('setStoreId')->with(1);
        $abandonedCartMock->expects($this->once())->method('setItemsCount')->with(3);
        $abandonedCartMock->expects($this->once())->method('setItemsQty')->with(5.0);
        $abandonedCartMock->expects($this->once())->method('setBaseGrandTotal')->with(199.99);
        $abandonedCartMock->expects($this->once())->method('setGrandTotal')->with(219.99);
        $abandonedCartMock->expects($this->once())->method('setBaseCurrencyCode')->with('USD');
        $abandonedCartMock->expects($this->once())->method('setQuoteCurrencyCode')->with('EUR');
        $abandonedCartMock->expects($this->once())->method('setCustomerIsGuest')->with(false);
        $abandonedCartMock->expects($this->once())->method('setCustomerGroupId')->with(2);

        $this->itemConverterMock->method('convertBatch')->willReturn([]);

        $result = $this->converter->convert($quoteMock);

        $this->assertSame($abandonedCartMock, $result);
    }

    public function testConvertHandlesNullCustomerId(): void
    {
        $quoteMock = $this->getMockBuilder(CartInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getCustomerId',
                'getCustomerEmail',
                'getCustomerFirstname',
                'getCustomerLastname',
                'getBaseGrandTotal',
                'getGrandTotal',
                'getBaseCurrencyCode',
                'getQuoteCurrencyCode',
                'getCustomerGroupId'
            ])
            ->getMockForAbstractClass();
        $quoteMock->method('getId')->willReturn(123);
        $quoteMock->method('getCustomerId')->willReturn(null);
        $quoteMock->method('getCustomerEmail')->willReturn('guest@example.com');
        $quoteMock->method('getStoreId')->willReturn(1);
        $quoteMock->method('getItemsCount')->willReturn(1);
        $quoteMock->method('getItems')->willReturn([]);

        $abandonedCartMock = $this->createMock(AbandonedCartInterface::class);
        $this->abandonedCartFactoryMock->method('create')->willReturn($abandonedCartMock);

        $dateTimeMock = $this->createMock(\DateTime::class);
        $dateTimeMock->method('format')->willReturn('2024-01-15T10:30:00+00:00');
        $this->timezoneMock->method('date')->willReturn($dateTimeMock);

        $abandonedCartMock->expects($this->once())
            ->method('setCustomerId')
            ->with(null);

        $this->itemConverterMock->method('convertBatch')->willReturn([]);

        $this->converter->convert($quoteMock);
    }

    public function testConvertHandlesNullCustomerName(): void
    {
        $quoteMock = $this->getMockBuilder(CartInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getCustomerId',
                'getCustomerEmail',
                'getCustomerFirstname',
                'getCustomerLastname',
                'getBaseGrandTotal',
                'getGrandTotal',
                'getBaseCurrencyCode',
                'getQuoteCurrencyCode',
                'getCustomerGroupId'
            ])
            ->getMockForAbstractClass();
        $quoteMock->method('getId')->willReturn(123);
        $quoteMock->method('getCustomerFirstname')->willReturn(null);
        $quoteMock->method('getCustomerLastname')->willReturn(null);
        $quoteMock->method('getStoreId')->willReturn(1);
        $quoteMock->method('getItems')->willReturn([]);

        $abandonedCartMock = $this->createMock(AbandonedCartInterface::class);
        $this->abandonedCartFactoryMock->method('create')->willReturn($abandonedCartMock);

        $dateTimeMock = $this->createMock(\DateTime::class);
        $dateTimeMock->method('format')->willReturn('2024-01-15T10:30:00+00:00');
        $this->timezoneMock->method('date')->willReturn($dateTimeMock);

        $abandonedCartMock->expects($this->once())
            ->method('setCustomerFirstname')
            ->with(null);

        $abandonedCartMock->expects($this->once())
            ->method('setCustomerLastname')
            ->with(null);

        $this->itemConverterMock->method('convertBatch')->willReturn([]);

        $this->converter->convert($quoteMock);
    }

    public function testConvertConvertsQuoteItems(): void
    {
        $quoteItemMock = $this->createMock(QuoteItem::class);
        $cartItemMock = $this->createMock(CartItemInterface::class);

        $quoteMock = $this->getMockBuilder(CartInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getCustomerId',
                'getCustomerEmail',
                'getCustomerFirstname',
                'getCustomerLastname',
                'getBaseGrandTotal',
                'getGrandTotal',
                'getBaseCurrencyCode',
                'getQuoteCurrencyCode',
                'getCustomerGroupId'
            ])
            ->getMockForAbstractClass();
        $quoteMock->method('getId')->willReturn(123);
        $quoteMock->method('getStoreId')->willReturn(1);
        $quoteMock->method('getItems')->willReturn([$quoteItemMock]);

        $abandonedCartMock = $this->createMock(AbandonedCartInterface::class);
        $this->abandonedCartFactoryMock->method('create')->willReturn($abandonedCartMock);

        $dateTimeMock = $this->createMock(\DateTime::class);
        $dateTimeMock->method('format')->willReturn('2024-01-15T10:30:00+00:00');
        $this->timezoneMock->method('date')->willReturn($dateTimeMock);

        $this->itemConverterMock->expects($this->once())
            ->method('convertBatch')
            ->with([$quoteItemMock])
            ->willReturn([$cartItemMock]);

        $abandonedCartMock->expects($this->once())
            ->method('setItems')
            ->with([$cartItemMock]);

        $this->converter->convert($quoteMock);
    }

    public function testConvertSetsCustomerActivityToNull(): void
    {
        $quoteMock = $this->getMockBuilder(CartInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getCustomerId',
                'getCustomerEmail',
                'getCustomerFirstname',
                'getCustomerLastname',
                'getBaseGrandTotal',
                'getGrandTotal',
                'getBaseCurrencyCode',
                'getQuoteCurrencyCode',
                'getCustomerGroupId'
            ])
            ->getMockForAbstractClass();
        $quoteMock->method('getId')->willReturn(123);
        $quoteMock->method('getStoreId')->willReturn(1);
        $quoteMock->method('getItems')->willReturn([]);

        $abandonedCartMock = $this->createMock(AbandonedCartInterface::class);
        $this->abandonedCartFactoryMock->method('create')->willReturn($abandonedCartMock);

        $dateTimeMock = $this->createMock(\DateTime::class);
        $dateTimeMock->method('format')->willReturn('2024-01-15T10:30:00+00:00');
        $this->timezoneMock->method('date')->willReturn($dateTimeMock);

        $abandonedCartMock->expects($this->once())
            ->method('setCustomerActivity')
            ->with(null);

        $abandonedCartMock->expects($this->once())
            ->method('setOptInStatus')
            ->with(null);

        $this->itemConverterMock->method('convertBatch')->willReturn([]);

        $this->converter->convert($quoteMock);
    }

    public function testConvertThrowsExceptionOnError(): void
    {
        $quoteMock = $this->getMockBuilder(CartInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getCustomerId',
                'getCustomerEmail',
                'getCustomerFirstname',
                'getCustomerLastname',
                'getBaseGrandTotal',
                'getGrandTotal',
                'getBaseCurrencyCode',
                'getQuoteCurrencyCode',
                'getCustomerGroupId'
            ])
            ->getMockForAbstractClass();
        $quoteMock->method('getId')->willReturn(123);
        $quoteMock->method('getCustomerEmail')->willReturn('test@example.com');

        $this->abandonedCartFactoryMock->method('create')
            ->willThrowException(new \Exception('Factory error'));

        $this->loggerMock->expects($this->once())
            ->method('error')
            ->with(
                'Failed to convert quote to abandoned cart DTO',
                $this->arrayHasKey('exception')
            );

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Unable to convert cart data');

        $this->converter->convert($quoteMock);
    }

    public function testConvertBatchConvertsAllQuotes(): void
    {
        $quote1 = $this->getMockBuilder(CartInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getCustomerId',
                'getCustomerEmail',
                'getCustomerFirstname',
                'getCustomerLastname',
                'getBaseGrandTotal',
                'getGrandTotal',
                'getBaseCurrencyCode',
                'getQuoteCurrencyCode',
                'getCustomerGroupId'
            ])
            ->getMockForAbstractClass();
        $quote1->method('getId')->willReturn(1);
        $quote1->method('getStoreId')->willReturn(1);
        $quote1->method('getItems')->willReturn([]);

        $quote2 = $this->getMockBuilder(CartInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getCustomerId',
                'getCustomerEmail',
                'getCustomerFirstname',
                'getCustomerLastname',
                'getBaseGrandTotal',
                'getGrandTotal',
                'getBaseCurrencyCode',
                'getQuoteCurrencyCode',
                'getCustomerGroupId'
            ])
            ->getMockForAbstractClass();
        $quote2->method('getId')->willReturn(2);
        $quote2->method('getStoreId')->willReturn(1);
        $quote2->method('getItems')->willReturn([]);

        $cart1 = $this->createMock(AbandonedCartInterface::class);
        $cart2 = $this->createMock(AbandonedCartInterface::class);

        $this->abandonedCartFactoryMock->expects($this->exactly(2))
            ->method('create')
            ->willReturnOnConsecutiveCalls($cart1, $cart2);

        $dateTimeMock = $this->createMock(\DateTime::class);
        $dateTimeMock->method('format')->willReturn('2024-01-15T10:30:00+00:00');
        $this->timezoneMock->method('date')->willReturn($dateTimeMock);

        $this->itemConverterMock->method('convertBatch')->willReturn([]);

        $result = $this->converter->convertBatch([$quote1, $quote2]);

        $this->assertCount(2, $result);
        $this->assertSame($cart1, $result[0]);
        $this->assertSame($cart2, $result[1]);
    }

    public function testConvertBatchContinuesOnError(): void
    {
        $quote1 = $this->getMockBuilder(CartInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getCustomerId',
                'getCustomerEmail',
                'getCustomerFirstname',
                'getCustomerLastname',
                'getBaseGrandTotal',
                'getGrandTotal',
                'getBaseCurrencyCode',
                'getQuoteCurrencyCode',
                'getCustomerGroupId'
            ])
            ->getMockForAbstractClass();
        $quote1->method('getId')->willReturn(1);
        $quote1->method('getCustomerEmail')->willReturn('error@example.com');

        $quote2 = $this->getMockBuilder(CartInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getCustomerId',
                'getCustomerEmail',
                'getCustomerFirstname',
                'getCustomerLastname',
                'getBaseGrandTotal',
                'getGrandTotal',
                'getBaseCurrencyCode',
                'getQuoteCurrencyCode',
                'getCustomerGroupId'
            ])
            ->getMockForAbstractClass();
        $quote2->method('getId')->willReturn(2);
        $quote2->method('getStoreId')->willReturn(1);
        $quote2->method('getItems')->willReturn([]);

        $cart2 = $this->createMock(AbandonedCartInterface::class);

        $this->abandonedCartFactoryMock->expects($this->exactly(2))
            ->method('create')
            ->willReturnOnConsecutiveCalls(
                $this->throwException(new \Exception('Error on first')),
                $cart2
            );

        $dateTimeMock = $this->createMock(\DateTime::class);
        $dateTimeMock->method('format')->willReturn('2024-01-15T10:30:00+00:00');
        $this->timezoneMock->method('date')->willReturn($dateTimeMock);

        $this->itemConverterMock->method('convertBatch')->willReturn([]);

        $this->loggerMock->expects($this->once())
            ->method('warning')
            ->with(
                'Skipping quote during batch conversion',
                $this->arrayHasKey('exception')
            );

        $result = $this->converter->convertBatch([$quote1, $quote2]);

        $this->assertCount(1, $result);
        $this->assertSame($cart2, $result[0]);
    }
}
