<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Unit\Model\Data;

use Magendoo\AbandonedCart\Model\Data\CustomerActivity;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Magendoo\AbandonedCart\Model\Data\CustomerActivity
 */
class CustomerActivityTest extends TestCase
{
    private CustomerActivity $activity;

    protected function setUp(): void
    {
        // CustomerActivity extends DataObject, which only takes an array in constructor
        $this->activity = new CustomerActivity();
    }

    public function testSetAndGetLastLoginAt(): void
    {
        $lastLoginAt = '2024-01-15T10:30:00+00:00';

        $result = $this->activity->setLastLoginAt($lastLoginAt);

        $this->assertSame($this->activity, $result);
        $this->assertSame($lastLoginAt, $this->activity->getLastLoginAt());
    }

    public function testGetLastLoginAtReturnsNullWhenNotSet(): void
    {
        $this->assertNull($this->activity->getLastLoginAt());
    }

    public function testSetAndGetLastOrderAt(): void
    {
        $lastOrderAt = '2024-01-14T15:20:00+00:00';

        $result = $this->activity->setLastOrderAt($lastOrderAt);

        $this->assertSame($this->activity, $result);
        $this->assertSame($lastOrderAt, $this->activity->getLastOrderAt());
    }

    public function testGetLastOrderAtReturnsNullWhenNotSet(): void
    {
        $this->assertNull($this->activity->getLastOrderAt());
    }

    public function testSetAndGetTotalOrders(): void
    {
        $totalOrders = 5;

        $result = $this->activity->setTotalOrders($totalOrders);

        $this->assertSame($this->activity, $result);
        $this->assertSame($totalOrders, $this->activity->getTotalOrders());
    }

    public function testGetTotalOrdersCastsToInt(): void
    {
        $this->activity->setData('total_orders', '10');

        $this->assertSame(10, $this->activity->getTotalOrders());
    }

    public function testGetTotalOrdersReturnsZeroWhenNotSet(): void
    {
        $this->assertSame(0, $this->activity->getTotalOrders());
    }

    public function testDataInitializationFromArray(): void
    {
        $data = [
            'last_login_at' => '2024-01-15T10:30:00+00:00',
            'last_order_at' => '2024-01-14T15:20:00+00:00',
            'total_orders' => 7,
        ];

        $activity = new CustomerActivity($data);

        $this->assertSame('2024-01-15T10:30:00+00:00', $activity->getLastLoginAt());
        $this->assertSame('2024-01-14T15:20:00+00:00', $activity->getLastOrderAt());
        $this->assertSame(7, $activity->getTotalOrders());
    }
}
