<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Model\Converter;

use Magendoo\AbandonedCart\Api\Data\AbandonedCartInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartInterfaceFactory;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Quote\Api\Data\CartInterface;
use Psr\Log\LoggerInterface;

/**
 * Convert Magento Quote to AbandonedCart DTO
 *
 * Main converter responsible for transforming Quote entities into
 * AbandonedCart DTOs with proper type casting, date formatting,
 * and item conversion.
 */
class QuoteToAbandonedCart
{
    /**
     * ISO 8601 datetime format
     */
    private const DATETIME_FORMAT = 'c';

    /**
     * @param AbandonedCartInterfaceFactory $abandonedCartFactory
     * @param QuoteItemConverter $itemConverter
     * @param TimezoneInterface $timezone
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly AbandonedCartInterfaceFactory $abandonedCartFactory,
        private readonly QuoteItemConverter $itemConverter,
        private readonly TimezoneInterface $timezone,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Convert Quote entity to AbandonedCart DTO
     *
     * @param CartInterface $quote
     * @return AbandonedCartInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function convert(CartInterface $quote): AbandonedCartInterface
    {
        try {
            $abandonedCart = $this->abandonedCartFactory->create();

            // Set quote ID
            $abandonedCart->setQuoteId((int)$quote->getId());

            // Set customer information
            $customerId = $quote->getCustomerId();
            $abandonedCart->setCustomerId($customerId ? (int)$customerId : null);
            $abandonedCart->setCustomerEmail((string)($quote->getCustomerEmail() ?? ''));
            $abandonedCart->setCustomerFirstname(
                $quote->getCustomerFirstname() ? (string)$quote->getCustomerFirstname() : null
            );
            $abandonedCart->setCustomerLastname(
                $quote->getCustomerLastname() ? (string)$quote->getCustomerLastname() : null
            );

            // Set store ID
            $abandonedCart->setStoreId((int)$quote->getStoreId());

            // Set timestamps in ISO 8601 format
            $abandonedCart->setCreatedAt($this->formatDateTime($quote->getCreatedAt()));
            $abandonedCart->setUpdatedAt($this->formatDateTime($quote->getUpdatedAt()));

            // Set cart item counts and quantities
            $abandonedCart->setItemsCount((int)$quote->getItemsCount());
            $abandonedCart->setItemsQty((float)$quote->getItemsQty());

            // Set pricing information
            $abandonedCart->setBaseGrandTotal((float)($quote->getBaseGrandTotal() ?? 0.0));
            $abandonedCart->setGrandTotal((float)($quote->getGrandTotal() ?? 0.0));

            // Set currency codes
            $abandonedCart->setBaseCurrencyCode((string)($quote->getBaseCurrencyCode() ?? 'USD'));
            $abandonedCart->setQuoteCurrencyCode((string)($quote->getQuoteCurrencyCode() ?? 'USD'));

            // Set customer type and group
            $abandonedCart->setCustomerIsGuest((bool)$quote->getCustomerIsGuest());
            $abandonedCart->setCustomerGroupId((int)$quote->getCustomerGroupId());

            // Convert cart items
            $quoteItems = $quote->getItems() ?? [];
            $cartItems = $this->itemConverter->convertBatch($quoteItems);
            $abandonedCart->setItems($cartItems);

            // Customer activity and opt-in status are set to null
            // These will be enriched later by the service layer
            $abandonedCart->setCustomerActivity(null);
            $abandonedCart->setOptInStatus(null);

            return $abandonedCart;
        } catch (\Exception $e) {
            $this->logger->error(
                'Failed to convert quote to abandoned cart DTO',
                [
                    'exception' => $e->getMessage(),
                    'quote_id' => $quote->getId(),
                    'customer_email' => $quote->getCustomerEmail()
                ]
            );

            throw new \Magento\Framework\Exception\LocalizedException(
                __('Unable to convert cart data. Please contact support.')
            );
        }
    }

    /**
     * Convert multiple quotes to AbandonedCart DTOs (batch operation)
     *
     * Provides better performance for bulk conversions by handling
     * errors gracefully and continuing with remaining quotes.
     *
     * @param CartInterface[] $quotes
     * @return AbandonedCartInterface[]
     */
    public function convertBatch(array $quotes): array
    {
        $abandonedCarts = [];

        foreach ($quotes as $quote) {
            try {
                $abandonedCarts[] = $this->convert($quote);
            } catch (\Exception $e) {
                // Log error but continue with remaining quotes
                $this->logger->warning(
                    'Skipping quote during batch conversion',
                    [
                        'exception' => $e->getMessage(),
                        'quote_id' => $quote->getId(),
                        'customer_email' => $quote->getCustomerEmail()
                    ]
                );
            }
        }

        return $abandonedCarts;
    }

    /**
     * Format datetime string to ISO 8601 format
     *
     * @param string|null $datetime
     * @return string
     */
    private function formatDateTime(?string $datetime): string
    {
        if (!$datetime) {
            return $this->timezone->date()->format(self::DATETIME_FORMAT);
        }

        try {
            $dateObject = $this->timezone->date(new \DateTime($datetime));
            return $dateObject->format(self::DATETIME_FORMAT);
        } catch (\Exception $e) {
            $this->logger->warning(
                'Failed to format datetime, using current time',
                [
                    'datetime' => $datetime,
                    'exception' => $e->getMessage()
                ]
            );

            return $this->timezone->date()->format(self::DATETIME_FORMAT);
        }
    }
}
