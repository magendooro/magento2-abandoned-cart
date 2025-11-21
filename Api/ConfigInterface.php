<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Api;

/**
 * Configuration interface for Abandoned Cart module
 *
 * Provides access to all module configuration settings with store scope support.
 * All methods accept optional store ID parameter for multi-store environments.
 *
 * @api
 */
interface ConfigInterface
{
    /**
     * Check if abandoned cart module is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool;

    /**
     * Check if REST API is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isRestApiEnabled(?int $storeId = null): bool;

    /**
     * Check if GraphQL API is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isGraphqlApiEnabled(?int $storeId = null): bool;

    /**
     * Get default page size for API responses
     *
     * @param int|null $storeId
     * @return int
     */
    public function getDefaultPageSize(?int $storeId = null): int;

    /**
     * Get maximum allowed page size for API responses
     *
     * @param int|null $storeId
     * @return int
     */
    public function getMaxPageSize(?int $storeId = null): int;

    /**
     * Get abandonment threshold in hours
     *
     * Carts are considered abandoned after this many hours of inactivity.
     *
     * @param int|null $storeId
     * @return int
     */
    public function getAbandonmentThresholdHours(?int $storeId = null): int;

    /**
     * Check if guest carts should be included in results
     *
     * @param int|null $storeId
     * @return bool
     */
    public function includeGuestCarts(?int $storeId = null): bool;

    /**
     * Get minimum cart value to be considered abandoned
     *
     * Carts with grand total below this value are excluded.
     *
     * @param int|null $storeId
     * @return float
     */
    public function getMinCartValue(?int $storeId = null): float;

    /**
     * Get maximum cart age in days
     *
     * Carts older than this are excluded from results (data retention policy).
     *
     * @param int|null $storeId
     * @return int
     */
    public function getMaxCartAgeDays(?int $storeId = null): int;

    /**
     * Check if caching is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isCacheEnabled(?int $storeId = null): bool;

    /**
     * Get cache lifetime in seconds
     *
     * @param int|null $storeId
     * @return int
     */
    public function getCacheLifetime(?int $storeId = null): int;

    /**
     * Get metadata cache lifetime in seconds
     *
     * Metadata typically has longer cache lifetime than cart data.
     *
     * @param int|null $storeId
     * @return int
     */
    public function getMetadataCacheLifetime(?int $storeId = null): int;

    /**
     * Check if batch loading is enabled
     *
     * Batch loading prevents N+1 queries when loading related data.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isBatchLoadingEnabled(?int $storeId = null): bool;

    /**
     * Get batch size for batch loading operations
     *
     * @param int|null $storeId
     * @return int
     */
    public function getBatchSize(?int $storeId = null): int;

    /**
     * Check if customer opt-out should be respected
     *
     * When enabled, customers who opted out of marketing are excluded.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function shouldRespectOptOut(?int $storeId = null): bool;

    /**
     * Check if PII (Personally Identifiable Information) should be included
     *
     * When disabled, sensitive data like emails and names are excluded.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function shouldIncludePII(?int $storeId = null): bool;

    /**
     * Check if guest emails should be anonymized
     *
     * When enabled, guest email addresses are partially masked.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function shouldAnonymizeGuestEmails(?int $storeId = null): bool;

    /**
     * Get data retention period in days
     *
     * Cart data older than this is excluded from API responses.
     *
     * @param int|null $storeId
     * @return int
     */
    public function getDataRetentionDays(?int $storeId = null): int;

    /**
     * Check if logging is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isLoggingEnabled(?int $storeId = null): bool;

    /**
     * Get log level
     *
     * Returns one of: debug, info, notice, warning, error, critical, alert, emergency
     *
     * @param int|null $storeId
     * @return string
     */
    public function getLogLevel(?int $storeId = null): string;
}
