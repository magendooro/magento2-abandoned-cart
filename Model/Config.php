<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Model;

use Magendoo\AbandonedCart\Api\ConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Configuration implementation for Abandoned Cart module
 *
 * Reads configuration values from core_config_data table using ScopeConfigInterface.
 * All values are scoped to store level for multi-store support.
 */
class Config implements ConfigInterface
{
    /**
     * Configuration XML path constants
     */
    private const XML_PATH_ENABLED = 'abandoned_cart/api/enabled';
    private const XML_PATH_REST_API_ENABLED = 'abandoned_cart/api/enable_rest';
    private const XML_PATH_GRAPHQL_API_ENABLED = 'abandoned_cart/api/enable_graphql';
    private const XML_PATH_DEFAULT_PAGE_SIZE = 'abandoned_cart/api/default_page_size';
    private const XML_PATH_MAX_PAGE_SIZE = 'abandoned_cart/api/max_page_size';
    private const XML_PATH_THRESHOLD_HOURS = 'abandoned_cart/criteria/threshold_hours';
    private const XML_PATH_INCLUDE_GUEST_CARTS = 'abandoned_cart/criteria/include_guest_carts';
    private const XML_PATH_MIN_CART_VALUE = 'abandoned_cart/criteria/min_cart_value';
    private const XML_PATH_MAX_CART_AGE_DAYS = 'abandoned_cart/criteria/max_cart_age_days';
    private const XML_PATH_CACHE_ENABLED = 'abandoned_cart/performance/cache_enabled';
    private const XML_PATH_CACHE_LIFETIME = 'abandoned_cart/performance/cache_lifetime';
    private const XML_PATH_METADATA_CACHE_LIFETIME = 'abandoned_cart/performance/metadata_cache_lifetime';
    private const XML_PATH_BATCH_LOAD_ENABLED = 'abandoned_cart/performance/batch_load_enabled';
    private const XML_PATH_BATCH_SIZE = 'abandoned_cart/performance/batch_size';
    private const XML_PATH_RESPECT_OPT_OUT = 'abandoned_cart/privacy/respect_opt_out';
    private const XML_PATH_INCLUDE_PII = 'abandoned_cart/privacy/include_pii';
    private const XML_PATH_ANONYMIZE_GUEST_EMAILS = 'abandoned_cart/privacy/anonymize_guest_emails';
    private const XML_PATH_DATA_RETENTION_DAYS = 'abandoned_cart/privacy/data_retention_days';
    private const XML_PATH_LOGGING_ENABLED = 'abandoned_cart/logging/enabled';
    private const XML_PATH_LOG_LEVEL = 'abandoned_cart/logging/log_level';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * @inheritdoc
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function isRestApiEnabled(?int $storeId = null): bool
    {
        return $this->isEnabled($storeId)
            && $this->scopeConfig->isSetFlag(
                self::XML_PATH_REST_API_ENABLED,
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
    }

    /**
     * @inheritdoc
     */
    public function isGraphqlApiEnabled(?int $storeId = null): bool
    {
        return $this->isEnabled($storeId)
            && $this->scopeConfig->isSetFlag(
                self::XML_PATH_GRAPHQL_API_ENABLED,
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
    }

    /**
     * @inheritdoc
     */
    public function getDefaultPageSize(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(
            self::XML_PATH_DEFAULT_PAGE_SIZE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function getMaxPageSize(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(
            self::XML_PATH_MAX_PAGE_SIZE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function getAbandonmentThresholdHours(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(
            self::XML_PATH_THRESHOLD_HOURS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function includeGuestCarts(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_INCLUDE_GUEST_CARTS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function getMinCartValue(?int $storeId = null): float
    {
        return (float) $this->scopeConfig->getValue(
            self::XML_PATH_MIN_CART_VALUE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function getMaxCartAgeDays(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(
            self::XML_PATH_MAX_CART_AGE_DAYS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function isCacheEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_CACHE_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function getCacheLifetime(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(
            self::XML_PATH_CACHE_LIFETIME,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function getMetadataCacheLifetime(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(
            self::XML_PATH_METADATA_CACHE_LIFETIME,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function isBatchLoadingEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_BATCH_LOAD_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function getBatchSize(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(
            self::XML_PATH_BATCH_SIZE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function shouldRespectOptOut(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_RESPECT_OPT_OUT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function shouldIncludePII(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_INCLUDE_PII,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function shouldAnonymizeGuestEmails(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ANONYMIZE_GUEST_EMAILS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function getDataRetentionDays(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(
            self::XML_PATH_DATA_RETENTION_DAYS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function isLoggingEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_LOGGING_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function getLogLevel(?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue(
            self::XML_PATH_LOG_LEVEL,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
