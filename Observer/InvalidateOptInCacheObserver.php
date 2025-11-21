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
use Magento\Newsletter\Model\Subscriber;
use Psr\Log\LoggerInterface;

/**
 * Opt-In Status Cache Invalidation Observer
 *
 * Invalidates opt-in status cache when newsletter subscription changes.
 * Triggered by: newsletter_subscriber_save_after
 *
 * Cache keys affected:
 * - opt_in_status_batch_{customer_ids_hash}
 * - abandoned_cart_list_* (indirectly, as it includes opt-in data)
 */
class InvalidateOptInCacheObserver implements ObserverInterface
{
    /**
     * Cache tag for opt-in status data
     */
    private const OPT_IN_CACHE_TAG = 'opt_in_status';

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
     * Execute opt-in status cache invalidation
     *
     * Triggered when newsletter subscription is saved.
     * Clears opt-in status cache and related abandoned cart cache.
     *
     * @param Observer $observer Event observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        try {
            // Get subscriber from event
            $subscriber = $observer->getEvent()->getData('subscriber');

            if (!$subscriber instanceof Subscriber) {
                $this->logger->warning('Invalid subscriber object in event', [
                    'event' => 'newsletter_subscriber_save_after'
                ]);
                return;
            }

            $customerId = $subscriber->getCustomerId();
            $email = $subscriber->getSubscriberEmail();
            $status = $subscriber->getSubscriberStatus();

            // Clear opt-in status cache
            $this->cache->clean([self::OPT_IN_CACHE_TAG]);

            // Clear abandoned cart cache (contains opt-in data)
            $this->cache->clean([self::ABANDONED_CART_CACHE_TAG]);

            $this->logger->debug('Opt-in status cache invalidated', [
                'customer_id' => $customerId,
                'email' => $email,
                'status' => $status
            ]);
        } catch (\Exception $e) {
            // Log error but don't throw exception to prevent breaking subscriber save
            $this->logger->error('Failed to invalidate opt-in status cache', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
