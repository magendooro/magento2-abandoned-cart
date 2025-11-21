<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Unit\Model;

use Magendoo\AbandonedCart\Api\ConfigInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterfaceFactory;
use Magendoo\AbandonedCart\Model\AbandonedCartRepository;
use Magendoo\AbandonedCart\Service\AbandonedCartService;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Magendoo\AbandonedCart\Model\AbandonedCartRepository
 */
class AbandonedCartRepositoryTest extends TestCase
{
    private AbandonedCartRepository $repository;
    private AbandonedCartService|MockObject $serviceMock;
    private ConfigInterface|MockObject $configMock;
    private AbandonedCartSearchResultsInterfaceFactory|MockObject $searchResultsFactoryMock;
    private LoggerInterface|MockObject $loggerMock;

    protected function setUp(): void
    {
        $this->serviceMock = $this->createMock(AbandonedCartService::class);
        $this->configMock = $this->createMock(ConfigInterface::class);
        $this->searchResultsFactoryMock = $this->createMock(AbandonedCartSearchResultsInterfaceFactory::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->repository = new AbandonedCartRepository(
            $this->serviceMock,
            $this->configMock,
            $this->searchResultsFactoryMock,
            $this->loggerMock
        );
    }

    public function testGetListThrowsExceptionWhenApiDisabled(): void
    {
        $searchCriteriaMock = $this->createMock(SearchCriteriaInterface::class);

        $this->configMock->expects($this->once())
            ->method('isEnabled')
            ->willReturn(false);

        $this->loggerMock->expects($this->once())
            ->method('warning')
            ->with(
                'Attempt to access disabled abandoned cart API',
                ['method' => 'getList']
            );

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Abandoned cart API is currently disabled');

        $this->repository->getList($searchCriteriaMock);
    }

    public function testGetListReturnsSearchResults(): void
    {
        $searchCriteriaMock = $this->createMock(SearchCriteriaInterface::class);
        $searchCriteriaMock->method('getPageSize')->willReturn(50);
        $searchCriteriaMock->method('getCurrentPage')->willReturn(1);

        $this->configMock->expects($this->once())
            ->method('isEnabled')
            ->willReturn(true);

        $this->configMock->expects($this->once())
            ->method('getMaxPageSize')
            ->willReturn(100);

        $cartMock = $this->createMock(AbandonedCartInterface::class);

        $this->serviceMock->expects($this->once())
            ->method('getAbandonedCarts')
            ->with($searchCriteriaMock)
            ->willReturn([$cartMock]);

        $searchResultsMock = $this->createMock(AbandonedCartSearchResultsInterface::class);
        $this->searchResultsFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($searchResultsMock);

        $searchResultsMock->expects($this->once())
            ->method('setSearchCriteria')
            ->with($searchCriteriaMock)
            ->willReturnSelf();

        $searchResultsMock->expects($this->once())
            ->method('setItems')
            ->with([$cartMock])
            ->willReturnSelf();

        $searchResultsMock->expects($this->once())
            ->method('setTotalCount')
            ->with(1)
            ->willReturnSelf();

        $result = $this->repository->getList($searchCriteriaMock);

        $this->assertInstanceOf(AbandonedCartSearchResultsInterface::class, $result);
    }

    public function testGetListEnforcesPaginationLimits(): void
    {
        $originalPageSize = 500;
        $maxPageSize = 100;

        // Create a stub class to simulate SearchCriteria with cloning support
        $searchCriteriaMock = new class($originalPageSize) implements SearchCriteriaInterface {
            private int $pageSize;
            private int $currentPage = 1;

            public function __construct(int $pageSize)
            {
                $this->pageSize = $pageSize;
            }

            public function getPageSize(): ?int
            {
                return $this->pageSize;
            }

            public function getCurrentPage(): ?int
            {
                return $this->currentPage;
            }

            public function setPageSize($pageSize): self
            {
                $this->pageSize = $pageSize;
                return $this;
            }

            public function getFilterGroups(): array { return []; }
            public function getSortOrders(): ?array { return null; }
            public function setFilterGroups(array $filterGroups = null): self { return $this; }
            public function setSortOrders(array $sortOrders = null): self { return $this; }
            public function setCurrentPage($currentPage): self { return $this; }
        };

        $this->configMock->method('isEnabled')->willReturn(true);

        $this->configMock->expects($this->once())
            ->method('getMaxPageSize')
            ->willReturn($maxPageSize);

        // Logger will be called twice: once for pagination limit, once for successful retrieval
        $this->loggerMock->expects($this->exactly(2))
            ->method('info')
            ->willReturnCallback(function ($message, $context) use ($originalPageSize, $maxPageSize) {
                // First call: pagination limit enforcement
                if ($message === 'Page size exceeds maximum, enforcing limit') {
                    $this->assertEquals($originalPageSize, $context['requested_page_size']);
                    $this->assertEquals($maxPageSize, $context['max_page_size']);
                }
                // Second call: successful retrieval
                elseif ($message === 'Abandoned carts list retrieved successfully') {
                    $this->assertArrayHasKey('item_count', $context);
                    $this->assertArrayHasKey('page_size', $context);
                    $this->assertArrayHasKey('current_page', $context);
                    $this->assertArrayHasKey('duration_ms', $context);
                }
            });

        // Accept any SearchCriteria - the repository clones it so it won't be the same object
        $this->serviceMock->method('getAbandonedCarts')->willReturn([]);

        $searchResultsMock = $this->createMock(AbandonedCartSearchResultsInterface::class);
        $searchResultsMock->method('setSearchCriteria')->willReturnSelf();
        $searchResultsMock->method('setItems')->willReturnSelf();
        $searchResultsMock->method('setTotalCount')->willReturnSelf();

        $this->searchResultsFactoryMock->method('create')->willReturn($searchResultsMock);

        $this->repository->getList($searchCriteriaMock);
    }

    public function testGetListUsesDefaultPageSizeWhenNull(): void
    {
        $searchCriteriaMock = $this->createMock(SearchCriteriaInterface::class);
        $searchCriteriaMock->method('getPageSize')->willReturn(null);
        $searchCriteriaMock->method('getCurrentPage')->willReturn(1);

        $this->configMock->method('isEnabled')->willReturn(true);

        $this->configMock->expects($this->once())
            ->method('getDefaultPageSize')
            ->willReturn(50);

        $this->configMock->method('getMaxPageSize')->willReturn(100);

        $this->serviceMock->method('getAbandonedCarts')->willReturn([]);

        $searchResultsMock = $this->createMock(AbandonedCartSearchResultsInterface::class);
        $searchResultsMock->method('setSearchCriteria')->willReturnSelf();
        $searchResultsMock->method('setItems')->willReturnSelf();
        $searchResultsMock->method('setTotalCount')->willReturnSelf();

        $this->searchResultsFactoryMock->method('create')->willReturn($searchResultsMock);

        $this->repository->getList($searchCriteriaMock);
    }

    public function testGetListLogsSuccessfulRetrieval(): void
    {
        $searchCriteriaMock = $this->createMock(SearchCriteriaInterface::class);
        $searchCriteriaMock->method('getPageSize')->willReturn(50);
        $searchCriteriaMock->method('getCurrentPage')->willReturn(1);

        $this->configMock->method('isEnabled')->willReturn(true);
        $this->configMock->method('getMaxPageSize')->willReturn(100);

        $this->serviceMock->method('getAbandonedCarts')->willReturn([]);

        $searchResultsMock = $this->createMock(AbandonedCartSearchResultsInterface::class);
        $searchResultsMock->method('setSearchCriteria')->willReturnSelf();
        $searchResultsMock->method('setItems')->willReturnSelf();
        $searchResultsMock->method('setTotalCount')->willReturnSelf();

        $this->searchResultsFactoryMock->method('create')->willReturn($searchResultsMock);

        $this->loggerMock->expects($this->once())
            ->method('info')
            ->with(
                'Abandoned carts list retrieved successfully',
                $this->callback(function ($context) {
                    return isset($context['item_count'])
                        && isset($context['page_size'])
                        && isset($context['current_page'])
                        && isset($context['duration_ms']);
                })
            );

        $this->repository->getList($searchCriteriaMock);
    }

    public function testGetListRethrowsLocalizedException(): void
    {
        $searchCriteriaMock = $this->createMock(SearchCriteriaInterface::class);
        $searchCriteriaMock->method('getPageSize')->willReturn(50);

        $this->configMock->method('isEnabled')->willReturn(true);
        $this->configMock->method('getMaxPageSize')->willReturn(100);

        $exception = new LocalizedException(__('Service error'));

        $this->serviceMock->expects($this->once())
            ->method('getAbandonedCarts')
            ->willThrowException($exception);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Service error');

        $this->repository->getList($searchCriteriaMock);
    }

    public function testGetListWrapsGenericExceptions(): void
    {
        $searchCriteriaMock = $this->createMock(SearchCriteriaInterface::class);
        $searchCriteriaMock->method('getPageSize')->willReturn(50);

        $this->configMock->method('isEnabled')->willReturn(true);
        $this->configMock->method('getMaxPageSize')->willReturn(100);

        $this->serviceMock->expects($this->once())
            ->method('getAbandonedCarts')
            ->willThrowException(new \Exception('Unexpected error'));

        $this->loggerMock->expects($this->once())
            ->method('error')
            ->with(
                'Failed to retrieve abandoned carts list',
                $this->arrayHasKey('exception')
            );

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Unable to retrieve abandoned carts');

        $this->repository->getList($searchCriteriaMock);
    }

    public function testGetByQuoteIdThrowsExceptionWhenApiDisabled(): void
    {
        $quoteId = 123;

        $this->configMock->expects($this->once())
            ->method('isEnabled')
            ->willReturn(false);

        $this->loggerMock->expects($this->once())
            ->method('warning')
            ->with(
                'Attempt to access disabled abandoned cart API',
                [
                    'method' => 'getByQuoteId',
                    'quote_id' => $quoteId
                ]
            );

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Abandoned cart API is currently disabled');

        $this->repository->getByQuoteId($quoteId);
    }

    public function testGetByQuoteIdThrowsExceptionForInvalidId(): void
    {
        $this->configMock->method('isEnabled')->willReturn(true);

        $this->expectException(NoSuchEntityException::class);
        $this->expectExceptionMessage('Invalid quote ID: 0');

        $this->repository->getByQuoteId(0);
    }

    public function testGetByQuoteIdThrowsExceptionForNegativeId(): void
    {
        $this->configMock->method('isEnabled')->willReturn(true);

        $this->expectException(NoSuchEntityException::class);
        $this->expectExceptionMessage('Invalid quote ID: -5');

        $this->repository->getByQuoteId(-5);
    }

    public function testGetByQuoteIdReturnsCart(): void
    {
        $quoteId = 123;

        $this->configMock->expects($this->once())
            ->method('isEnabled')
            ->willReturn(true);

        $cartMock = $this->createMock(AbandonedCartInterface::class);
        $cartMock->method('getCustomerId')->willReturn(456);
        $cartMock->method('getCustomerEmail')->willReturn('test@example.com');

        $this->serviceMock->expects($this->once())
            ->method('getCartByQuoteId')
            ->with($quoteId)
            ->willReturn($cartMock);

        $this->loggerMock->expects($this->once())
            ->method('info')
            ->with(
                'Abandoned cart retrieved successfully',
                $this->callback(function ($context) {
                    return isset($context['quote_id'])
                        && isset($context['customer_id'])
                        && isset($context['customer_email'])
                        && isset($context['duration_ms']);
                })
            );

        $result = $this->repository->getByQuoteId($quoteId);

        $this->assertSame($cartMock, $result);
    }

    public function testGetByQuoteIdThrowsExceptionWhenCartNotFound(): void
    {
        $quoteId = 999;

        $this->configMock->method('isEnabled')->willReturn(true);

        $this->serviceMock->expects($this->once())
            ->method('getCartByQuoteId')
            ->with($quoteId)
            ->willReturn(null);

        $this->expectException(NoSuchEntityException::class);
        $this->expectExceptionMessage('Abandoned cart with quote ID "999" does not exist');

        $this->repository->getByQuoteId($quoteId);
    }

    public function testGetByQuoteIdRethrowsNoSuchEntityException(): void
    {
        $quoteId = 123;

        $this->configMock->method('isEnabled')->willReturn(true);

        $exception = new NoSuchEntityException(__('Quote not found'));

        $this->serviceMock->expects($this->once())
            ->method('getCartByQuoteId')
            ->willThrowException($exception);

        $this->loggerMock->expects($this->once())
            ->method('debug')
            ->with('Abandoned cart not found', ['quote_id' => $quoteId]);

        $this->expectException(NoSuchEntityException::class);
        $this->expectExceptionMessage('Quote not found');

        $this->repository->getByQuoteId($quoteId);
    }

    public function testGetByQuoteIdRethrowsLocalizedException(): void
    {
        $quoteId = 123;

        $this->configMock->method('isEnabled')->willReturn(true);

        $exception = new LocalizedException(__('Service unavailable'));

        $this->serviceMock->expects($this->once())
            ->method('getCartByQuoteId')
            ->willThrowException($exception);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Service unavailable');

        $this->repository->getByQuoteId($quoteId);
    }

    public function testGetByQuoteIdWrapsGenericExceptions(): void
    {
        $quoteId = 123;

        $this->configMock->method('isEnabled')->willReturn(true);

        $this->serviceMock->expects($this->once())
            ->method('getCartByQuoteId')
            ->willThrowException(new \Exception('Database error'));

        $this->loggerMock->expects($this->once())
            ->method('error')
            ->with(
                'Failed to retrieve abandoned cart by quote ID',
                $this->arrayHasKey('exception')
            );

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Unable to retrieve abandoned cart with ID 123');

        $this->repository->getByQuoteId($quoteId);
    }
}
