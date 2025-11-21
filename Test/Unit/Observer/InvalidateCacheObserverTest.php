<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Unit\Observer;

use Magendoo\AbandonedCart\Observer\InvalidateCacheObserver;
use Magendoo\AbandonedCart\Service\AbandonedCartService;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Magendoo\AbandonedCart\Observer\InvalidateCacheObserver
 */
class InvalidateCacheObserverTest extends TestCase
{
    private InvalidateCacheObserver $observer;
    private AbandonedCartService|MockObject $serviceMock;
    private LoggerInterface|MockObject $loggerMock;

    protected function setUp(): void
    {
        $this->serviceMock = $this->createMock(AbandonedCartService::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->observer = new InvalidateCacheObserver(
            $this->serviceMock,
            $this->loggerMock
        );
    }

    public function testExecuteClearsCacheForQuoteSave(): void
    {
        $quoteMock = $this->createMock(Quote::class);
        $quoteMock->method('getId')->willReturn(123);

        $eventMock = $this->createMock(Event::class);
        $eventMock->method('getName')->willReturn('sales_quote_save_after');
        $eventMock->expects($this->exactly(2))
            ->method('getData')
            ->willReturnMap([
                ['quote', null, $quoteMock],
                ['order', null, null],
            ]);

        $observerMock = $this->createMock(Observer::class);
        $observerMock->method('getEvent')->willReturn($eventMock);

        $this->serviceMock->expects($this->once())
            ->method('clearCache');

        $this->loggerMock->expects($this->once())
            ->method('debug')
            ->with(
                'Abandoned cart cache invalidated',
                [
                    'event' => 'sales_quote_save_after',
                    'quote_id' => 123
                ]
            );

        $this->observer->execute($observerMock);
    }

    public function testExecuteClearsCacheForOrderPlacement(): void
    {
        $orderMock = $this->createMock(Order::class);
        $orderMock->method('getQuoteId')->willReturn(456);

        $eventMock = $this->createMock(Event::class);
        $eventMock->method('getName')->willReturn('sales_order_place_after');
        $eventMock->expects($this->exactly(2))
            ->method('getData')
            ->willReturnMap([
                ['quote', null, null],
                ['order', null, $orderMock],
            ]);

        $observerMock = $this->createMock(Observer::class);
        $observerMock->method('getEvent')->willReturn($eventMock);

        $this->serviceMock->expects($this->once())
            ->method('clearCache');

        $this->loggerMock->expects($this->once())
            ->method('debug')
            ->with(
                'Abandoned cart cache invalidated',
                [
                    'event' => 'sales_order_place_after',
                    'quote_id' => 456
                ]
            );

        $this->observer->execute($observerMock);
    }

    public function testExecuteClearsCacheWhenQuoteIdNotAvailable(): void
    {
        $eventMock = $this->createMock(Event::class);
        $eventMock->method('getName')->willReturn('sales_quote_save_after');
        $eventMock->method('getData')->willReturn(null);

        $observerMock = $this->createMock(Observer::class);
        $observerMock->method('getEvent')->willReturn($eventMock);

        $this->serviceMock->expects($this->once())
            ->method('clearCache');

        $this->loggerMock->expects($this->once())
            ->method('debug')
            ->with(
                'Abandoned cart cache invalidated',
                [
                    'event' => 'sales_quote_save_after',
                    'quote_id' => null
                ]
            );

        $this->observer->execute($observerMock);
    }

    public function testExecuteHandlesExceptionGracefully(): void
    {
        $eventMock = $this->createMock(Event::class);
        $eventMock->method('getName')->willReturn('sales_quote_save_after');
        $eventMock->method('getData')->willReturn(null);

        $observerMock = $this->createMock(Observer::class);
        $observerMock->method('getEvent')->willReturn($eventMock);

        $this->serviceMock->expects($this->once())
            ->method('clearCache')
            ->willThrowException(new \Exception('Cache error'));

        $this->loggerMock->expects($this->once())
            ->method('error')
            ->with(
                'Failed to invalidate abandoned cart cache',
                [
                    'exception' => 'Cache error',
                    'event' => 'sales_quote_save_after'
                ]
            );

        // Should not throw exception
        $this->observer->execute($observerMock);
    }
}
