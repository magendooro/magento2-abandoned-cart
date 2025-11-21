<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * Abandoned Cart Search Results Interface
 *
 * Container for search results from abandoned cart queries.
 * Provides strongly-typed access to abandoned cart items with pagination metadata.
 *
 * @api
 */
interface AbandonedCartSearchResultsInterface extends SearchResultsInterface
{
    /**
     * Get abandoned cart items
     *
     * @return \Magendoo\AbandonedCart\Api\Data\AbandonedCartInterface[]
     */
    public function getItems(): array;

    /**
     * Set abandoned cart items
     *
     * @param \Magendoo\AbandonedCart\Api\Data\AbandonedCartInterface[] $items
     * @return $this
     */
    public function setItems(array $items): self;
}
