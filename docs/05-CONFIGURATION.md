# Configuration Specification

## Admin Configuration

### System Configuration Path

**Admin Panel Location**: Stores → Configuration → Sales → Abandoned Cart

**Configuration Scope**: Store View (supports multi-store configuration)

---

## Configuration Structure

### system.xml

**Location**: `etc/adminhtml/system.xml`

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:module:Magento_Config:etc/system_file.xsd">
    <system>
        <section id="abandoned_cart" translate="label" sortOrder="300" showInDefault="1" showInWebsite="1" showInStore="1">
            <label>Abandoned Cart</label>
            <tab>sales</tab>
            <resource>Vendor_AbandonedCart::config</resource>

            <!-- API Settings -->
            <group id="api" translate="label" sortOrder="10" showInDefault="1" showInWebsite="1" showInStore="1">
                <label>API Settings</label>
                <attribute type="expanded">1</attribute>

                <field id="enabled" translate="label comment" type="select" sortOrder="10"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Enable API</label>
                    <source_model>Magento\Config\Model\Config\Source\Yesno</source_model>
                    <comment><![CDATA[Enable or disable the Abandoned Cart API endpoints.]]></comment>
                </field>

                <field id="default_page_size" translate="label comment" type="text" sortOrder="20"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Default Page Size</label>
                    <validate>required-entry validate-number validate-greater-than-zero validate-digits</validate>
                    <comment><![CDATA[Number of items returned per page if not specified in request. Recommended: 20-100.]]></comment>
                    <depends>
                        <field id="enabled">1</field>
                    </depends>
                </field>

                <field id="max_page_size" translate="label comment" type="text" sortOrder="30"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Maximum Page Size</label>
                    <validate>required-entry validate-number validate-greater-than-zero validate-digits</validate>
                    <comment><![CDATA[Maximum number of items that can be requested per page. Maximum: 1000.]]></comment>
                    <depends>
                        <field id="enabled">1</field>
                    </depends>
                </field>
            </group>

            <!-- Abandonment Criteria -->
            <group id="criteria" translate="label" sortOrder="20" showInDefault="1" showInWebsite="1" showInStore="1">
                <label>Abandonment Criteria</label>
                <attribute type="expanded">1</attribute>

                <field id="threshold_days" translate="label comment" type="text" sortOrder="10"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Abandonment Threshold (Days)</label>
                    <validate>required-entry validate-number validate-greater-than-zero</validate>
                    <comment><![CDATA[Number of days before a cart is considered abandoned. Example: 1 = carts older than 24 hours.]]></comment>
                </field>

                <field id="include_guest_carts" translate="label comment" type="select" sortOrder="20"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Include Guest Carts</label>
                    <source_model>Magento\Config\Model\Config\Source\Yesno</source_model>
                    <comment><![CDATA[Include guest (non-registered) customer carts in API results.]]></comment>
                </field>

                <field id="min_cart_value" translate="label comment" type="text" sortOrder="30"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Minimum Cart Value</label>
                    <validate>validate-number validate-zero-or-greater</validate>
                    <comment><![CDATA[Minimum cart grand total to include in results. Leave 0 for no minimum.]]></comment>
                </field>

                <field id="exclude_customer_groups" translate="label comment" type="multiselect" sortOrder="40"
                       showInDefault="1" showInWebsite="1" showInStore="1">
                    <label>Exclude Customer Groups</label>
                    <source_model>Magento\Customer\Model\Config\Source\Group</source_model>
                    <comment><![CDATA[Customer groups to exclude from abandoned cart results.]]></comment>
                </field>
            </group>

            <!-- Performance & Caching -->
            <group id="performance" translate="label" sortOrder="30" showInDefault="1" showInWebsite="1" showInStore="1">
                <label>Performance & Caching</label>
                <attribute type="expanded">0</attribute>

                <field id="enable_cache" translate="label comment" type="select" sortOrder="10"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Enable Response Caching</label>
                    <source_model>Magento\Config\Model\Config\Source\Yesno</source_model>
                    <comment><![CDATA[Cache API responses to improve performance for repeated queries.]]></comment>
                </field>

                <field id="cache_lifetime" translate="label comment" type="text" sortOrder="20"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Cache Lifetime (seconds)</label>
                    <validate>required-entry validate-number validate-greater-than-zero validate-digits</validate>
                    <comment><![CDATA[How long to cache API responses. Recommended: 3600 (1 hour).]]></comment>
                    <depends>
                        <field id="enable_cache">1</field>
                    </depends>
                </field>

                <field id="metadata_cache_lifetime" translate="label comment" type="text" sortOrder="30"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Metadata Cache Lifetime (seconds)</label>
                    <validate>required-entry validate-number validate-greater-than-zero validate-digits</validate>
                    <comment><![CDATA[How long to cache aggregate metadata. Recommended: 86400 (24 hours).]]></comment>
                    <depends>
                        <field id="enable_cache">1</field>
                    </depends>
                </field>

                <field id="use_async_enrichment" translate="label comment" type="select" sortOrder="40"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Use Async Data Enrichment</label>
                    <source_model>Magento\Config\Model\Config\Source\Yesno</source_model>
                    <comment><![CDATA[Load customer activity and opt-in status asynchronously for better performance. Requires message queue setup.]]></comment>
                </field>
            </group>

            <!-- Privacy & Compliance -->
            <group id="privacy" translate="label" sortOrder="40" showInDefault="1" showInWebsite="1" showInStore="1">
                <label>Privacy & Compliance</label>
                <attribute type="expanded">0</attribute>

                <field id="respect_opt_out" translate="label comment" type="select" sortOrder="10"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Respect Newsletter Opt-Out</label>
                    <source_model>Magento\Config\Model\Config\Source\Yesno</source_model>
                    <comment><![CDATA[Exclude carts from customers who have unsubscribed from newsletters.]]></comment>
                </field>

                <field id="include_pii" translate="label comment" type="select" sortOrder="20"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Include Personal Information</label>
                    <source_model>Magento\Config\Model\Config\Source\Yesno</source_model>
                    <comment><![CDATA[Include customer names and detailed personal information in API responses.]]></comment>
                </field>

                <field id="anonymize_email" translate="label comment" type="select" sortOrder="30"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Anonymize Email Addresses</label>
                    <source_model>Magento\Config\Model\Config\Source\Yesno</source_model>
                    <comment><![CDATA[Return partial email addresses (e.g., c***@example.com) for additional privacy.]]></comment>
                    <depends>
                        <field id="include_pii">1</field>
                    </depends>
                </field>
            </group>

            <!-- Rate Limiting -->
            <group id="rate_limiting" translate="label" sortOrder="50" showInDefault="1" showInWebsite="1" showInStore="1">
                <label>Rate Limiting</label>
                <attribute type="expanded">0</attribute>

                <field id="enable_rate_limiting" translate="label comment" type="select" sortOrder="10"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Enable Rate Limiting</label>
                    <source_model>Magento\Config\Model\Config\Source\Yesno</source_model>
                    <comment><![CDATA[Limit API request rate per token/IP address.]]></comment>
                </field>

                <field id="requests_per_minute" translate="label comment" type="text" sortOrder="20"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Requests Per Minute</label>
                    <validate>required-entry validate-number validate-greater-than-zero validate-digits</validate>
                    <comment><![CDATA[Maximum requests per minute per token. Recommended: 60.]]></comment>
                    <depends>
                        <field id="enable_rate_limiting">1</field>
                    </depends>
                </field>

                <field id="requests_per_hour" translate="label comment" type="text" sortOrder="30"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Requests Per Hour</label>
                    <validate>required-entry validate-number validate-greater-than-zero validate-digits</validate>
                    <comment><![CDATA[Maximum requests per hour per token. Recommended: 1000.]]></comment>
                    <depends>
                        <field id="enable_rate_limiting">1</field>
                    </depends>
                </field>
            </group>

            <!-- Logging -->
            <group id="logging" translate="label" sortOrder="60" showInDefault="1" showInWebsite="1" showInStore="1">
                <label>Logging</label>
                <attribute type="expanded">0</attribute>

                <field id="enable_logging" translate="label comment" type="select" sortOrder="10"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Enable API Logging</label>
                    <source_model>Magento\Config\Model\Config\Source\Yesno</source_model>
                    <comment><![CDATA[Log all API requests to var/log/abandoned_cart.log]]></comment>
                </field>

                <field id="log_level" translate="label comment" type="select" sortOrder="20"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Log Level</label>
                    <source_model>Vendor\AbandonedCart\Model\Config\Source\LogLevel</source_model>
                    <comment><![CDATA[Minimum log level to record.]]></comment>
                    <depends>
                        <field id="enable_logging">1</field>
                    </depends>
                </field>

                <field id="log_request_details" translate="label comment" type="select" sortOrder="30"
                       showInDefault="1" showInWebsite="1" showInStore="1" canRestore="1">
                    <label>Log Request Details</label>
                    <source_model>Magento\Config\Model\Config\Source\Yesno</source_model>
                    <comment><![CDATA[Include full request parameters in logs (may impact performance).]]></comment>
                    <depends>
                        <field id="enable_logging">1</field>
                    </depends>
                </field>
            </group>

        </section>
    </system>
</config>
```

---

## Default Configuration

### config.xml

**Location**: `etc/config.xml`

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:module:Magento_Store:etc/config.xsd">
    <default>
        <abandoned_cart>
            <api>
                <enabled>0</enabled>
                <default_page_size>50</default_page_size>
                <max_page_size>500</max_page_size>
            </api>
            <criteria>
                <threshold_days>1</threshold_days>
                <include_guest_carts>0</include_guest_carts>
                <min_cart_value>0</min_cart_value>
                <exclude_customer_groups></exclude_customer_groups>
            </criteria>
            <performance>
                <enable_cache>1</enable_cache>
                <cache_lifetime>3600</cache_lifetime>
                <metadata_cache_lifetime>86400</metadata_cache_lifetime>
                <use_async_enrichment>0</use_async_enrichment>
            </performance>
            <privacy>
                <respect_opt_out>1</respect_opt_out>
                <include_pii>1</include_pii>
                <anonymize_email>0</anonymize_email>
            </privacy>
            <rate_limiting>
                <enable_rate_limiting>0</enable_rate_limiting>
                <requests_per_minute>60</requests_per_minute>
                <requests_per_hour>1000</requests_per_hour>
            </rate_limiting>
            <logging>
                <enable_logging>0</enable_logging>
                <log_level>INFO</log_level>
                <log_request_details>0</log_request_details>
            </logging>
        </abandoned_cart>
    </default>
</config>
```

---

## Config Interface Implementation

### ConfigInterface

**Location**: `Model/Config.php`

```php
<?php
namespace Vendor\AbandonedCart\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Vendor\AbandonedCart\Api\ConfigInterface;

/**
 * Configuration provider
 */
class Config implements ConfigInterface
{
    private const XML_PATH_API_ENABLED = 'abandoned_cart/api/enabled';
    private const XML_PATH_DEFAULT_PAGE_SIZE = 'abandoned_cart/api/default_page_size';
    private const XML_PATH_MAX_PAGE_SIZE = 'abandoned_cart/api/max_page_size';
    private const XML_PATH_THRESHOLD_DAYS = 'abandoned_cart/criteria/threshold_days';
    private const XML_PATH_INCLUDE_GUEST = 'abandoned_cart/criteria/include_guest_carts';
    private const XML_PATH_MIN_CART_VALUE = 'abandoned_cart/criteria/min_cart_value';
    private const XML_PATH_EXCLUDE_GROUPS = 'abandoned_cart/criteria/exclude_customer_groups';
    private const XML_PATH_ENABLE_CACHE = 'abandoned_cart/performance/enable_cache';
    private const XML_PATH_CACHE_LIFETIME = 'abandoned_cart/performance/cache_lifetime';
    private const XML_PATH_METADATA_CACHE_LIFETIME = 'abandoned_cart/performance/metadata_cache_lifetime';
    private const XML_PATH_RESPECT_OPT_OUT = 'abandoned_cart/privacy/respect_opt_out';
    private const XML_PATH_INCLUDE_PII = 'abandoned_cart/privacy/include_pii';
    private const XML_PATH_ANONYMIZE_EMAIL = 'abandoned_cart/privacy/anonymize_email';

    public function __construct(
        private ScopeConfigInterface $scopeConfig
    ) {}

    /**
     * @inheritdoc
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_API_ENABLED,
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
    public function getAbandonmentThresholdDays(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(
            self::XML_PATH_THRESHOLD_DAYS,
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
            self::XML_PATH_INCLUDE_GUEST,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Get minimum cart value filter
     *
     * @param int|null $storeId
     * @return float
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
     * Get excluded customer group IDs
     *
     * @param int|null $storeId
     * @return array
     */
    public function getExcludedCustomerGroups(?int $storeId = null): array
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH_EXCLUDE_GROUPS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        if (empty($value)) {
            return [];
        }

        return array_map('intval', explode(',', $value));
    }

    /**
     * Check if caching is enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isCacheEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLE_CACHE,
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
     * Get metadata cache lifetime
     *
     * @param int|null $storeId
     * @return int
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
     * Check if should respect newsletter opt-out
     *
     * @param int|null $storeId
     * @return bool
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
     * Check if should include PII
     *
     * @param int|null $storeId
     * @return bool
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
     * Check if should anonymize emails
     *
     * @param int|null $storeId
     * @return bool
     */
    public function shouldAnonymizeEmail(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ANONYMIZE_EMAIL,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
```

---

## Source Models

### LogLevel Source Model

**Location**: `Model/Config/Source/LogLevel.php`

```php
<?php
namespace Vendor\AbandonedCart\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Log level source model
 */
class LogLevel implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'DEBUG', 'label' => __('Debug')],
            ['value' => 'INFO', 'label' => __('Info')],
            ['value' => 'WARNING', 'label' => __('Warning')],
            ['value' => 'ERROR', 'label' => __('Error')],
            ['value' => 'CRITICAL', 'label' => __('Critical')]
        ];
    }
}
```

---

## ACL Configuration

### acl.xml

**Location**: `etc/acl.xml`

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:Acl/etc/acl.xsd">
    <acl>
        <resources>
            <resource id="Magento_Backend::admin">
                <resource id="Magento_Backend::stores">
                    <resource id="Magento_Backend::stores_settings">
                        <resource id="Magento_Config::config">
                            <resource id="Vendor_AbandonedCart::config" title="Abandoned Cart Configuration" sortOrder="100"/>
                        </resource>
                    </resource>
                </resource>
                <resource id="Vendor_AbandonedCart::abandoned_cart" title="Abandoned Cart" sortOrder="200">
                    <resource id="Vendor_AbandonedCart::view" title="View Abandoned Carts" sortOrder="10"/>
                    <resource id="Vendor_AbandonedCart::metadata" title="View Metadata" sortOrder="20"/>
                </resource>
            </resource>
        </resources>
    </acl>
</config>
```

---

## Configuration Validation

### Backend Model for Page Size

**Location**: `Model/Config/Backend/PageSize.php`

```php
<?php
namespace Vendor\AbandonedCart\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

/**
 * Validate page size configuration
 */
class PageSize extends Value
{
    private const MAX_ALLOWED_PAGE_SIZE = 1000;

    /**
     * @inheritdoc
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        $value = (int) $this->getValue();

        if ($value > self::MAX_ALLOWED_PAGE_SIZE) {
            throw new LocalizedException(
                __('Maximum page size cannot exceed %1', self::MAX_ALLOWED_PAGE_SIZE)
            );
        }

        if ($value < 1) {
            throw new LocalizedException(
                __('Page size must be at least 1')
            );
        }

        return parent::beforeSave();
    }
}
```

Add backend model to system.xml:
```xml
<field id="max_page_size" ...>
    ...
    <backend_model>Vendor\AbandonedCart\Model\Config\Backend\PageSize</backend_model>
</field>
```
