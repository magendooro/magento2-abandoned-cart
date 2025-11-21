<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Model\Data;

use Magento\Framework\DataObject;
use Magendoo\AbandonedCart\Api\Data\CustomerActivityInterface;

/**
 * Customer Activity Data Transfer Object Implementation
 */
class CustomerActivity extends DataObject implements CustomerActivityInterface
{
    /**
     * @inheritdoc
     */
    public function getLastLoginAt(): ?string
    {
        $lastLoginAt = $this->getData(self::LAST_LOGIN_AT);
        return $lastLoginAt !== null ? (string)$lastLoginAt : null;
    }

    /**
     * @inheritdoc
     */
    public function setLastLoginAt(?string $lastLoginAt): self
    {
        return $this->setData(self::LAST_LOGIN_AT, $lastLoginAt);
    }

    /**
     * @inheritdoc
     */
    public function getLastOrderAt(): ?string
    {
        $lastOrderAt = $this->getData(self::LAST_ORDER_AT);
        return $lastOrderAt !== null ? (string)$lastOrderAt : null;
    }

    /**
     * @inheritdoc
     */
    public function setLastOrderAt(?string $lastOrderAt): self
    {
        return $this->setData(self::LAST_ORDER_AT, $lastOrderAt);
    }

    /**
     * @inheritdoc
     */
    public function getTotalOrders(): int
    {
        return (int)$this->getData(self::TOTAL_ORDERS);
    }

    /**
     * @inheritdoc
     */
    public function setTotalOrders(int $totalOrders): self
    {
        return $this->setData(self::TOTAL_ORDERS, $totalOrders);
    }
}
