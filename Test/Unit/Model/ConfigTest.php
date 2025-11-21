<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Unit\Model;

use Magendoo\AbandonedCart\Model\Config;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Magendoo\AbandonedCart\Model\Config
 */
class ConfigTest extends TestCase
{
    private Config $config;
    private ScopeConfigInterface|MockObject $scopeConfigMock;

    protected function setUp(): void
    {
        $this->scopeConfigMock = $this->createMock(ScopeConfigInterface::class);
        $this->config = new Config($this->scopeConfigMock);
    }

    public function testIsEnabledReturnsTrueWhenConfigured(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/api/enabled', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(true);

        $this->assertTrue($this->config->isEnabled());
    }

    public function testIsEnabledReturnsFalseWhenDisabled(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/api/enabled', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(false);

        $this->assertFalse($this->config->isEnabled());
    }

    public function testIsEnabledRespectsStoreScope(): void
    {
        $storeId = 2;

        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/api/enabled', ScopeInterface::SCOPE_STORE, $storeId)
            ->willReturn(true);

        $this->assertTrue($this->config->isEnabled($storeId));
    }

    public function testIsRestApiEnabledReturnsTrueWhenBothEnabled(): void
    {
        $this->scopeConfigMock->expects($this->exactly(2))
            ->method('isSetFlag')
            ->willReturnMap([
                ['abandoned_cart/api/enabled', ScopeInterface::SCOPE_STORE, null, true],
                ['abandoned_cart/api/enable_rest', ScopeInterface::SCOPE_STORE, null, true],
            ]);

        $this->assertTrue($this->config->isRestApiEnabled());
    }

    public function testIsRestApiEnabledReturnsFalseWhenApiDisabled(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/api/enabled', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(false);

        $this->assertFalse($this->config->isRestApiEnabled());
    }

    public function testIsRestApiEnabledReturnsFalseWhenRestSpecificallyDisabled(): void
    {
        $this->scopeConfigMock->expects($this->exactly(2))
            ->method('isSetFlag')
            ->willReturnMap([
                ['abandoned_cart/api/enabled', ScopeInterface::SCOPE_STORE, null, true],
                ['abandoned_cart/api/enable_rest', ScopeInterface::SCOPE_STORE, null, false],
            ]);

        $this->assertFalse($this->config->isRestApiEnabled());
    }

    public function testIsGraphqlApiEnabledReturnsTrueWhenBothEnabled(): void
    {
        $this->scopeConfigMock->expects($this->exactly(2))
            ->method('isSetFlag')
            ->willReturnMap([
                ['abandoned_cart/api/enabled', ScopeInterface::SCOPE_STORE, null, true],
                ['abandoned_cart/api/enable_graphql', ScopeInterface::SCOPE_STORE, null, true],
            ]);

        $this->assertTrue($this->config->isGraphqlApiEnabled());
    }

    public function testIsGraphqlApiEnabledReturnsFalseWhenGraphqlDisabled(): void
    {
        $this->scopeConfigMock->expects($this->exactly(2))
            ->method('isSetFlag')
            ->willReturnMap([
                ['abandoned_cart/api/enabled', ScopeInterface::SCOPE_STORE, null, true],
                ['abandoned_cart/api/enable_graphql', ScopeInterface::SCOPE_STORE, null, false],
            ]);

        $this->assertFalse($this->config->isGraphqlApiEnabled());
    }

    /**
     * @dataProvider pageSizeProvider
     */
    public function testGetDefaultPageSizeReturnsInteger($configValue, int $expected): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/api/default_page_size', ScopeInterface::SCOPE_STORE, null)
            ->willReturn($configValue);

        $this->assertSame($expected, $this->config->getDefaultPageSize());
    }

    public function pageSizeProvider(): array
    {
        return [
            'string_50' => ['50', 50],
            'int_100' => [100, 100],
            'zero' => [0, 0],
            'null' => [null, 0],
            'empty_string' => ['', 0],
        ];
    }

    /**
     * @dataProvider maxPageSizeProvider
     */
    public function testGetMaxPageSizeReturnsInteger($configValue, int $expected): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/api/max_page_size', ScopeInterface::SCOPE_STORE, null)
            ->willReturn($configValue);

        $this->assertSame($expected, $this->config->getMaxPageSize());
    }

    public function maxPageSizeProvider(): array
    {
        return [
            'string_200' => ['200', 200],
            'int_500' => [500, 500],
            'large_number' => [10000, 10000],
        ];
    }

    public function testGetAbandonmentThresholdHoursReturnsInteger(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/criteria/threshold_hours', ScopeInterface::SCOPE_STORE, null)
            ->willReturn('48');

        $this->assertSame(48, $this->config->getAbandonmentThresholdHours());
    }

    public function testIncludeGuestCartsReturnsBooleanTrue(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/criteria/include_guest_carts', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(true);

        $this->assertTrue($this->config->includeGuestCarts());
    }

    public function testIncludeGuestCartsReturnsBooleanFalse(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/criteria/include_guest_carts', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(false);

        $this->assertFalse($this->config->includeGuestCarts());
    }

    /**
     * @dataProvider minCartValueProvider
     */
    public function testGetMinCartValueReturnsFloat($configValue, float $expected): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/criteria/min_cart_value', ScopeInterface::SCOPE_STORE, null)
            ->willReturn($configValue);

        $this->assertSame($expected, $this->config->getMinCartValue());
    }

    public function minCartValueProvider(): array
    {
        return [
            'string_decimal' => ['25.50', 25.50],
            'float' => [99.99, 99.99],
            'integer' => [100, 100.0],
            'zero' => [0, 0.0],
            'null' => [null, 0.0],
        ];
    }

    public function testGetMaxCartAgeDaysReturnsInteger(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/criteria/max_cart_age_days', ScopeInterface::SCOPE_STORE, null)
            ->willReturn('30');

        $this->assertSame(30, $this->config->getMaxCartAgeDays());
    }

    public function testIsCacheEnabledReturnsTrue(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/performance/cache_enabled', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(true);

        $this->assertTrue($this->config->isCacheEnabled());
    }

    public function testIsCacheEnabledReturnsFalse(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/performance/cache_enabled', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(false);

        $this->assertFalse($this->config->isCacheEnabled());
    }

    public function testGetCacheLifetimeReturnsInteger(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/performance/cache_lifetime', ScopeInterface::SCOPE_STORE, null)
            ->willReturn('3600');

        $this->assertSame(3600, $this->config->getCacheLifetime());
    }

    public function testGetMetadataCacheLifetimeReturnsInteger(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/performance/metadata_cache_lifetime', ScopeInterface::SCOPE_STORE, null)
            ->willReturn('7200');

        $this->assertSame(7200, $this->config->getMetadataCacheLifetime());
    }

    public function testIsBatchLoadingEnabledReturnsTrue(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/performance/batch_load_enabled', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(true);

        $this->assertTrue($this->config->isBatchLoadingEnabled());
    }

    public function testGetBatchSizeReturnsInteger(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/performance/batch_size', ScopeInterface::SCOPE_STORE, null)
            ->willReturn('100');

        $this->assertSame(100, $this->config->getBatchSize());
    }

    public function testShouldRespectOptOutReturnsTrue(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/privacy/respect_opt_out', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(true);

        $this->assertTrue($this->config->shouldRespectOptOut());
    }

    public function testShouldRespectOptOutReturnsFalse(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/privacy/respect_opt_out', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(false);

        $this->assertFalse($this->config->shouldRespectOptOut());
    }

    public function testShouldIncludePIIReturnsTrue(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/privacy/include_pii', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(true);

        $this->assertTrue($this->config->shouldIncludePII());
    }

    public function testShouldIncludePIIReturnsFalse(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/privacy/include_pii', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(false);

        $this->assertFalse($this->config->shouldIncludePII());
    }

    public function testShouldAnonymizeGuestEmailsReturnsTrue(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/privacy/anonymize_guest_emails', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(true);

        $this->assertTrue($this->config->shouldAnonymizeGuestEmails());
    }

    public function testGetDataRetentionDaysReturnsInteger(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/privacy/data_retention_days', ScopeInterface::SCOPE_STORE, null)
            ->willReturn('90');

        $this->assertSame(90, $this->config->getDataRetentionDays());
    }

    public function testIsLoggingEnabledReturnsTrue(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/logging/enabled', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(true);

        $this->assertTrue($this->config->isLoggingEnabled());
    }

    public function testIsLoggingEnabledReturnsFalse(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('isSetFlag')
            ->with('abandoned_cart/logging/enabled', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(false);

        $this->assertFalse($this->config->isLoggingEnabled());
    }

    public function testGetLogLevelReturnsString(): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/logging/log_level', ScopeInterface::SCOPE_STORE, null)
            ->willReturn('debug');

        $this->assertSame('debug', $this->config->getLogLevel());
    }

    /**
     * @dataProvider logLevelProvider
     */
    public function testGetLogLevelReturnsValidLevels($configValue, string $expected): void
    {
        $this->scopeConfigMock->expects($this->once())
            ->method('getValue')
            ->with('abandoned_cart/logging/log_level', ScopeInterface::SCOPE_STORE, null)
            ->willReturn($configValue);

        $this->assertSame($expected, $this->config->getLogLevel());
    }

    public function logLevelProvider(): array
    {
        return [
            'debug' => ['debug', 'debug'],
            'info' => ['info', 'info'],
            'warning' => ['warning', 'warning'],
            'error' => ['error', 'error'],
            'critical' => ['critical', 'critical'],
            'null' => [null, ''],
        ];
    }

    public function testMultipleCallsToSameMethodUseSameConfig(): void
    {
        $this->scopeConfigMock->expects($this->exactly(2))
            ->method('isSetFlag')
            ->with('abandoned_cart/api/enabled', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(true);

        $this->assertTrue($this->config->isEnabled());
        $this->assertTrue($this->config->isEnabled());
    }

    public function testConfigRespectsDifferentStoreIds(): void
    {
        $this->scopeConfigMock->expects($this->exactly(2))
            ->method('isSetFlag')
            ->willReturnMap([
                ['abandoned_cart/api/enabled', ScopeInterface::SCOPE_STORE, 1, true],
                ['abandoned_cart/api/enabled', ScopeInterface::SCOPE_STORE, 2, false],
            ]);

        $this->assertTrue($this->config->isEnabled(1));
        $this->assertFalse($this->config->isEnabled(2));
    }
}
