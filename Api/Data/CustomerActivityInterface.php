<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Api\Data;

/**
 * Customer Activity Data Transfer Object Interface
 *
 * Provides customer engagement metrics including login activity and order history.
 * This data is used to segment customers and personalize abandoned cart campaigns.
 *
 * @api
 */
interface CustomerActivityInterface
{
    public const LAST_LOGIN_AT = 'last_login_at';
    public const LAST_ORDER_AT = 'last_order_at';
    public const TOTAL_ORDERS = 'total_orders';

    /**
     * Get last login timestamp
     *
     * Returns null if customer has never logged in
     *
     * @return string|null ISO 8601 format (e.g., "2024-01-15T10:30:00+00:00")
     */
    public function getLastLoginAt(): ?string;

    /**
     * Set last login timestamp
     *
     * @param string|null $lastLoginAt ISO 8601 format or null
     * @return $this
     */
    public function setLastLoginAt(?string $lastLoginAt): self;

    /**
     * Get last order timestamp
     *
     * Returns null if customer has never placed an order
     *
     * @return string|null ISO 8601 format (e.g., "2024-01-15T10:30:00+00:00")
     */
    public function getLastOrderAt(): ?string;

    /**
     * Set last order timestamp
     *
     * @param string|null $lastOrderAt ISO 8601 format or null
     * @return $this
     */
    public function setLastOrderAt(?string $lastOrderAt): self;

    /**
     * Get total number of completed orders
     *
     * @return int
     */
    public function getTotalOrders(): int;

    /**
     * Set total number of completed orders
     *
     * @param int $totalOrders
     * @return $this
     */
    public function setTotalOrders(int $totalOrders): self;
}
