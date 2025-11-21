<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Model;

use Magento\Framework\Api\SearchResults;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterface;

/**
 * Abandoned Cart Search Results Implementation
 */
class AbandonedCartSearchResults extends SearchResults implements AbandonedCartSearchResultsInterface
{
    /**
     * @inheritdoc
     */
    public function getItems(): array
    {
        return parent::getItems();
    }

    /**
     * @inheritdoc
     */
    public function setItems(array $items): self
    {
        return parent::setItems($items);
    }
}
