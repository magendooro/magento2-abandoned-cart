<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Unit\Model\Converter;

use Magendoo\AbandonedCart\Api\Data\ProductOptionInterface;
use Magendoo\AbandonedCart\Api\Data\ProductOptionInterfaceFactory;
use Magendoo\AbandonedCart\Model\Converter\ProductOptionConverter;
use Magento\Quote\Api\Data\CartItemInterface as QuoteItemInterface;
use Magento\Quote\Api\Data\ProductOptionInterface as QuoteProductOptionInterface;
use Magento\Quote\Api\Data\ProductOptionExtensionInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Magendoo\AbandonedCart\Model\Converter\ProductOptionConverter
 */
class ProductOptionConverterTest extends TestCase
{
    private ProductOptionConverter $converter;
    private ProductOptionInterfaceFactory|MockObject $optionFactoryMock;
    private LoggerInterface|MockObject $loggerMock;

    protected function setUp(): void
    {
        $this->optionFactoryMock = $this->createMock(ProductOptionInterfaceFactory::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->converter = new ProductOptionConverter(
            $this->optionFactoryMock,
            $this->loggerMock
        );
    }

    public function testConvertReturnsEmptyArrayWhenNoProductOption(): void
    {
        $quoteItemMock = $this->createMock(QuoteItemInterface::class);
        $quoteItemMock->method('getProductOption')->willReturn(null);

        $result = $this->converter->convert($quoteItemMock);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testConvertReturnsEmptyArrayWhenNoExtensionAttributes(): void
    {
        $productOptionMock = $this->createMock(QuoteProductOptionInterface::class);
        $productOptionMock->method('getExtensionAttributes')->willReturn(null);

        $quoteItemMock = $this->createMock(QuoteItemInterface::class);
        $quoteItemMock->method('getProductOption')->willReturn($productOptionMock);

        $result = $this->converter->convert($quoteItemMock);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testConvertExtractsConfigurableOptions(): void
    {
        $configurableOption = $this->getMockBuilder(\stdClass::class)
            ->addMethods(['getOptionId', 'getOptionValue', 'getOptionTitle'])
            ->getMock();
        $configurableOption->method('getOptionId')->willReturn(1);
        $configurableOption->method('getOptionValue')->willReturn('blue');
        $configurableOption->method('getOptionTitle')->willReturn('Color');

        $extensionMock = $this->getMockBuilder(ProductOptionExtensionInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getConfigurableItemOptions',
                'getBundleOptions',
                'getCustomOptions'
            ])
            ->getMockForAbstractClass();
        $extensionMock->method('getConfigurableItemOptions')->willReturn([$configurableOption]);
        $extensionMock->method('getBundleOptions')->willReturn(null);
        $extensionMock->method('getCustomOptions')->willReturn(null);

        $productOptionMock = $this->createMock(QuoteProductOptionInterface::class);
        $productOptionMock->method('getExtensionAttributes')->willReturn($extensionMock);

        $quoteItemMock = $this->createMock(QuoteItemInterface::class);
        $quoteItemMock->method('getProductOption')->willReturn($productOptionMock);

        $productOptionMock = $this->createMock(ProductOptionInterface::class);
        $this->optionFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($productOptionMock);

        $productOptionMock->expects($this->once())->method('setOptionCode');
        $productOptionMock->expects($this->once())->method('setOptionValue');
        $productOptionMock->expects($this->once())->method('setOptionLabel');

        $result = $this->converter->convert($quoteItemMock);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
    }

    public function testConvertHandlesExceptionGracefully(): void
    {
        $quoteItemMock = $this->getMockBuilder(QuoteItemInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([])
            ->getMockForAbstractClass();
        $quoteItemMock->method('getItemId')->willReturn(123);
        $quoteItemMock->method('getSku')->willReturn('TEST-SKU');
        $quoteItemMock->method('getProductOption')
            ->willThrowException(new \Exception('Option error'));

        $this->loggerMock->expects($this->once())
            ->method('error')
            ->with(
                'Failed to convert product options for quote item',
                $this->arrayHasKey('exception')
            );

        $result = $this->converter->convert($quoteItemMock);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testConvertReturnsEmptyArrayForAllNullOptions(): void
    {
        $extensionMock = $this->getMockBuilder(ProductOptionExtensionInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getConfigurableItemOptions',
                'getBundleOptions',
                'getCustomOptions'
            ])
            ->getMockForAbstractClass();
        $extensionMock->method('getConfigurableItemOptions')->willReturn(null);
        $extensionMock->method('getBundleOptions')->willReturn(null);
        $extensionMock->method('getCustomOptions')->willReturn(null);

        $productOptionMock = $this->createMock(QuoteProductOptionInterface::class);
        $productOptionMock->method('getExtensionAttributes')->willReturn($extensionMock);

        $quoteItemMock = $this->createMock(QuoteItemInterface::class);
        $quoteItemMock->method('getProductOption')->willReturn($productOptionMock);

        $result = $this->converter->convert($quoteItemMock);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testConvertHandlesEmptyOptions(): void
    {
        $extensionMock = $this->getMockBuilder(ProductOptionExtensionInterface::class)
            ->disableOriginalConstructor()
            ->addMethods([
                'getConfigurableItemOptions',
                'getBundleOptions',
                'getCustomOptions'
            ])
            ->getMockForAbstractClass();
        $extensionMock->method('getConfigurableItemOptions')->willReturn([]);
        $extensionMock->method('getBundleOptions')->willReturn([]);
        $extensionMock->method('getCustomOptions')->willReturn([]);

        $productOptionMock = $this->createMock(QuoteProductOptionInterface::class);
        $productOptionMock->method('getExtensionAttributes')->willReturn($extensionMock);

        $quoteItemMock = $this->createMock(QuoteItemInterface::class);
        $quoteItemMock->method('getProductOption')->willReturn($productOptionMock);

        $result = $this->converter->convert($quoteItemMock);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }
}
