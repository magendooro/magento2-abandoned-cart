<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magendoo\AbandonedCart\Service\AbandonedCartService;
use Psr\Log\LoggerInterface;

/**
 * Cache Invalidation Observer
 *
 * Invalidates abandoned cart cache when quote data changes:
 * - sales_quote_save_after: Quote modified (items added/removed/updated)
 * - sales_order_place_after: Quote converted to order (no longer abandoned)
 *
 * Cache invalidation ensures API responses reflect real-time cart state.
 */
class InvalidateCacheObserver implements ObserverInterface
{
    /**
     * @param AbandonedCartService $abandonedCartService
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly AbandonedCartService $abandonedCartService,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Execute cache invalidation
     *
     * Triggered by:
     * - sales_quote_save_after (quote modification)
     * - sales_order_place_after (order placement)
     *
     * Clears all abandoned cart cache entries to ensure data consistency.
     * Cache will be repopulated on next API request.
     *
     * @param Observer $observer Event observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        try {
            // Get event name for context
            $eventName = $observer->getEvent()->getName();

            // Get quote from event
            $quote = $observer->getEvent()->getData('quote');
            $order = $observer->getEvent()->getData('order');

            // Extract quote ID for logging
            $quoteId = null;
            if ($quote !== null && method_exists($quote, 'getId')) {
                $quoteId = $quote->getId();
            } elseif ($order !== null && method_exists($order, 'getQuoteId')) {
                $quoteId = $order->getQuoteId();
            }

            // Invalidate abandoned cart cache
            $this->abandonedCartService->clearCache();

            $this->logger->debug('Abandoned cart cache invalidated', [
                'event' => $eventName,
                'quote_id' => $quoteId
            ]);
        } catch (\Exception $e) {
            // Log error but don't throw exception to prevent breaking quote/order save
            $this->logger->error('Failed to invalidate abandoned cart cache', [
                'exception' => $e->getMessage(),
                'event' => $observer->getEvent()->getName()
            ]);
        }
    }
}
