<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Model\Data;

use Magento\Framework\DataObject;
use Magendoo\AbandonedCart\Api\Data\OptInStatusInterface;

/**
 * Opt-In Status Data Transfer Object Implementation
 */
class OptInStatus extends DataObject implements OptInStatusInterface
{
    /**
     * @inheritdoc
     */
    public function getNewsletterSubscribed(): bool
    {
        return (bool)$this->getData(self::NEWSLETTER_SUBSCRIBED);
    }

    /**
     * @inheritdoc
     */
    public function setNewsletterSubscribed(bool $newsletterSubscribed): self
    {
        return $this->setData(self::NEWSLETTER_SUBSCRIBED, $newsletterSubscribed);
    }

    /**
     * @inheritdoc
     */
    public function getSubscriptionStatus(): int
    {
        return (int)$this->getData(self::SUBSCRIPTION_STATUS);
    }

    /**
     * @inheritdoc
     */
    public function setSubscriptionStatus(int $subscriptionStatus): self
    {
        return $this->setData(self::SUBSCRIPTION_STATUS, $subscriptionStatus);
    }

    /**
     * @inheritdoc
     */
    public function getSubscriptionStatusLabel(): string
    {
        return (string)$this->getData(self::SUBSCRIPTION_STATUS_LABEL);
    }

    /**
     * @inheritdoc
     */
    public function setSubscriptionStatusLabel(string $subscriptionStatusLabel): self
    {
        return $this->setData(self::SUBSCRIPTION_STATUS_LABEL, $subscriptionStatusLabel);
    }
}
