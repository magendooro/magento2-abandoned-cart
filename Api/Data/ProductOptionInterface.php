<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Api\Data;

/**
 * Product Option Data Transfer Object Interface
 *
 * Represents a single product configuration option (e.g., selected color, size)
 * for configurable, bundle, or custom option products.
 *
 * @api
 */
interface ProductOptionInterface
{
    public const OPTION_CODE = 'option_code';
    public const OPTION_VALUE = 'option_value';
    public const OPTION_LABEL = 'option_label';

    /**
     * Get option code
     *
     * Internal identifier for the option (e.g., "color", "size")
     *
     * @return string
     */
    public function getOptionCode(): string;

    /**
     * Set option code
     *
     * @param string $optionCode
     * @return $this
     */
    public function setOptionCode(string $optionCode): self;

    /**
     * Get option value
     *
     * Selected value for the option (e.g., "red", "XL", option ID)
     *
     * @return string
     */
    public function getOptionValue(): string;

    /**
     * Set option value
     *
     * @param string $optionValue
     * @return $this
     */
    public function setOptionValue(string $optionValue): self;

    /**
     * Get option label
     *
     * Human-readable label for the option (e.g., "Color", "Size")
     *
     * @return string
     */
    public function getOptionLabel(): string;

    /**
     * Set option label
     *
     * @param string $optionLabel
     * @return $this
     */
    public function setOptionLabel(string $optionLabel): self;
}
