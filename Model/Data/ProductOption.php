<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Model\Data;

use Magento\Framework\DataObject;
use Magendoo\AbandonedCart\Api\Data\ProductOptionInterface;

/**
 * Product Option Data Transfer Object Implementation
 */
class ProductOption extends DataObject implements ProductOptionInterface
{
    /**
     * @inheritdoc
     */
    public function getOptionCode(): string
    {
        return (string)$this->getData(self::OPTION_CODE);
    }

    /**
     * @inheritdoc
     */
    public function setOptionCode(string $optionCode): self
    {
        return $this->setData(self::OPTION_CODE, $optionCode);
    }

    /**
     * @inheritdoc
     */
    public function getOptionValue(): string
    {
        return (string)$this->getData(self::OPTION_VALUE);
    }

    /**
     * @inheritdoc
     */
    public function setOptionValue(string $optionValue): self
    {
        return $this->setData(self::OPTION_VALUE, $optionValue);
    }

    /**
     * @inheritdoc
     */
    public function getOptionLabel(): string
    {
        return (string)$this->getData(self::OPTION_LABEL);
    }

    /**
     * @inheritdoc
     */
    public function setOptionLabel(string $optionLabel): self
    {
        return $this->setData(self::OPTION_LABEL, $optionLabel);
    }
}
