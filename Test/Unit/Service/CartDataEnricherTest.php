<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Unit\Service;

use Magendoo\AbandonedCart\Api\ConfigInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartInterface;
use Magendoo\AbandonedCart\Api\Data\CustomerActivityInterface;
use Magendoo\AbandonedCart\Api\Data\OptInStatusInterface;
use Magendoo\AbandonedCart\Service\CartDataEnricher;
use Magendoo\AbandonedCart\Service\CustomerActivityProvider;
use Magendoo\AbandonedCart\Service\OptInStatusProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \Magendoo\AbandonedCart\Service\CartDataEnricher
 */
class CartDataEnricherTest extends TestCase
{
    private CartDataEnricher $enricher;
    private CustomerActivityProvider|MockObject $activityProviderMock;
    private OptInStatusProvider|MockObject $optInProviderMock;
    private ConfigInterface|MockObject $configMock;
    private LoggerInterface|MockObject $loggerMock;

    protected function setUp(): void
    {
        $this->activityProviderMock = $this->createMock(CustomerActivityProvider::class);
        $this->optInProviderMock = $this->createMock(OptInStatusProvider::class);
        $this->configMock = $this->createMock(ConfigInterface::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->enricher = new CartDataEnricher(
            $this->activityProviderMock,
            $this->optInProviderMock,
            $this->configMock,
            $this->loggerMock
        );
    }

    public function testEnrichAddsCustomerActivityToCart(): void
    {
        $customerId = 123;
        $customerEmail = 'test@example.com';

        $cartMock = $this->createMock(AbandonedCartInterface::class);
        $cartMock->method('getQuoteId')->willReturn(1);
        $cartMock->method('getCustomerId')->willReturn($customerId);
        $cartMock->method('getCustomerEmail')->willReturn($customerEmail);
        $cartMock->method('getCustomerIsGuest')->willReturn(false);

        $activityMock = $this->createMock(CustomerActivityInterface::class);
        $activityMock->method('getTotalOrders')->willReturn(5);

        $this->configMock->method('shouldIncludePII')->willReturn(true);

        $this->activityProviderMock->expects($this->once())
            ->method('get')
            ->with($customerId)
            ->willReturn($activityMock);

        $cartMock->expects($this->once())
            ->method('setCustomerActivity')
            ->with($activityMock);

        $optInMock = $this->createMock(OptInStatusInterface::class);
        $this->optInProviderMock->method('get')->willReturn($optInMock);

        $cartMock->expects($this->once())
            ->method('setOptInStatus')
            ->with($optInMock);

        $result = $this->enricher->enrich($cartMock);

        $this->assertSame($cartMock, $result);
    }

    public function testEnrichAddsOptInStatusToCart(): void
    {
        $customerId = 123;
        $customerEmail = 'test@example.com';

        $cartMock = $this->createMock(AbandonedCartInterface::class);
        $cartMock->method('getQuoteId')->willReturn(1);
        $cartMock->method('getCustomerId')->willReturn($customerId);
        $cartMock->method('getCustomerEmail')->willReturn($customerEmail);
        $cartMock->method('getCustomerIsGuest')->willReturn(false);

        $this->configMock->method('shouldIncludePII')->willReturn(true);

        $activityMock = $this->createMock(CustomerActivityInterface::class);
        $this->activityProviderMock->method('get')->willReturn($activityMock);

        $optInMock = $this->createMock(OptInStatusInterface::class);
        $optInMock->method('getNewsletterSubscribed')->willReturn(true);

        $this->optInProviderMock->expects($this->once())
            ->method('get')
            ->with($customerEmail)
            ->willReturn($optInMock);

        $cartMock->expects($this->once())
            ->method('setOptInStatus')
            ->with($optInMock);

        $this->enricher->enrich($cartMock);
    }

    public function testEnrichSkipsGuestCartWhenPIIDisabled(): void
    {
        $cartMock = $this->createMock(AbandonedCartInterface::class);
        $cartMock->method('getQuoteId')->willReturn(1);
        $cartMock->method('getCustomerId')->willReturn(null);
        $cartMock->method('getCustomerIsGuest')->willReturn(true);

        $this->configMock->expects($this->once())
            ->method('shouldIncludePII')
            ->willReturn(false);

        $this->activityProviderMock->expects($this->never())
            ->method('get');

        $this->optInProviderMock->expects($this->never())
            ->method('get');

        $this->loggerMock->expects($this->once())
            ->method('debug')
            ->with(
                'Skipping enrichment for guest cart (PII disabled)',
                $this->arrayHasKey('quote_id')
            );

        $result = $this->enricher->enrich($cartMock);

        $this->assertSame($cartMock, $result);
    }

    public function testEnrichSkipsCustomerActivityWhenNoCustomerId(): void
    {
        $customerEmail = 'guest@example.com';

        $cartMock = $this->createMock(AbandonedCartInterface::class);
        $cartMock->method('getQuoteId')->willReturn(1);
        $cartMock->method('getCustomerId')->willReturn(null);
        $cartMock->method('getCustomerEmail')->willReturn($customerEmail);
        $cartMock->method('getCustomerIsGuest')->willReturn(true);

        $this->configMock->method('shouldIncludePII')->willReturn(true);

        $this->activityProviderMock->expects($this->never())
            ->method('get');

        $optInMock = $this->createMock(OptInStatusInterface::class);
        $this->optInProviderMock->method('get')->willReturn($optInMock);

        // Will be called twice: once for skipping activity, once for opt-in success
        $this->loggerMock->expects($this->exactly(2))
            ->method('debug');

        $this->enricher->enrich($cartMock);
    }

    public function testEnrichSkipsOptInStatusWhenNoEmail(): void
    {
        $customerId = 123;

        $cartMock = $this->createMock(AbandonedCartInterface::class);
        $cartMock->method('getQuoteId')->willReturn(1);
        $cartMock->method('getCustomerId')->willReturn($customerId);
        $cartMock->method('getCustomerEmail')->willReturn('');
        $cartMock->method('getCustomerIsGuest')->willReturn(false);

        $this->configMock->method('shouldIncludePII')->willReturn(true);

        $activityMock = $this->createMock(CustomerActivityInterface::class);
        $this->activityProviderMock->method('get')->willReturn($activityMock);

        $this->optInProviderMock->expects($this->never())
            ->method('get');

        // Will be called twice: once for customer activity success, once for skipping opt-in
        $this->loggerMock->expects($this->exactly(2))
            ->method('debug');

        $this->enricher->enrich($cartMock);
    }

    public function testEnrichContinuesOnActivityProviderException(): void
    {
        $customerId = 123;
        $customerEmail = 'test@example.com';

        $cartMock = $this->createMock(AbandonedCartInterface::class);
        $cartMock->method('getQuoteId')->willReturn(1);
        $cartMock->method('getCustomerId')->willReturn($customerId);
        $cartMock->method('getCustomerEmail')->willReturn($customerEmail);
        $cartMock->method('getCustomerIsGuest')->willReturn(false);

        $this->configMock->method('shouldIncludePII')->willReturn(true);

        $this->activityProviderMock->expects($this->once())
            ->method('get')
            ->willThrowException(new \Exception('Provider error'));

        // Exception is caught by enrichWithCustomerActivity() which logs warning, not error
        $this->loggerMock->expects($this->once())
            ->method('warning')
            ->with(
                'Failed to enrich customer activity',
                $this->arrayHasKey('exception')
            );

        // Should return cart without throwing exception
        $result = $this->enricher->enrich($cartMock);

        $this->assertSame($cartMock, $result);
    }

    public function testEnrichBatchReturnsEmptyArrayForEmptyInput(): void
    {
        $result = $this->enricher->enrichBatch([]);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testEnrichBatchExtractsCustomerIdsCorrectly(): void
    {
        $cart1 = $this->createMock(AbandonedCartInterface::class);
        $cart1->method('getCustomerId')->willReturn(1);
        $cart1->method('getCustomerEmail')->willReturn('user1@example.com');
        $cart1->method('getCustomerIsGuest')->willReturn(false);

        $cart2 = $this->createMock(AbandonedCartInterface::class);
        $cart2->method('getCustomerId')->willReturn(2);
        $cart2->method('getCustomerEmail')->willReturn('user2@example.com');
        $cart2->method('getCustomerIsGuest')->willReturn(false);

        $cart3 = $this->createMock(AbandonedCartInterface::class);
        $cart3->method('getCustomerId')->willReturn(null);
        $cart3->method('getCustomerEmail')->willReturn('guest@example.com');
        $cart3->method('getCustomerIsGuest')->willReturn(true);

        $carts = [$cart1, $cart2, $cart3];

        $this->configMock->method('shouldIncludePII')->willReturn(true);

        $this->activityProviderMock->expects($this->once())
            ->method('getBatch')
            ->with([1, 2])
            ->willReturn([]);

        $this->optInProviderMock->expects($this->once())
            ->method('getBatch')
            ->with(['user1@example.com', 'user2@example.com', 'guest@example.com'])
            ->willReturn([]);

        $this->enricher->enrichBatch($carts);
    }

    public function testEnrichBatchExtractsUniqueCustomerIds(): void
    {
        $cart1 = $this->createMock(AbandonedCartInterface::class);
        $cart1->method('getCustomerId')->willReturn(1);
        $cart1->method('getCustomerEmail')->willReturn('user@example.com');
        $cart1->method('getCustomerIsGuest')->willReturn(false);

        $cart2 = $this->createMock(AbandonedCartInterface::class);
        $cart2->method('getCustomerId')->willReturn(1); // Duplicate
        $cart2->method('getCustomerEmail')->willReturn('user@example.com');
        $cart2->method('getCustomerIsGuest')->willReturn(false);

        $carts = [$cart1, $cart2];

        $this->configMock->method('shouldIncludePII')->willReturn(true);

        $this->activityProviderMock->expects($this->once())
            ->method('getBatch')
            ->with([1]) // Only unique ID
            ->willReturn([]);

        $this->optInProviderMock->expects($this->once())
            ->method('getBatch')
            ->willReturn([]);

        $this->enricher->enrichBatch($carts);
    }

    public function testEnrichBatchAppliesActivityDataToAllCarts(): void
    {
        $cart1 = $this->createMock(AbandonedCartInterface::class);
        $cart1->method('getCustomerId')->willReturn(1);
        $cart1->method('getCustomerEmail')->willReturn('user1@example.com');
        $cart1->method('getCustomerIsGuest')->willReturn(false);

        $cart2 = $this->createMock(AbandonedCartInterface::class);
        $cart2->method('getCustomerId')->willReturn(2);
        $cart2->method('getCustomerEmail')->willReturn('user2@example.com');
        $cart2->method('getCustomerIsGuest')->willReturn(false);

        $carts = [$cart1, $cart2];

        $this->configMock->method('shouldIncludePII')->willReturn(true);

        $activity1 = $this->createMock(CustomerActivityInterface::class);
        $activity2 = $this->createMock(CustomerActivityInterface::class);

        $this->activityProviderMock->expects($this->once())
            ->method('getBatch')
            ->willReturn([
                1 => $activity1,
                2 => $activity2,
            ]);

        $this->optInProviderMock->method('getBatch')->willReturn([]);

        $cart1->expects($this->once())
            ->method('setCustomerActivity')
            ->with($activity1);

        $cart2->expects($this->once())
            ->method('setCustomerActivity')
            ->with($activity2);

        $this->enricher->enrichBatch($carts);
    }

    public function testEnrichBatchAppliesOptInStatusToAllCarts(): void
    {
        $cart1 = $this->createMock(AbandonedCartInterface::class);
        $cart1->method('getCustomerId')->willReturn(1);
        $cart1->method('getCustomerEmail')->willReturn('user1@example.com');
        $cart1->method('getCustomerIsGuest')->willReturn(false);

        $cart2 = $this->createMock(AbandonedCartInterface::class);
        $cart2->method('getCustomerId')->willReturn(2);
        $cart2->method('getCustomerEmail')->willReturn('User2@Example.com'); // Different case
        $cart2->method('getCustomerIsGuest')->willReturn(false);

        $carts = [$cart1, $cart2];

        $this->configMock->method('shouldIncludePII')->willReturn(true);

        $this->activityProviderMock->method('getBatch')->willReturn([]);

        $optIn1 = $this->createMock(OptInStatusInterface::class);
        $optIn2 = $this->createMock(OptInStatusInterface::class);

        $this->optInProviderMock->expects($this->once())
            ->method('getBatch')
            ->willReturn([
                'user1@example.com' => $optIn1,
                'user2@example.com' => $optIn2, // Normalized
            ]);

        $cart1->expects($this->once())
            ->method('setOptInStatus')
            ->with($optIn1);

        $cart2->expects($this->once())
            ->method('setOptInStatus')
            ->with($optIn2);

        $this->enricher->enrichBatch($carts);
    }

    public function testEnrichBatchSkipsGuestEmailsWhenPIIDisabled(): void
    {
        $cart1 = $this->createMock(AbandonedCartInterface::class);
        $cart1->method('getCustomerId')->willReturn(1);
        $cart1->method('getCustomerEmail')->willReturn('registered@example.com');
        $cart1->method('getCustomerIsGuest')->willReturn(false);

        $cart2 = $this->createMock(AbandonedCartInterface::class);
        $cart2->method('getCustomerId')->willReturn(null);
        $cart2->method('getCustomerEmail')->willReturn('guest@example.com');
        $cart2->method('getCustomerIsGuest')->willReturn(true);

        $carts = [$cart1, $cart2];

        $this->configMock->method('shouldIncludePII')->willReturn(false);

        $this->activityProviderMock->method('getBatch')->willReturn([]);

        // When PII is disabled, optInProvider->getBatch() is never called at all
        $this->optInProviderMock->expects($this->never())
            ->method('getBatch');

        $this->enricher->enrichBatch($carts);
    }

    public function testEnrichBatchContinuesOnException(): void
    {
        $cart1 = $this->createMock(AbandonedCartInterface::class);
        $cart1->method('getCustomerId')->willReturn(1);
        $cart1->method('getCustomerEmail')->willReturn('user@example.com');
        $cart1->method('getCustomerIsGuest')->willReturn(false);

        $carts = [$cart1];

        $this->configMock->method('shouldIncludePII')->willReturn(true);

        $this->activityProviderMock->expects($this->once())
            ->method('getBatch')
            ->willThrowException(new \Exception('Provider error'));

        $this->loggerMock->expects($this->once())
            ->method('error')
            ->with(
                'Failed to enrich cart batch',
                $this->arrayHasKey('exception')
            );

        // Should return original carts without throwing
        $result = $this->enricher->enrichBatch($carts);

        $this->assertSame($carts, $result);
    }

    public function testEnrichBatchLogsDebugInformation(): void
    {
        $cart1 = $this->createMock(AbandonedCartInterface::class);
        $cart1->method('getCustomerId')->willReturn(1);
        $cart1->method('getCustomerEmail')->willReturn('user@example.com');
        $cart1->method('getCustomerIsGuest')->willReturn(false);

        $carts = [$cart1];

        $this->configMock->method('shouldIncludePII')->willReturn(true);

        $this->activityProviderMock->method('getBatch')->willReturn([]);
        $this->optInProviderMock->method('getBatch')->willReturn([]);

        $callCount = 0;
        $this->loggerMock->expects($this->exactly(2))
            ->method('debug')
            ->willReturnCallback(function ($message, $context) use (&$callCount) {
                $callCount++;
                if ($callCount === 1) {
                    $this->assertEquals('Starting batch enrichment', $message);
                    $this->assertArrayHasKey('cart_count', $context);
                    $this->assertArrayHasKey('unique_customer_ids', $context);
                    $this->assertArrayHasKey('unique_emails', $context);
                } elseif ($callCount === 2) {
                    $this->assertEquals('Batch enrichment completed', $message);
                    $this->assertArrayHasKey('cart_count', $context);
                    $this->assertArrayHasKey('activity_loaded', $context);
                    $this->assertArrayHasKey('optin_loaded', $context);
                }
            });

        $this->enricher->enrichBatch($carts);
    }
}
