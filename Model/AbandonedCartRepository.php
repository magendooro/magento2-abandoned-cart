<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Model;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magendoo\AbandonedCart\Api\AbandonedCartRepositoryInterface;
use Magendoo\AbandonedCart\Api\ConfigInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterfaceFactory;
use Magendoo\AbandonedCart\Service\AbandonedCartService;
use Psr\Log\LoggerInterface;

/**
 * Abandoned Cart Repository Implementation
 *
 * Main repository for abandoned cart data access with validation and enforcement:
 * - API enabled check
 * - Pagination limit enforcement
 * - Exception translation (internal to user-facing)
 * - Request logging
 *
 * Delegates core business logic to AbandonedCartService.
 */
class AbandonedCartRepository implements AbandonedCartRepositoryInterface
{
    /**
     * @param AbandonedCartService $service
     * @param ConfigInterface $config
     * @param AbandonedCartSearchResultsInterfaceFactory $searchResultsFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly AbandonedCartService $service,
        private readonly ConfigInterface $config,
        private readonly AbandonedCartSearchResultsInterfaceFactory $searchResultsFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria): AbandonedCartSearchResultsInterface
    {
        // Check if API is enabled
        if (!$this->config->isEnabled()) {
            $this->logger->warning('Attempt to access disabled abandoned cart API', [
                'method' => 'getList'
            ]);

            throw new LocalizedException(
                __('Abandoned cart API is currently disabled. Please contact the store administrator.')
            );
        }

        try {
            $startTime = microtime(true);

            // Enforce pagination limits
            $pageSize = $searchCriteria->getPageSize() ?? $this->config->getDefaultPageSize();
            $maxPageSize = $this->config->getMaxPageSize();

            if ($pageSize > $maxPageSize) {
                $this->logger->info('Page size exceeds maximum, enforcing limit', [
                    'requested_page_size' => $pageSize,
                    'max_page_size' => $maxPageSize
                ]);

                // Clone and modify search criteria
                $searchCriteria = clone $searchCriteria;
                $searchCriteria->setPageSize($maxPageSize);
            }

            // Get abandoned carts from service
            $items = $this->service->getAbandonedCarts($searchCriteria);

            // Build search results
            $searchResults = $this->searchResultsFactory->create();
            $searchResults->setSearchCriteria($searchCriteria);
            $searchResults->setItems($items);
            $searchResults->setTotalCount(count($items));

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            $this->logger->info('Abandoned carts list retrieved successfully', [
                'item_count' => count($items),
                'page_size' => $searchCriteria->getPageSize(),
                'current_page' => $searchCriteria->getCurrentPage(),
                'duration_ms' => $duration
            ]);

            return $searchResults;
        } catch (LocalizedException $e) {
            // Re-throw user-facing exceptions
            throw $e;
        } catch (\Exception $e) {
            $this->logger->error('Failed to retrieve abandoned carts list', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw new LocalizedException(
                __('Unable to retrieve abandoned carts. Please try again later or contact support.')
            );
        }
    }

    /**
     * @inheritdoc
     */
    public function getByQuoteId(int $quoteId): AbandonedCartInterface
    {
        // Check if API is enabled
        if (!$this->config->isEnabled()) {
            $this->logger->warning('Attempt to access disabled abandoned cart API', [
                'method' => 'getByQuoteId',
                'quote_id' => $quoteId
            ]);

            throw new LocalizedException(
                __('Abandoned cart API is currently disabled. Please contact the store administrator.')
            );
        }

        // Validate quote ID
        if ($quoteId <= 0) {
            throw new NoSuchEntityException(
                __('Invalid quote ID: %1', $quoteId)
            );
        }

        try {
            $startTime = microtime(true);

            // Get cart from service
            $cart = $this->service->getCartByQuoteId($quoteId);

            if ($cart === null) {
                throw new NoSuchEntityException(
                    __('Abandoned cart with quote ID "%1" does not exist or does not meet abandonment criteria.', $quoteId)
                );
            }

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            $this->logger->info('Abandoned cart retrieved successfully', [
                'quote_id' => $quoteId,
                'customer_id' => $cart->getCustomerId(),
                'customer_email' => $cart->getCustomerEmail(),
                'duration_ms' => $duration
            ]);

            return $cart;
        } catch (NoSuchEntityException $e) {
            // Re-throw NoSuchEntityException
            $this->logger->debug('Abandoned cart not found', [
                'quote_id' => $quoteId
            ]);

            throw $e;
        } catch (LocalizedException $e) {
            // Re-throw user-facing exceptions
            throw $e;
        } catch (\Exception $e) {
            $this->logger->error('Failed to retrieve abandoned cart by quote ID', [
                'exception' => $e->getMessage(),
                'quote_id' => $quoteId,
                'trace' => $e->getTraceAsString()
            ]);

            throw new LocalizedException(
                __('Unable to retrieve abandoned cart with ID %1. Please try again later.', $quoteId)
            );
        }
    }
}
