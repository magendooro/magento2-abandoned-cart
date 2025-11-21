<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Observer;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Customer\Model\Customer;
use Psr\Log\LoggerInterface;

/**
 * Customer Activity Cache Invalidation Observer
 *
 * Invalidates customer activity cache when customer logs in.
 * Triggered by: customer_login
 *
 * Cache keys affected:
 * - customer_activity_batch_{customer_ids_hash}
 * - abandoned_cart_list_* (indirectly, as it includes activity data)
 */
class InvalidateActivityCacheObserver implements ObserverInterface
{
    /**
     * Cache tag for customer activity data
     */
    private const ACTIVITY_CACHE_TAG = 'customer_activity';

    /**
     * Cache tag for abandoned cart data
     */
    private const ABANDONED_CART_CACHE_TAG = 'abandoned_cart';

    /**
     * @param CacheInterface $cache
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Execute customer activity cache invalidation
     *
     * Triggered when customer logs in.
     * Clears customer activity cache to ensure login timestamp is fresh.
     *
     * @param Observer $observer Event observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        try {
            // Get customer from event
            $customer = $observer->getEvent()->getData('customer');

            if (!$customer instanceof Customer) {
                $this->logger->warning('Invalid customer object in event', [
                    'event' => 'customer_login'
                ]);
                return;
            }

            $customerId = $customer->getId();
            $email = $customer->getEmail();

            // Clear customer activity cache
            $this->cache->clean([self::ACTIVITY_CACHE_TAG]);

            // Clear abandoned cart cache (contains activity data)
            $this->cache->clean([self::ABANDONED_CART_CACHE_TAG]);

            $this->logger->debug('Customer activity cache invalidated', [
                'customer_id' => $customerId,
                'email' => $email
            ]);
        } catch (\Exception $e) {
            // Log error but don't throw exception to prevent breaking customer login
            $this->logger->error('Failed to invalidate customer activity cache', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
