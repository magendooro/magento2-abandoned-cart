<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Unit\Model\Converter;

use Magendoo\AbandonedCart\Api\Data\CartItemInterface;
use Magendoo\AbandonedCart\Api\Data\CartItemInterfaceFactory;
use Magendoo\AbandonedCart\Model\Converter\ProductOptionConverter;
use Magendoo\AbandonedCart\Model\Converter\QuoteItemConverter;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\Data\CartItemInterface as QuoteItemInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Magendoo\AbandonedCart\Model\Converter\QuoteItemConverter
 */
class QuoteItemConverterTest extends TestCase
{
    private QuoteItemConverter $converter;
    private CartItemInterfaceFactory|MockObject $cartItemFactoryMock;
    private ProductOptionConverter|MockObject $optionConverterMock;
    private LoggerInterface|MockObject $loggerMock;

    protected function setUp(): void
    {
        $this->cartItemFactoryMock = $this->createMock(CartItemInterfaceFactory::class);
        $this->optionConverterMock = $this->createMock(ProductOptionConverter::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->converter = new QuoteItemConverter(
            $this->cartItemFactoryMock,
            $this->optionConverterMock,
            $this->loggerMock
        );
    }

    public function testConvertMapsAllFieldsCorrectly(): void
    {
        $quoteItemMock = $this->getMockBuilder(QuoteItemInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getBasePrice',
                'getRowTotal',
                'getBaseRowTotal'
            ])
            ->getMockForAbstractClass();
        $quoteItemMock->method('getItemId')->willReturn(123);
        $quoteItemMock->method('getSku')->willReturn('PROD-SKU-123');
        $quoteItemMock->method('getName')->willReturn('Product Name');
        $quoteItemMock->method('getQty')->willReturn(2.0);
        $quoteItemMock->method('getPrice')->willReturn(49.99);
        $quoteItemMock->method('getBasePrice')->willReturn(45.00);
        $quoteItemMock->method('getRowTotal')->willReturn(99.98);
        $quoteItemMock->method('getBaseRowTotal')->willReturn(90.00);
        $quoteItemMock->method('getProductType')->willReturn('simple');

        $cartItemMock = $this->createMock(CartItemInterface::class);
        $this->cartItemFactoryMock->method('create')->willReturn($cartItemMock);

        $this->optionConverterMock->method('convert')->willReturn([]);

        $cartItemMock->expects($this->once())->method('setItemId')->with(123);
        $cartItemMock->expects($this->once())->method('setSku')->with('PROD-SKU-123');
        $cartItemMock->expects($this->once())->method('setName')->with('Product Name');
        $cartItemMock->expects($this->once())->method('setQty')->with(2.0);
        $cartItemMock->expects($this->once())->method('setPrice')->with(49.99);
        $cartItemMock->expects($this->once())->method('setBasePrice')->with(45.00);
        $cartItemMock->expects($this->once())->method('setRowTotal')->with(99.98);
        $cartItemMock->expects($this->once())->method('setBaseRowTotal')->with(90.00);
        $cartItemMock->expects($this->once())->method('setProductType')->with('simple');

        $result = $this->converter->convert($quoteItemMock);

        $this->assertSame($cartItemMock, $result);
    }

    public function testConvertConvertsProductOptions(): void
    {
        $quoteItemMock = $this->getMockBuilder(QuoteItemInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getBasePrice',
                'getRowTotal',
                'getBaseRowTotal'
            ])
            ->getMockForAbstractClass();
        $quoteItemMock->method('getItemId')->willReturn(123);
        $quoteItemMock->method('getSku')->willReturn('CONF-PROD');
        $quoteItemMock->method('getProductType')->willReturn('configurable');

        $cartItemMock = $this->createMock(CartItemInterface::class);
        $this->cartItemFactoryMock->method('create')->willReturn($cartItemMock);

        $options = ['option1', 'option2'];

        $this->optionConverterMock->expects($this->once())
            ->method('convert')
            ->with($quoteItemMock)
            ->willReturn($options);

        $cartItemMock->expects($this->once())
            ->method('setProductOptions')
            ->with($options);

        $this->converter->convert($quoteItemMock);
    }

    public function testConvertThrowsExceptionOnError(): void
    {
        $quoteItemMock = $this->createMock(QuoteItemInterface::class);
        $quoteItemMock->method('getItemId')->willReturn(123);
        $quoteItemMock->method('getSku')->willReturn('ERROR-SKU');

        $this->cartItemFactoryMock->method('create')
            ->willThrowException(new \Exception('Factory error'));

        $this->loggerMock->expects($this->once())
            ->method('error')
            ->with(
                'Failed to convert quote item to cart item DTO',
                $this->arrayHasKey('exception')
            );

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Unable to convert cart item');

        $this->converter->convert($quoteItemMock);
    }

    public function testConvertBatchConvertsAllItems(): void
    {
        $quoteItem1 = $this->getMockBuilder(QuoteItemInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getParentItemId',
                'getBasePrice',
                'getRowTotal',
                'getBaseRowTotal'
            ])
            ->getMockForAbstractClass();
        $quoteItem1->method('getItemId')->willReturn(1);
        $quoteItem1->method('getSku')->willReturn('SKU-1');
        $quoteItem1->method('getParentItemId')->willReturn(null);

        $quoteItem2 = $this->getMockBuilder(QuoteItemInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getParentItemId',
                'getBasePrice',
                'getRowTotal',
                'getBaseRowTotal'
            ])
            ->getMockForAbstractClass();
        $quoteItem2->method('getItemId')->willReturn(2);
        $quoteItem2->method('getSku')->willReturn('SKU-2');
        $quoteItem2->method('getParentItemId')->willReturn(null);

        $cartItem1 = $this->createMock(CartItemInterface::class);
        $cartItem2 = $this->createMock(CartItemInterface::class);

        $this->cartItemFactoryMock->expects($this->exactly(2))
            ->method('create')
            ->willReturnOnConsecutiveCalls($cartItem1, $cartItem2);

        $this->optionConverterMock->method('convert')->willReturn([]);

        $result = $this->converter->convertBatch([$quoteItem1, $quoteItem2]);

        $this->assertCount(2, $result);
        $this->assertSame($cartItem1, $result[0]);
        $this->assertSame($cartItem2, $result[1]);
    }

    public function testConvertBatchSkipsChildItems(): void
    {
        $quoteItem1 = $this->getMockBuilder(QuoteItemInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getParentItemId',
                'getBasePrice',
                'getRowTotal',
                'getBaseRowTotal'
            ])
            ->getMockForAbstractClass();
        $quoteItem1->method('getItemId')->willReturn(1);
        $quoteItem1->method('getSku')->willReturn('SKU-PARENT');
        $quoteItem1->method('getParentItemId')->willReturn(null);

        $quoteItem2 = $this->getMockBuilder(QuoteItemInterface::class)
            ->disableOriginalConstructor()
            ->addMethods(['getParentItemId'])
            ->getMockForAbstractClass();
        $quoteItem2->method('getItemId')->willReturn(2);
        $quoteItem2->method('getParentItemId')->willReturn(1); // Child item

        $cartItem1 = $this->createMock(CartItemInterface::class);

        $this->cartItemFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($cartItem1);

        $this->optionConverterMock->method('convert')->willReturn([]);

        $result = $this->converter->convertBatch([$quoteItem1, $quoteItem2]);

        $this->assertCount(1, $result);
        $this->assertSame($cartItem1, $result[0]);
    }

    public function testConvertBatchContinuesOnError(): void
    {
        $quoteItem1 = $this->getMockBuilder(QuoteItemInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getParentItemId',
                'getBasePrice',
                'getRowTotal',
                'getBaseRowTotal'
            ])
            ->getMockForAbstractClass();
        $quoteItem1->method('getItemId')->willReturn(1);
        $quoteItem1->method('getSku')->willReturn('ERROR-SKU');
        $quoteItem1->method('getParentItemId')->willReturn(null);

        $quoteItem2 = $this->getMockBuilder(QuoteItemInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getParentItemId',
                'getBasePrice',
                'getRowTotal',
                'getBaseRowTotal'
            ])
            ->getMockForAbstractClass();
        $quoteItem2->method('getItemId')->willReturn(2);
        $quoteItem2->method('getSku')->willReturn('GOOD-SKU');
        $quoteItem2->method('getParentItemId')->willReturn(null);

        $cartItem2 = $this->createMock(CartItemInterface::class);

        $this->cartItemFactoryMock->expects($this->exactly(2))
            ->method('create')
            ->willReturnOnConsecutiveCalls(
                $this->throwException(new \Exception('Error')),
                $cartItem2
            );

        $this->optionConverterMock->method('convert')->willReturn([]);

        $this->loggerMock->expects($this->once())
            ->method('warning')
            ->with(
                'Skipping quote item during batch conversion',
                $this->arrayHasKey('exception')
            );

        $result = $this->converter->convertBatch([$quoteItem1, $quoteItem2]);

        $this->assertCount(1, $result);
        $this->assertSame($cartItem2, $result[0]);
    }
}
