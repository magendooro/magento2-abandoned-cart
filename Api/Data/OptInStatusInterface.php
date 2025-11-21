<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Api\Data;

/**
 * Opt-In Status Data Transfer Object Interface
 *
 * Provides newsletter subscription status for compliance with email marketing regulations
 * (GDPR, CAN-SPAM, etc.). Used to determine if abandoned cart emails can be sent.
 *
 * @api
 */
interface OptInStatusInterface
{
    public const NEWSLETTER_SUBSCRIBED = 'newsletter_subscribed';
    public const SUBSCRIPTION_STATUS = 'subscription_status';
    public const SUBSCRIPTION_STATUS_LABEL = 'subscription_status_label';

    /**
     * Check if customer is subscribed to newsletter
     *
     * @return bool
     */
    public function getNewsletterSubscribed(): bool;

    /**
     * Set newsletter subscription status
     *
     * @param bool $newsletterSubscribed
     * @return $this
     */
    public function setNewsletterSubscribed(bool $newsletterSubscribed): self;

    /**
     * Get subscription status code
     *
     * Magento subscription status codes:
     * - 1: Subscribed
     * - 2: Not Active
     * - 3: Unsubscribed
     * - 4: Unconfirmed
     *
     * @return int
     */
    public function getSubscriptionStatus(): int;

    /**
     * Set subscription status code
     *
     * @param int $subscriptionStatus
     * @return $this
     */
    public function setSubscriptionStatus(int $subscriptionStatus): self;

    /**
     * Get human-readable subscription status label
     *
     * @return string (e.g., "Subscribed", "Not Active", "Unsubscribed", "Unconfirmed")
     */
    public function getSubscriptionStatusLabel(): string;

    /**
     * Set subscription status label
     *
     * @param string $subscriptionStatusLabel
     * @return $this
     */
    public function setSubscriptionStatusLabel(string $subscriptionStatusLabel): self;
}
