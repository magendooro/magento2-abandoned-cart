<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Model\Converter;

use Magendoo\AbandonedCart\Api\Data\CartItemInterface;
use Magendoo\AbandonedCart\Api\Data\CartItemInterfaceFactory;
use Magento\Quote\Api\Data\CartItemInterface as QuoteItemInterface;
use Psr\Log\LoggerInterface;

/**
 * Convert Magento Quote Items to CartItem DTOs
 *
 * Handles conversion of quote items including pricing, quantities,
 * and product configuration options.
 */
class QuoteItemConverter
{
    /**
     * @param CartItemInterfaceFactory $cartItemFactory
     * @param ProductOptionConverter $optionConverter
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CartItemInterfaceFactory $cartItemFactory,
        private readonly ProductOptionConverter $optionConverter,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Convert single quote item to CartItem DTO
     *
     * @param QuoteItemInterface $quoteItem
     * @return CartItemInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function convert(QuoteItemInterface $quoteItem): CartItemInterface
    {
        try {
            $cartItem = $this->cartItemFactory->create();

            // Set basic item information
            $cartItem->setItemId((int)$quoteItem->getItemId());
            $cartItem->setSku((string)$quoteItem->getSku());
            $cartItem->setName((string)$quoteItem->getName());
            $cartItem->setQty((float)$quoteItem->getQty());

            // Set pricing information in quote currency
            $cartItem->setPrice((float)$quoteItem->getPrice());
            $cartItem->setRowTotal((float)$quoteItem->getRowTotal());

            // Set pricing information in base currency
            $cartItem->setBasePrice((float)$quoteItem->getBasePrice());
            $cartItem->setBaseRowTotal((float)$quoteItem->getBaseRowTotal());

            // Set product type
            $cartItem->setProductType((string)$quoteItem->getProductType());

            // Convert product options (configurable, bundle, custom options)
            $productOptions = $this->optionConverter->convert($quoteItem);
            $cartItem->setProductOptions($productOptions);

            return $cartItem;
        } catch (\Exception $e) {
            $this->logger->error(
                'Failed to convert quote item to cart item DTO',
                [
                    'exception' => $e->getMessage(),
                    'item_id' => $quoteItem->getItemId(),
                    'sku' => $quoteItem->getSku()
                ]
            );

            throw new \Magento\Framework\Exception\LocalizedException(
                __('Unable to convert cart item. Please contact support.')
            );
        }
    }

    /**
     * Convert multiple quote items to CartItem DTOs (batch operation)
     *
     * This method provides better performance when converting multiple items
     * by handling errors gracefully and continuing with remaining items.
     *
     * @param QuoteItemInterface[] $quoteItems
     * @return CartItemInterface[]
     */
    public function convertBatch(array $quoteItems): array
    {
        $cartItems = [];

        foreach ($quoteItems as $quoteItem) {
            // Skip child items (they are handled through parent item options)
            if ($quoteItem->getParentItemId()) {
                continue;
            }

            try {
                $cartItems[] = $this->convert($quoteItem);
            } catch (\Exception $e) {
                // Log error but continue with remaining items
                $this->logger->warning(
                    'Skipping quote item during batch conversion',
                    [
                        'exception' => $e->getMessage(),
                        'item_id' => $quoteItem->getItemId(),
                        'sku' => $quoteItem->getSku()
                    ]
                );
            }
        }

        return $cartItems;
    }
}
