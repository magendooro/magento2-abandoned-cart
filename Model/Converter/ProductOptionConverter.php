<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Model\Converter;

use Magendoo\AbandonedCart\Api\Data\ProductOptionInterface;
use Magendoo\AbandonedCart\Api\Data\ProductOptionInterfaceFactory;
use Magento\Quote\Api\Data\CartItemInterface as QuoteItemInterface;
use Psr\Log\LoggerInterface;

/**
 * Convert quote item product options to ProductOptionInterface array
 *
 * Handles extraction and conversion of product configuration options from
 * quote items including configurable products, bundles, and custom options.
 */
class ProductOptionConverter
{
    /**
     * @param ProductOptionInterfaceFactory $optionFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ProductOptionInterfaceFactory $optionFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Convert quote item options to ProductOptionInterface array
     *
     * @param QuoteItemInterface $quoteItem
     * @return ProductOptionInterface[]
     */
    public function convert(QuoteItemInterface $quoteItem): array
    {
        try {
            $options = [];

            // Get product option from quote item
            $productOption = $quoteItem->getProductOption();
            if (!$productOption) {
                return [];
            }

            // Extract extension attributes (contains product options)
            $extensionAttributes = $productOption->getExtensionAttributes();
            if (!$extensionAttributes) {
                return [];
            }

            // Handle configurable product options
            $configurableOptions = $extensionAttributes->getConfigurableItemOptions() ?? [];
            foreach ($configurableOptions as $configurableOption) {
                $options[] = $this->createOption(
                    (string)$configurableOption->getOptionId(),
                    (string)$configurableOption->getOptionValue(),
                    (string)$configurableOption->getOptionTitle()
                );
            }

            // Handle bundle product options
            $bundleOptions = $extensionAttributes->getBundleOptions() ?? [];
            foreach ($bundleOptions as $bundleOption) {
                $optionValues = $bundleOption->getOptionSelections() ?? [];
                $valueLabels = [];

                foreach ($optionValues as $selection) {
                    $valueLabels[] = $selection->getQty() . 'x ' . $selection->getTitle();
                }

                if (!empty($valueLabels)) {
                    $options[] = $this->createOption(
                        'bundle_option_' . $bundleOption->getOptionId(),
                        implode(', ', $valueLabels),
                        (string)$bundleOption->getTitle()
                    );
                }
            }

            // Handle custom options
            $customOptions = $extensionAttributes->getCustomOptions() ?? [];
            foreach ($customOptions as $customOption) {
                $options[] = $this->createOption(
                    'custom_option_' . $customOption->getOptionId(),
                    (string)$customOption->getOptionValue(),
                    (string)$customOption->getTitle()
                );
            }

            return $options;
        } catch (\Exception $e) {
            $this->logger->error(
                'Failed to convert product options for quote item',
                [
                    'exception' => $e->getMessage(),
                    'item_id' => $quoteItem->getItemId(),
                    'sku' => $quoteItem->getSku()
                ]
            );

            // Return empty array as fallback
            return [];
        }
    }

    /**
     * Create ProductOption DTO
     *
     * @param string $code
     * @param string $value
     * @param string $label
     * @return ProductOptionInterface
     */
    private function createOption(string $code, string $value, string $label): ProductOptionInterface
    {
        $option = $this->optionFactory->create();
        $option->setOptionCode($code);
        $option->setOptionValue($value);
        $option->setOptionLabel($label);

        return $option;
    }
}
