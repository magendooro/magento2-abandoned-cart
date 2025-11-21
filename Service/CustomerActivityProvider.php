<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Service;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory as OrderCollectionFactory;
use Magendoo\AbandonedCart\Api\ConfigInterface;
use Magendoo\AbandonedCart\Api\Data\CustomerActivityInterface;
use Magendoo\AbandonedCart\Api\Data\CustomerActivityInterfaceFactory;
use Psr\Log\LoggerInterface;

/**
 * Customer Activity Provider
 *
 * Batch loads customer activity data (last login, order history) to prevent N+1 queries.
 * Uses dual-layer caching strategy: in-memory cache for current request + Magento cache
 * for cross-request persistence.
 *
 * Performance targets:
 * - Batch load 100 customers in < 100ms
 * - Cache hit ratio > 80%
 * - Zero N+1 queries
 */
class CustomerActivityProvider
{
    /**
     * Cache key prefix for batch customer activity data
     */
    private const CACHE_KEY_PREFIX = 'abandoned_cart_activity_batch_';

    /**
     * Cache tag for customer activity data
     */
    private const CACHE_TAG = 'abandoned_cart_activity';

    /**
     * In-memory cache for current request
     *
     * @var array<int, CustomerActivityInterface>
     */
    private array $memoryCache = [];

    /**
     * @param ResourceConnection $resourceConnection
     * @param OrderCollectionFactory $orderCollectionFactory
     * @param CustomerActivityInterfaceFactory $activityFactory
     * @param CacheInterface $cache
     * @param SerializerInterface $serializer
     * @param ConfigInterface $config
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly OrderCollectionFactory $orderCollectionFactory,
        private readonly CustomerActivityInterfaceFactory $activityFactory,
        private readonly CacheInterface $cache,
        private readonly SerializerInterface $serializer,
        private readonly ConfigInterface $config,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Batch load customer activity data for multiple customers
     *
     * Prevents N+1 queries by loading all customer activity data in 2 queries:
     * 1. customer_log table for last_login_at
     * 2. sales_order table for order counts and last order date
     *
     * @param array<int> $customerIds Array of customer IDs
     * @return array<int, CustomerActivityInterface> Indexed by customer_id
     * @throws LocalizedException
     */
    public function getBatch(array $customerIds): array
    {
        if (empty($customerIds)) {
            return [];
        }

        // Remove duplicates and ensure integers
        $customerIds = array_unique(array_map('intval', $customerIds));

        // Filter out already cached IDs
        $uncachedIds = array_filter($customerIds, fn($id) => !isset($this->memoryCache[$id]));

        if (!empty($uncachedIds)) {
            try {
                // Check Magento cache first
                $cacheKey = $this->getCacheKey($uncachedIds);
                $cachedData = $this->loadFromCache($cacheKey);

                if ($cachedData !== null) {
                    $this->memoryCache = array_merge($this->memoryCache, $cachedData);
                    $uncachedIds = array_filter($uncachedIds, fn($id) => !isset($this->memoryCache[$id]));
                }

                // Load remaining uncached data from database
                if (!empty($uncachedIds)) {
                    $activities = $this->loadFromDatabase($uncachedIds);

                    // Store in both caches
                    foreach ($activities as $customerId => $activity) {
                        $this->memoryCache[$customerId] = $activity;
                    }

                    $this->saveToCache($cacheKey, $activities);
                }
            } catch (\Exception $e) {
                $this->logger->error('Failed to batch load customer activity', [
                    'exception' => $e->getMessage(),
                    'customer_ids' => $customerIds,
                    'trace' => $e->getTraceAsString()
                ]);

                throw new LocalizedException(
                    __('Unable to load customer activity data. Please try again.')
                );
            }
        }

        // Return only requested IDs (some may not exist in database)
        return array_filter(
            $this->memoryCache,
            fn($key) => in_array($key, $customerIds, true),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * Get customer activity for a single customer
     *
     * Uses getBatch internally to maintain consistency and leverage caching.
     *
     * @param int $customerId Customer ID
     * @return CustomerActivityInterface|null Null if customer has no activity
     * @throws LocalizedException
     */
    public function get(int $customerId): ?CustomerActivityInterface
    {
        $activities = $this->getBatch([$customerId]);
        return $activities[$customerId] ?? null;
    }

    /**
     * Clear all caches (memory and Magento cache)
     *
     * Should be called when customer activity changes (login, order placed)
     *
     * @return void
     */
    public function clearCache(): void
    {
        $this->memoryCache = [];
        $this->cache->clean([self::CACHE_TAG]);

        $this->logger->debug('Customer activity cache cleared');
    }

    /**
     * Load customer activity from database
     *
     * Executes 2 batch queries:
     * 1. Load last login timestamps from customer_log
     * 2. Load order statistics from sales_order
     *
     * @param array<int> $customerIds Customer IDs to load
     * @return array<int, CustomerActivityInterface> Indexed by customer_id
     */
    private function loadFromDatabase(array $customerIds): array
    {
        $activities = [];

        // Initialize activity objects for all requested customers
        foreach ($customerIds as $customerId) {
            $activities[$customerId] = $this->activityFactory->create([
                'data' => [
                    CustomerActivityInterface::LAST_LOGIN_AT => null,
                    CustomerActivityInterface::LAST_ORDER_AT => null,
                    CustomerActivityInterface::TOTAL_ORDERS => 0,
                ]
            ]);
        }

        // Batch load last login data from customer_log table
        $this->loadLoginData($customerIds, $activities);

        // Batch load order statistics from sales_order table
        $this->loadOrderData($customerIds, $activities);

        $this->logger->debug('Customer activity loaded from database', [
            'customer_count' => count($customerIds),
            'batch_size' => $this->config->getBatchSize()
        ]);

        return $activities;
    }

    /**
     * Load last login timestamps for customers
     *
     * @param array<int> $customerIds Customer IDs
     * @param array<int, CustomerActivityInterface> $activities Activity objects to populate
     * @return void
     */
    private function loadLoginData(array $customerIds, array &$activities): void
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $tableName = $this->resourceConnection->getTableName('customer_log');

            $select = $connection->select()
                ->from($tableName, ['customer_id', 'last_login_at'])
                ->where('customer_id IN (?)', $customerIds);

            $logData = $connection->fetchAll($select);

            foreach ($logData as $row) {
                $customerId = (int)$row['customer_id'];
                $lastLoginAt = $row['last_login_at'];

                if (isset($activities[$customerId]) && $lastLoginAt) {
                    $activities[$customerId]->setLastLoginAt(
                        date('c', strtotime($lastLoginAt))
                    );
                }
            }
        } catch (\Exception $e) {
            $this->logger->warning('Failed to load customer login data', [
                'exception' => $e->getMessage(),
                'customer_ids' => $customerIds
            ]);
            // Continue without login data rather than failing completely
        }
    }

    /**
     * Load order statistics for customers
     *
     * Loads:
     * - total_orders: Count of completed orders
     * - last_order_at: Timestamp of most recent order
     *
     * @param array<int> $customerIds Customer IDs
     * @param array<int, CustomerActivityInterface> $activities Activity objects to populate
     * @return void
     */
    private function loadOrderData(array $customerIds, array &$activities): void
    {
        try {
            $orderCollection = $this->orderCollectionFactory->create();
            $orderCollection->addFieldToFilter('customer_id', ['in' => $customerIds]);
            $orderCollection->addFieldToFilter('state', ['in' => ['complete', 'processing', 'closed']]);

            // Group by customer and get order statistics
            $orderCollection->getSelect()
                ->reset(\Magento\Framework\DB\Select::COLUMNS)
                ->columns([
                    'customer_id',
                    'total_orders' => new Expression('COUNT(*)'),
                    'last_order_at' => new Expression('MAX(created_at)')
                ])
                ->group('customer_id');

            foreach ($orderCollection as $orderData) {
                $customerId = (int)$orderData->getCustomerId();
                $totalOrders = (int)$orderData->getData('total_orders');
                $lastOrderAt = $orderData->getData('last_order_at');

                if (isset($activities[$customerId])) {
                    $activities[$customerId]->setTotalOrders($totalOrders);

                    if ($lastOrderAt) {
                        $activities[$customerId]->setLastOrderAt(
                            date('c', strtotime($lastOrderAt))
                        );
                    }
                }
            }
        } catch (\Exception $e) {
            $this->logger->warning('Failed to load customer order data', [
                'exception' => $e->getMessage(),
                'customer_ids' => $customerIds
            ]);
            // Continue without order data rather than failing completely
        }
    }

    /**
     * Generate cache key for a set of customer IDs
     *
     * @param array<int> $customerIds Customer IDs
     * @return string Cache key
     */
    private function getCacheKey(array $customerIds): string
    {
        sort($customerIds);
        return self::CACHE_KEY_PREFIX . hash('sha256', implode('_', $customerIds));
    }

    /**
     * Load customer activity data from Magento cache
     *
     * @param string $cacheKey Cache key
     * @return array<int, CustomerActivityInterface>|null Null if cache miss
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
            $activities = [];

            foreach ($unserializedData as $customerId => $data) {
                $activities[$customerId] = $this->activityFactory->create(['data' => $data]);
            }

            $this->logger->debug('Customer activity loaded from cache', [
                'cache_key' => $cacheKey,
                'customer_count' => count($activities)
            ]);

            return $activities;
        } catch (\Exception $e) {
            $this->logger->warning('Failed to load from cache', [
                'exception' => $e->getMessage(),
                'cache_key' => $cacheKey
            ]);

            return null;
        }
    }

    /**
     * Save customer activity data to Magento cache
     *
     * @param string $cacheKey Cache key
     * @param array<int, CustomerActivityInterface> $activities Activity data
     * @return void
     */
    private function saveToCache(string $cacheKey, array $activities): void
    {
        if (!$this->config->isCacheEnabled() || empty($activities)) {
            return;
        }

        try {
            $dataToCache = [];

            foreach ($activities as $customerId => $activity) {
                $dataToCache[$customerId] = [
                    CustomerActivityInterface::LAST_LOGIN_AT => $activity->getLastLoginAt(),
                    CustomerActivityInterface::LAST_ORDER_AT => $activity->getLastOrderAt(),
                    CustomerActivityInterface::TOTAL_ORDERS => $activity->getTotalOrders(),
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

            $this->logger->debug('Customer activity saved to cache', [
                'cache_key' => $cacheKey,
                'customer_count' => count($activities),
                'lifetime' => $lifetime
            ]);
        } catch (\Exception $e) {
            $this->logger->warning('Failed to save to cache', [
                'exception' => $e->getMessage(),
                'cache_key' => $cacheKey
            ]);
            // Continue without caching rather than failing
        }
    }
}
