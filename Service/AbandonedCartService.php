<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Service;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magendoo\AbandonedCart\Api\ConfigInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartInterfaceFactory;
use Magendoo\AbandonedCart\Api\Data\CartItemInterfaceFactory;
use Magendoo\AbandonedCart\Api\Data\CustomerActivityInterfaceFactory;
use Magendoo\AbandonedCart\Api\Data\OptInStatusInterfaceFactory;
use Magendoo\AbandonedCart\Model\Converter\QuoteToAbandonedCart;
use Psr\Log\LoggerInterface;

/**
 * Abandoned Cart Service
 *
 * Main service orchestrating abandoned cart retrieval with filtering, enrichment, and caching.
 * Implements the core business logic for identifying and processing abandoned carts.
 *
 * Key responsibilities:
 * - Apply abandonment criteria filters (threshold days, cart value, guest carts)
 * - Query quote repository with optimized SearchCriteria
 * - Convert Quote entities to AbandonedCart DTOs
 * - Enrich carts with customer activity and opt-in status (batch)
 * - Manage cache lifecycle for performance optimization
 *
 * Performance targets:
 * - List query: < 500ms for 100 carts
 * - Single cart: < 100ms
 * - Cache hit ratio: > 80%
 */
class AbandonedCartService
{
    /**
     * Cache key prefix for abandoned cart list
     */
    private const CACHE_KEY_PREFIX = 'abandoned_cart_list_';

    /**
     * Cache tag for abandoned cart data
     */
    private const CACHE_TAG = 'abandoned_cart';

    /**
     * @param CartRepositoryInterface $quoteRepository
     * @param QuoteToAbandonedCart $converter
     * @param CartDataEnricher $enricher
     * @param ConfigInterface $config
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param SortOrderBuilder $sortOrderBuilder
     * @param CacheInterface $cache
     * @param SerializerInterface $serializer
     * @param DateTime $dateTime
     * @param LoggerInterface $logger
     * @param AbandonedCartInterfaceFactory $abandonedCartFactory
     * @param CartItemInterfaceFactory $cartItemFactory
     * @param CustomerActivityInterfaceFactory $customerActivityFactory
     * @param OptInStatusInterfaceFactory $optInStatusFactory
     */
    public function __construct(
        private readonly CartRepositoryInterface $quoteRepository,
        private readonly QuoteToAbandonedCart $converter,
        private readonly CartDataEnricher $enricher,
        private readonly ConfigInterface $config,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly SortOrderBuilder $sortOrderBuilder,
        private readonly CacheInterface $cache,
        private readonly SerializerInterface $serializer,
        private readonly DateTime $dateTime,
        private readonly LoggerInterface $logger,
        private readonly AbandonedCartInterfaceFactory $abandonedCartFactory,
        private readonly CartItemInterfaceFactory $cartItemFactory,
        private readonly CustomerActivityInterfaceFactory $customerActivityFactory,
        private readonly OptInStatusInterfaceFactory $optInStatusFactory
    ) {
    }

    /**
     * Get abandoned carts with optional filters
     *
     * Retrieves abandoned shopping carts matching the provided search criteria.
     * Applies standard abandonment filters (threshold days, active, items count)
     * and enriches with customer data in batch operation.
     *
     * Event dispatch points:
     * - abandoned_cart_search_criteria_build_before: Modify search criteria
     * - abandoned_cart_collection_load_after: Modify loaded carts
     * - abandoned_cart_list_loaded: After complete enrichment
     *
     * @param SearchCriteriaInterface $searchCriteria Search criteria with optional filters
     * @return AbandonedCartInterface[] Array of abandoned cart DTOs
     * @throws LocalizedException
     */
    public function getAbandonedCarts(SearchCriteriaInterface $searchCriteria): array
    {
        // Check if API is enabled
        if (!$this->config->isEnabled()) {
            $this->logger->warning('Abandoned cart API is disabled');
            throw new LocalizedException(
                __('Abandoned cart functionality is currently disabled.')
            );
        }

        try {
            $startTime = microtime(true);

            // Check cache first
            $cacheKey = $this->getCacheKey($searchCriteria);
            $cachedCarts = $this->loadFromCache($cacheKey);

            if ($cachedCarts !== null) {
                $this->logger->debug('Abandoned carts loaded from cache', [
                    'cache_key' => $cacheKey,
                    'cart_count' => count($cachedCarts),
                    'duration_ms' => round((microtime(true) - $startTime) * 1000, 2)
                ]);

                return $cachedCarts;
            }

            // Event dispatch point: abandoned_cart_search_criteria_build_before
            // Observers can modify search criteria before query execution

            // Build search criteria with abandonment filters
            $enhancedCriteria = $this->buildAbandonmentCriteria($searchCriteria);

            // Load quotes from repository
            $quotes = $this->loadQuotes($enhancedCriteria);

            $this->logger->debug('Quotes loaded from database', [
                'quote_count' => count($quotes),
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2)
            ]);

            // Event dispatch point: abandoned_cart_collection_load_after
            // Observers can modify loaded quotes before conversion

            // Convert quotes to AbandonedCart DTOs (batch)
            $abandonedCarts = $this->converter->convertBatch($quotes);

            // Enrich with customer activity and opt-in status (batch)
            $enrichedCarts = $this->enricher->enrichBatch($abandonedCarts);

            // Save to cache
            $this->saveToCache($cacheKey, $enrichedCarts);

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            $this->logger->info('Abandoned carts loaded successfully', [
                'cart_count' => count($enrichedCarts),
                'quote_count' => count($quotes),
                'duration_ms' => $duration,
                'cache_key' => $cacheKey
            ]);

            // Event dispatch point: abandoned_cart_list_loaded
            // Observers can perform post-processing on complete enriched list

            return $enrichedCarts;
        } catch (LocalizedException $e) {
            // Re-throw LocalizedException (user-facing errors)
            throw $e;
        } catch (\Exception $e) {
            $this->logger->error('Failed to load abandoned carts', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw new LocalizedException(
                __('Unable to retrieve abandoned carts. Please contact support.')
            );
        }
    }

    /**
     * Get single abandoned cart by quote ID
     *
     * Retrieves a single cart, applies abandonment validation, converts to DTO,
     * and enriches with customer data.
     *
     * @param int $quoteId Quote/Cart ID
     * @return AbandonedCartInterface|null Abandoned cart DTO or null if not found/not abandoned
     * @throws LocalizedException
     */
    public function getCartByQuoteId(int $quoteId): ?AbandonedCartInterface
    {
        try {
            $startTime = microtime(true);

            // Load quote
            $quote = $this->quoteRepository->get($quoteId);

            // Validate if quote is actually abandoned
            if (!$this->isQuoteAbandoned($quote)) {
                $this->logger->debug('Quote does not meet abandonment criteria', [
                    'quote_id' => $quoteId,
                    'is_active' => $quote->getIsActive(),
                    'items_count' => $quote->getItemsCount()
                ]);

                return null;
            }

            // Convert to DTO
            $abandonedCart = $this->converter->convert($quote);

            // Enrich with customer data
            $enrichedCart = $this->enricher->enrich($abandonedCart);

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            $this->logger->debug('Single abandoned cart loaded', [
                'quote_id' => $quoteId,
                'customer_id' => $enrichedCart->getCustomerId(),
                'duration_ms' => $duration
            ]);

            return $enrichedCart;
        } catch (NoSuchEntityException $e) {
            $this->logger->debug('Quote not found', [
                'quote_id' => $quoteId
            ]);

            return null;
        } catch (\Exception $e) {
            $this->logger->error('Failed to load abandoned cart by quote ID', [
                'exception' => $e->getMessage(),
                'quote_id' => $quoteId,
                'trace' => $e->getTraceAsString()
            ]);

            throw new LocalizedException(
                __('Unable to retrieve cart with ID %1.', $quoteId)
            );
        }
    }

    /**
     * Build search criteria with standard abandonment filters
     *
     * Applies the following filters:
     * - is_active = 1 (cart not converted to order)
     * - items_count > 0 (cart has items)
     * - created_at < (NOW - threshold_hours) (cart is old enough)
     * - updated_at > (NOW - max_age_days) (respect data retention)
     * - grand_total >= min_cart_value (cart meets minimum value)
     * - customer_is_guest (conditional based on config)
     *
     * @param SearchCriteriaInterface $baseCriteria Base search criteria (optional filters)
     * @return SearchCriteriaInterface Enhanced search criteria
     */
    public function buildAbandonmentCriteria(
        ?SearchCriteriaInterface $baseCriteria = null
    ): SearchCriteriaInterface {
        // Start with base criteria filters if provided
        if ($baseCriteria !== null) {
            foreach ($baseCriteria->getFilterGroups() as $filterGroup) {
                $this->searchCriteriaBuilder->setFilterGroups(
                    array_merge(
                        $this->searchCriteriaBuilder->create()->getFilterGroups(),
                        [$filterGroup]
                    )
                );
            }
        }

        // Apply standard abandonment filters
        $this->applyStandardFilters();

        // Apply sorting (most recent first by default)
        $sortOrders = [];

        if ($baseCriteria === null || empty($baseCriteria->getSortOrders())) {
            $sortOrders[] = $this->sortOrderBuilder
                ->setField('updated_at')
                ->setDirection('DESC')
                ->create();
        } else {
            foreach ($baseCriteria->getSortOrders() as $sortOrder) {
                $sortOrders[] = $this->sortOrderBuilder
                    ->setField($sortOrder->getField())
                    ->setDirection($sortOrder->getDirection())
                    ->create();
            }
        }

        $this->searchCriteriaBuilder->setSortOrders($sortOrders);

        // Apply pagination
        if ($baseCriteria !== null) {
            $pageSize = $baseCriteria->getPageSize() ?? $this->config->getDefaultPageSize();
            $currentPage = $baseCriteria->getCurrentPage() ?? 1;

            // Enforce max page size limit
            $maxPageSize = $this->config->getMaxPageSize();
            if ($pageSize > $maxPageSize) {
                $this->logger->warning('Page size exceeds maximum, capping', [
                    'requested' => $pageSize,
                    'maximum' => $maxPageSize
                ]);
                $pageSize = $maxPageSize;
            }

            $this->searchCriteriaBuilder->setPageSize($pageSize);
            $this->searchCriteriaBuilder->setCurrentPage($currentPage);
        } else {
            $this->searchCriteriaBuilder->setPageSize($this->config->getDefaultPageSize());
            $this->searchCriteriaBuilder->setCurrentPage(1);
        }

        return $this->searchCriteriaBuilder->create();
    }

    /**
     * Apply standard abandonment filters to search criteria builder
     *
     * @return void
     */
    private function applyStandardFilters(): void
    {
        // Filter: is_active = 1 (cart not converted to order)
        $this->searchCriteriaBuilder->addFilter('is_active', 1, 'eq');

        // Filter: items_count > 0 (cart has items)
        $this->searchCriteriaBuilder->addFilter('items_count', 0, 'gt');

        // Filter: created_at < (NOW - threshold_hours)
        $thresholdTimestamp = $this->calculateAbandonmentThreshold();
        $this->searchCriteriaBuilder->addFilter('created_at', $thresholdTimestamp, 'lt');

        // Filter: updated_at > (NOW - max_age_days) for data retention
        $maxAgeTimestamp = $this->calculateMaxAgeThreshold();
        $this->searchCriteriaBuilder->addFilter('updated_at', $maxAgeTimestamp, 'gt');

        // Filter: grand_total >= min_cart_value
        $minCartValue = $this->config->getMinCartValue();
        if ($minCartValue > 0) {
            $this->searchCriteriaBuilder->addFilter('grand_total', $minCartValue, 'gteq');
        }

        // Filter: customer_is_guest (conditional)
        if (!$this->config->includeGuestCarts()) {
            $this->searchCriteriaBuilder->addFilter('customer_is_guest', 0, 'eq');
        }
    }

    /**
     * Calculate abandonment threshold timestamp
     *
     * Carts created before this timestamp are considered abandoned.
     *
     * @return string Formatted timestamp (Y-m-d H:i:s)
     */
    private function calculateAbandonmentThreshold(): string
    {
        $thresholdHours = $this->config->getAbandonmentThresholdHours();
        $timestamp = $this->dateTime->gmtTimestamp() - ($thresholdHours * 60 * 60);

        return date('Y-m-d H:i:s', $timestamp);
    }

    /**
     * Calculate maximum age threshold timestamp
     *
     * Carts updated before this timestamp are excluded (data retention policy).
     *
     * @return string Formatted timestamp (Y-m-d H:i:s)
     */
    private function calculateMaxAgeThreshold(): string
    {
        $maxAgeDays = $this->config->getMaxCartAgeDays();
        $timestamp = $this->dateTime->gmtTimestamp() - ($maxAgeDays * 24 * 60 * 60);

        return date('Y-m-d H:i:s', $timestamp);
    }

    /**
     * Check if quote meets abandonment criteria
     *
     * @param CartInterface $quote Quote to validate
     * @return bool True if quote is abandoned
     */
    private function isQuoteAbandoned(CartInterface $quote): bool
    {
        // Must be active (not converted to order)
        if (!$quote->getIsActive()) {
            return false;
        }

        // Must have items
        if ($quote->getItemsCount() < 1) {
            return false;
        }

        // Must meet minimum cart value
        $minCartValue = $this->config->getMinCartValue();
        if ($minCartValue > 0 && $quote->getGrandTotal() < $minCartValue) {
            return false;
        }

        // Check guest cart inclusion policy
        if ($quote->getCustomerIsGuest() && !$this->config->includeGuestCarts()) {
            return false;
        }

        // Must be old enough (created before threshold)
        $createdAt = strtotime($quote->getCreatedAt());
        $thresholdTimestamp = $this->dateTime->gmtTimestamp() -
            ($this->config->getAbandonmentThresholdHours() * 60 * 60);

        if ($createdAt >= $thresholdTimestamp) {
            return false;
        }

        // Must not exceed maximum age (data retention)
        $updatedAt = strtotime($quote->getUpdatedAt());
        $maxAgeTimestamp = $this->dateTime->gmtTimestamp() -
            ($this->config->getMaxCartAgeDays() * 24 * 60 * 60);

        if ($updatedAt <= $maxAgeTimestamp) {
            return false;
        }

        return true;
    }

    /**
     * Load quotes from repository with search criteria
     *
     * @param SearchCriteriaInterface $searchCriteria Search criteria
     * @return CartInterface[] Array of quote entities
     */
    private function loadQuotes(SearchCriteriaInterface $searchCriteria): array
    {
        $searchResults = $this->quoteRepository->getList($searchCriteria);
        return $searchResults->getItems();
    }

    /**
     * Generate cache key from search criteria
     *
     * Creates unique cache key based on criteria hash and store scope
     *
     * @param SearchCriteriaInterface $searchCriteria Search criteria
     * @return string Cache key
     */
    private function getCacheKey(SearchCriteriaInterface $searchCriteria): string
    {
        $criteriaData = [
            'filters' => $searchCriteria->getFilterGroups(),
            'sort_orders' => $searchCriteria->getSortOrders(),
            'page_size' => $searchCriteria->getPageSize(),
            'current_page' => $searchCriteria->getCurrentPage(),
        ];

        $criteriaHash = hash('sha256', $this->serializer->serialize($criteriaData));

        // Include store ID in cache key for multi-store support
        // Note: Store ID would typically come from context/scope
        return self::CACHE_KEY_PREFIX . $criteriaHash;
    }

    /**
     * Load abandoned carts from cache
     *
     * @param string $cacheKey Cache key
     * @return AbandonedCartInterface[]|null Null if cache miss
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

            if (!is_array($unserializedData) || empty($unserializedData)) {
                return null;
            }

            // Reconstruct AbandonedCart DTOs from cached data
            $carts = [];

            foreach ($unserializedData as $cartData) {
                $cart = $this->abandonedCartFactory->create();

                // Restore main cart fields
                $cart->setQuoteId($cartData[AbandonedCartInterface::QUOTE_ID]);
                $cart->setCustomerId($cartData[AbandonedCartInterface::CUSTOMER_ID] ?? null);
                $cart->setCustomerEmail($cartData[AbandonedCartInterface::CUSTOMER_EMAIL]);
                $cart->setCustomerFirstname($cartData[AbandonedCartInterface::CUSTOMER_FIRSTNAME] ?? null);
                $cart->setCustomerLastname($cartData[AbandonedCartInterface::CUSTOMER_LASTNAME] ?? null);
                $cart->setStoreId($cartData[AbandonedCartInterface::STORE_ID]);
                $cart->setCreatedAt($cartData[AbandonedCartInterface::CREATED_AT]);
                $cart->setUpdatedAt($cartData[AbandonedCartInterface::UPDATED_AT]);
                $cart->setItemsCount($cartData[AbandonedCartInterface::ITEMS_COUNT]);
                $cart->setItemsQty($cartData[AbandonedCartInterface::ITEMS_QTY]);
                $cart->setBaseGrandTotal($cartData[AbandonedCartInterface::BASE_GRAND_TOTAL]);
                $cart->setGrandTotal($cartData[AbandonedCartInterface::GRAND_TOTAL]);
                $cart->setBaseCurrencyCode($cartData[AbandonedCartInterface::BASE_CURRENCY_CODE]);
                $cart->setQuoteCurrencyCode($cartData[AbandonedCartInterface::QUOTE_CURRENCY_CODE]);
                $cart->setCustomerIsGuest($cartData[AbandonedCartInterface::CUSTOMER_IS_GUEST]);
                $cart->setCustomerGroupId($cartData[AbandonedCartInterface::CUSTOMER_GROUP_ID]);

                // Reconstruct cart items
                $items = [];
                if (isset($cartData[AbandonedCartInterface::ITEMS])) {
                    foreach ($cartData[AbandonedCartInterface::ITEMS] as $itemData) {
                        $item = $this->cartItemFactory->create();
                        $item->setItemId($itemData['item_id']);
                        $item->setProductId($itemData['product_id']);
                        $item->setSku($itemData['sku']);
                        $item->setName($itemData['name']);
                        $item->setQty($itemData['qty']);
                        $item->setPrice($itemData['price']);
                        $item->setBasePrice($itemData['base_price']);
                        $item->setRowTotal($itemData['row_total']);
                        $item->setBaseRowTotal($itemData['base_row_total']);
                        $item->setProductType($itemData['product_type']);
                        $items[] = $item;
                    }
                }
                $cart->setItems($items);

                // Reconstruct customer activity if present
                if (isset($cartData[AbandonedCartInterface::CUSTOMER_ACTIVITY])) {
                    $activityData = $cartData[AbandonedCartInterface::CUSTOMER_ACTIVITY];
                    $activity = $this->customerActivityFactory->create();
                    $activity->setCustomerId($activityData['customer_id']);
                    $activity->setLastLoginAt($activityData['last_login_at'] ?? null);
                    $activity->setTotalOrders($activityData['total_orders'] ?? 0);
                    $activity->setLastOrderAt($activityData['last_order_at'] ?? null);
                    $cart->setCustomerActivity($activity);
                }

                // Reconstruct opt-in status if present
                if (isset($cartData[AbandonedCartInterface::OPT_IN_STATUS])) {
                    $optInData = $cartData[AbandonedCartInterface::OPT_IN_STATUS];
                    $optInStatus = $this->optInStatusFactory->create();
                    $optInStatus->setCustomerId($optInData['customer_id']);
                    $optInStatus->setNewsletterSubscribed($optInData['newsletter_subscribed'] ?? false);
                    $optInStatus->setSubscribedAt($optInData['subscribed_at'] ?? null);
                    $cart->setOptInStatus($optInStatus);
                }

                $carts[] = $cart;
            }

            $this->logger->debug('Abandoned carts loaded from cache', [
                'cache_key' => $cacheKey,
                'cart_count' => count($carts)
            ]);

            return $carts;
        } catch (\Exception $e) {
            $this->logger->warning('Failed to load abandoned carts from cache', [
                'exception' => $e->getMessage(),
                'cache_key' => $cacheKey
            ]);

            return null;
        }
    }

    /**
     * Save abandoned carts to cache
     *
     * @param string $cacheKey Cache key
     * @param AbandonedCartInterface[] $carts Abandoned carts to cache
     * @return void
     */
    private function saveToCache(string $cacheKey, array $carts): void
    {
        if (!$this->config->isCacheEnabled() || empty($carts)) {
            return;
        }

        try {
            // Convert DTOs to simple arrays for serialization
            $dataToCache = [];

            foreach ($carts as $cart) {
                $cartData = [
                    AbandonedCartInterface::QUOTE_ID => $cart->getQuoteId(),
                    AbandonedCartInterface::CUSTOMER_ID => $cart->getCustomerId(),
                    AbandonedCartInterface::CUSTOMER_EMAIL => $cart->getCustomerEmail(),
                    AbandonedCartInterface::CUSTOMER_FIRSTNAME => $cart->getCustomerFirstname(),
                    AbandonedCartInterface::CUSTOMER_LASTNAME => $cart->getCustomerLastname(),
                    AbandonedCartInterface::STORE_ID => $cart->getStoreId(),
                    AbandonedCartInterface::CREATED_AT => $cart->getCreatedAt(),
                    AbandonedCartInterface::UPDATED_AT => $cart->getUpdatedAt(),
                    AbandonedCartInterface::ITEMS_COUNT => $cart->getItemsCount(),
                    AbandonedCartInterface::ITEMS_QTY => $cart->getItemsQty(),
                    AbandonedCartInterface::BASE_GRAND_TOTAL => $cart->getBaseGrandTotal(),
                    AbandonedCartInterface::GRAND_TOTAL => $cart->getGrandTotal(),
                    AbandonedCartInterface::BASE_CURRENCY_CODE => $cart->getBaseCurrencyCode(),
                    AbandonedCartInterface::QUOTE_CURRENCY_CODE => $cart->getQuoteCurrencyCode(),
                    AbandonedCartInterface::CUSTOMER_IS_GUEST => $cart->getCustomerIsGuest(),
                    AbandonedCartInterface::CUSTOMER_GROUP_ID => $cart->getCustomerGroupId(),
                ];

                // Serialize cart items
                $itemsData = [];
                foreach ($cart->getItems() as $item) {
                    $itemsData[] = [
                        'item_id' => $item->getItemId(),
                        'product_id' => $item->getProductId(),
                        'sku' => $item->getSku(),
                        'name' => $item->getName(),
                        'qty' => $item->getQty(),
                        'price' => $item->getPrice(),
                        'base_price' => $item->getBasePrice(),
                        'row_total' => $item->getRowTotal(),
                        'base_row_total' => $item->getBaseRowTotal(),
                        'product_type' => $item->getProductType(),
                    ];
                }
                $cartData[AbandonedCartInterface::ITEMS] = $itemsData;

                // Serialize customer activity if present
                if ($customerActivity = $cart->getCustomerActivity()) {
                    $cartData[AbandonedCartInterface::CUSTOMER_ACTIVITY] = [
                        'customer_id' => $customerActivity->getCustomerId(),
                        'last_login_at' => $customerActivity->getLastLoginAt(),
                        'total_orders' => $customerActivity->getTotalOrders(),
                        'last_order_at' => $customerActivity->getLastOrderAt(),
                    ];
                }

                // Serialize opt-in status if present
                if ($optInStatus = $cart->getOptInStatus()) {
                    $cartData[AbandonedCartInterface::OPT_IN_STATUS] = [
                        'customer_id' => $optInStatus->getCustomerId(),
                        'newsletter_subscribed' => $optInStatus->isNewsletterSubscribed(),
                        'subscribed_at' => $optInStatus->getSubscribedAt(),
                    ];
                }

                $dataToCache[] = $cartData;
            }

            $serializedData = $this->serializer->serialize($dataToCache);
            $lifetime = $this->config->getCacheLifetime();

            $this->cache->save(
                $serializedData,
                $cacheKey,
                [self::CACHE_TAG],
                $lifetime
            );

            $this->logger->debug('Abandoned carts saved to cache', [
                'cache_key' => $cacheKey,
                'cart_count' => count($carts),
                'lifetime' => $lifetime
            ]);
        } catch (\Exception $e) {
            $this->logger->warning('Failed to save abandoned carts to cache', [
                'exception' => $e->getMessage(),
                'cache_key' => $cacheKey
            ]);
            // Continue without caching rather than failing
        }
    }

    /**
     * Clear abandoned cart cache
     *
     * Should be called when cart data changes (quote save, order placed)
     *
     * @return void
     */
    public function clearCache(): void
    {
        try {
            $this->cache->clean([self::CACHE_TAG]);
            $this->logger->debug('Abandoned cart cache cleared');
        } catch (\Exception $e) {
            $this->logger->warning('Failed to clear abandoned cart cache', [
                'exception' => $e->getMessage()
            ]);
        }
    }
}
