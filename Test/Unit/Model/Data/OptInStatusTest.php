<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Unit\Model\Data;

use Magendoo\AbandonedCart\Model\Data\OptInStatus;
use Magento\Newsletter\Model\Subscriber;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Magendoo\AbandonedCart\Model\Data\OptInStatus
 */
class OptInStatusTest extends TestCase
{
    private OptInStatus $optInStatus;

    protected function setUp(): void
    {
        // OptInStatus extends DataObject, which only takes an array in constructor
        $this->optInStatus = new OptInStatus();
    }

    public function testSetAndGetNewsletterSubscribed(): void
    {
        $subscribed = true;

        $result = $this->optInStatus->setNewsletterSubscribed($subscribed);

        $this->assertSame($this->optInStatus, $result);
        $this->assertTrue($this->optInStatus->getNewsletterSubscribed());
    }

    public function testGetNewsletterSubscribedCastsToBool(): void
    {
        $this->optInStatus->setData('newsletter_subscribed', 1);

        $this->assertTrue($this->optInStatus->getNewsletterSubscribed());
    }

    public function testGetNewsletterSubscribedReturnsFalseWhenNotSet(): void
    {
        $this->assertFalse($this->optInStatus->getNewsletterSubscribed());
    }

    public function testSetAndGetSubscriptionStatus(): void
    {
        $status = Subscriber::STATUS_SUBSCRIBED;

        $result = $this->optInStatus->setSubscriptionStatus($status);

        $this->assertSame($this->optInStatus, $result);
        $this->assertSame($status, $this->optInStatus->getSubscriptionStatus());
    }

    public function testGetSubscriptionStatusCastsToInt(): void
    {
        $this->optInStatus->setData('subscription_status', '2');

        $this->assertSame(2, $this->optInStatus->getSubscriptionStatus());
    }

    public function testSetAndGetSubscriptionStatusLabel(): void
    {
        $label = 'Subscribed';

        $result = $this->optInStatus->setSubscriptionStatusLabel($label);

        $this->assertSame($this->optInStatus, $result);
        $this->assertSame($label, $this->optInStatus->getSubscriptionStatusLabel());
    }

    public function testDataInitializationFromArray(): void
    {
        $data = [
            'newsletter_subscribed' => true,
            'subscription_status' => Subscriber::STATUS_SUBSCRIBED,
            'subscription_status_label' => 'Subscribed',
        ];

        $optInStatus = new OptInStatus($data);

        $this->assertTrue($optInStatus->getNewsletterSubscribed());
        $this->assertSame(Subscriber::STATUS_SUBSCRIBED, $optInStatus->getSubscriptionStatus());
        $this->assertSame('Subscribed', $optInStatus->getSubscriptionStatusLabel());
    }
}
