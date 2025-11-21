<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Service;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Newsletter\Model\ResourceModel\Subscriber\CollectionFactory as SubscriberCollectionFactory;
use Magento\Newsletter\Model\Subscriber;
use Magendoo\AbandonedCart\Api\ConfigInterface;
use Magendoo\AbandonedCart\Api\Data\OptInStatusInterface;
use Magendoo\AbandonedCart\Api\Data\OptInStatusInterfaceFactory;
use Psr\Log\LoggerInterface;

/**
 * Opt-In Status Provider
 *
 * Batch loads newsletter subscription status for GDPR/opt-in compliance.
 * Uses dual-layer caching strategy: in-memory cache for current request + Magento cache
 * for cross-request persistence.
 *
 * Magento Newsletter Subscription Status Codes:
 * - 1 (Subscriber::STATUS_SUBSCRIBED): Subscribed
 * - 2 (Subscriber::STATUS_NOT_ACTIVE): Not Active
 * - 3 (Subscriber::STATUS_UNSUBSCRIBED): Unsubscribed
 * - 4 (Subscriber::STATUS_UNCONFIRMED): Unconfirmed
 *
 * Performance targets:
 * - Batch load 100 subscribers in < 50ms
 * - Cache hit ratio > 90%
 * - Zero N+1 queries
 */
class OptInStatusProvider
{
    /**
     * Cache key prefix for batch opt-in status data
     */
    private const CACHE_KEY_PREFIX = 'abandoned_cart_optin_batch_';

    /**
     * Cache tag for opt-in status data
     */
    private const CACHE_TAG = 'abandoned_cart_optin';

    /**
     * Subscription status labels mapping
     *
     * @var array<int, string>
     */
    private const STATUS_LABELS = [
        Subscriber::STATUS_SUBSCRIBED => 'Subscribed',
        Subscriber::STATUS_NOT_ACTIVE => 'Not Active',
        Subscriber::STATUS_UNSUBSCRIBED => 'Unsubscribed',
        Subscriber::STATUS_UNCONFIRMED => 'Unconfirmed',
    ];

    /**
     * In-memory cache for current request
     *
     * @var array<string, OptInStatusInterface>
     */
    private array $memoryCache = [];

    /**
     * @param SubscriberCollectionFactory $subscriberCollectionFactory
     * @param OptInStatusInterfaceFactory $optInFactory
     * @param CacheInterface $cache
     * @param SerializerInterface $serializer
     * @param ConfigInterface $config
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly SubscriberCollectionFactory $subscriberCollectionFactory,
        private readonly OptInStatusInterfaceFactory $optInFactory,
        private readonly CacheInterface $cache,
        private readonly SerializerInterface $serializer,
        private readonly ConfigInterface $config,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Batch load opt-in status for multiple customer emails
     *
     * Prevents N+1 queries by loading all newsletter subscription data in a single query
     * from newsletter_subscriber table.
     *
     * @param array<string> $customerEmails Array of customer email addresses
     * @return array<string, OptInStatusInterface> Indexed by email address
     * @throws LocalizedException
     */
    public function getBatch(array $customerEmails): array
    {
        if (empty($customerEmails)) {
            return [];
        }

        // Remove duplicates and normalize emails
        $customerEmails = array_unique(array_map('strtolower', array_map('trim', $customerEmails)));

        // Filter out already cached emails
        $uncachedEmails = array_filter($customerEmails, fn($email) => !isset($this->memoryCache[$email]));

        if (!empty($uncachedEmails)) {
            try {
                // Check Magento cache first
                $cacheKey = $this->getCacheKey($uncachedEmails);
                $cachedData = $this->loadFromCache($cacheKey);

                if ($cachedData !== null) {
                    $this->memoryCache = array_merge($this->memoryCache, $cachedData);
                    $uncachedEmails = array_filter($uncachedEmails, fn($email) => !isset($this->memoryCache[$email]));
                }

                // Load remaining uncached data from database
                if (!empty($uncachedEmails)) {
                    $optInStatuses = $this->loadFromDatabase($uncachedEmails);

                    // Store in both caches
                    foreach ($optInStatuses as $email => $status) {
                        $this->memoryCache[$email] = $status;
                    }

                    $this->saveToCache($cacheKey, $optInStatuses);
                }
            } catch (\Exception $e) {
                $this->logger->error('Failed to batch load opt-in status', [
                    'exception' => $e->getMessage(),
                    'email_count' => count($customerEmails),
                    'trace' => $e->getTraceAsString()
                ]);

                throw new LocalizedException(
                    __('Unable to load opt-in status data. Please try again.')
                );
            }
        }

        // Return only requested emails (some may not exist in database)
        return array_filter(
            $this->memoryCache,
            fn($key) => in_array($key, $customerEmails, true),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * Get opt-in status for a single customer email
     *
     * Uses getBatch internally to maintain consistency and leverage caching.
     *
     * @param string $customerEmail Customer email address
     * @return OptInStatusInterface|null Null if email not found in newsletter_subscriber
     * @throws LocalizedException
     */
    public function get(string $customerEmail): ?OptInStatusInterface
    {
        $statuses = $this->getBatch([$customerEmail]);
        $normalizedEmail = strtolower(trim($customerEmail));
        return $statuses[$normalizedEmail] ?? null;
    }

    /**
     * Clear all caches (memory and Magento cache)
     *
     * Should be called when newsletter subscription changes occur
     *
     * @return void
     */
    public function clearCache(): void
    {
        $this->memoryCache = [];
        $this->cache->clean([self::CACHE_TAG]);

        $this->logger->debug('Opt-in status cache cleared');
    }

    /**
     * Load opt-in status from database
     *
     * Executes single batch query to newsletter_subscriber table using IN clause
     * for optimal performance.
     *
     * @param array<string> $customerEmails Customer emails to load
     * @return array<string, OptInStatusInterface> Indexed by email address
     */
    private function loadFromDatabase(array $customerEmails): array
    {
        $optInStatuses = [];

        try {
            $subscriberCollection = $this->subscriberCollectionFactory->create();
            $subscriberCollection->addFieldToFilter('subscriber_email', ['in' => $customerEmails]);

            foreach ($subscriberCollection as $subscriber) {
                $email = strtolower(trim($subscriber->getSubscriberEmail()));
                $status = (int)$subscriber->getSubscriberStatus();
                $isSubscribed = $status === Subscriber::STATUS_SUBSCRIBED;

                $optInStatuses[$email] = $this->optInFactory->create([
                    'data' => [
                        OptInStatusInterface::NEWSLETTER_SUBSCRIBED => $isSubscribed,
                        OptInStatusInterface::SUBSCRIPTION_STATUS => $status,
                        OptInStatusInterface::SUBSCRIPTION_STATUS_LABEL => $this->getStatusLabel($status),
                    ]
                ]);
            }

            // Create default "not subscribed" status for emails not in newsletter_subscriber
            foreach ($customerEmails as $email) {
                $normalizedEmail = strtolower(trim($email));

                if (!isset($optInStatuses[$normalizedEmail])) {
                    $optInStatuses[$normalizedEmail] = $this->optInFactory->create([
                        'data' => [
                            OptInStatusInterface::NEWSLETTER_SUBSCRIBED => false,
                            OptInStatusInterface::SUBSCRIPTION_STATUS => Subscriber::STATUS_NOT_ACTIVE,
                            OptInStatusInterface::SUBSCRIPTION_STATUS_LABEL => $this->getStatusLabel(
                                Subscriber::STATUS_NOT_ACTIVE
                            ),
                        ]
                    ]);
                }
            }

            $this->logger->debug('Opt-in status loaded from database', [
                'email_count' => count($customerEmails),
                'found_count' => count($optInStatuses),
                'batch_size' => $this->config->getBatchSize()
            ]);

            return $optInStatuses;
        } catch (\Exception $e) {
            $this->logger->error('Failed to load opt-in status from database', [
                'exception' => $e->getMessage(),
                'email_count' => count($customerEmails)
            ]);

            // Return default "not subscribed" for all emails rather than failing
            foreach ($customerEmails as $email) {
                $normalizedEmail = strtolower(trim($email));
                $optInStatuses[$normalizedEmail] = $this->createDefaultOptInStatus();
            }

            return $optInStatuses;
        }
    }

    /**
     * Get human-readable status label for subscription status code
     *
     * @param int $statusCode Magento subscription status code
     * @return string Status label
     */
    private function getStatusLabel(int $statusCode): string
    {
        return self::STATUS_LABELS[$statusCode] ?? 'Unknown';
    }

    /**
     * Create default opt-in status (not subscribed)
     *
     * @return OptInStatusInterface
     */
    private function createDefaultOptInStatus(): OptInStatusInterface
    {
        return $this->optInFactory->create([
            'data' => [
                OptInStatusInterface::NEWSLETTER_SUBSCRIBED => false,
                OptInStatusInterface::SUBSCRIPTION_STATUS => Subscriber::STATUS_NOT_ACTIVE,
                OptInStatusInterface::SUBSCRIPTION_STATUS_LABEL => $this->getStatusLabel(
                    Subscriber::STATUS_NOT_ACTIVE
                ),
            ]
        ]);
    }

    /**
     * Generate cache key for a set of customer emails
     *
     * @param array<string> $customerEmails Customer emails
     * @return string Cache key
     */
    private function getCacheKey(array $customerEmails): string
    {
        sort($customerEmails);
        return self::CACHE_KEY_PREFIX . hash('sha256', implode('_', $customerEmails));
    }

    /**
     * Load opt-in status data from Magento cache
     *
     * @param string $cacheKey Cache key
     * @return array<string, OptInStatusInterface>|null Null if cache miss
     */
    private function loadFromCache(string $cacheKey): ?array
    {
        if (!$this->config->isCacheEnabled()) {
            return null;
        }

        try {
            $cachedData = $this->cache->load($cacheKey);

            if ($cachedData === false) {
                return null;
            }

            $unserializedData = $this->serializer->unserialize($cachedData);
            $statuses = [];

            foreach ($unserializedData as $email => $data) {
                $statuses[$email] = $this->optInFactory->create(['data' => $data]);
            }

            $this->logger->debug('Opt-in status loaded from cache', [
                'cache_key' => $cacheKey,
                'email_count' => count($statuses)
            ]);

            return $statuses;
        } catch (\Exception $e) {
            $this->logger->warning('Failed to load opt-in status from cache', [
                'exception' => $e->getMessage(),
                'cache_key' => $cacheKey
            ]);

            return null;
        }
    }

    /**
     * Save opt-in status data to Magento cache
     *
     * @param string $cacheKey Cache key
     * @param array<string, OptInStatusInterface> $statuses Opt-in status data
     * @return void
     */
    private function saveToCache(string $cacheKey, array $statuses): void
    {
        if (!$this->config->isCacheEnabled() || empty($statuses)) {
            return;
        }

        try {
            $dataToCache = [];

            foreach ($statuses as $email => $status) {
                $dataToCache[$email] = [
                    OptInStatusInterface::NEWSLETTER_SUBSCRIBED => $status->getNewsletterSubscribed(),
                    OptInStatusInterface::SUBSCRIPTION_STATUS => $status->getSubscriptionStatus(),
                    OptInStatusInterface::SUBSCRIPTION_STATUS_LABEL => $status->getSubscriptionStatusLabel(),
                ];
            }

            $serializedData = $this->serializer->serialize($dataToCache);
            $lifetime = $this->config->getCacheLifetime();

            $this->cache->save(
                $serializedData,
                $cacheKey,
                [self::CACHE_TAG],
                $lifetime
            );

            $this->logger->debug('Opt-in status saved to cache', [
                'cache_key' => $cacheKey,
                'email_count' => count($statuses),
                'lifetime' => $lifetime
            ]);
        } catch (\Exception $e) {
            $this->logger->warning('Failed to save opt-in status to cache', [
                'exception' => $e->getMessage(),
                'cache_key' => $cacheKey
            ]);
            // Continue without caching rather than failing
        }
    }
}
