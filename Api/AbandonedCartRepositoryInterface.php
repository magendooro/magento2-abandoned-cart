<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartInterface;
use Magendoo\AbandonedCart\Api\Data\AbandonedCartSearchResultsInterface;

/**
 * Abandoned Cart Repository Interface
 *
 * Main repository contract for abandoned cart data access.
 * Provides methods for retrieving abandoned carts with filtering and pagination support.
 *
 * All methods enforce:
 * - API enabled check
 * - Authentication/authorization (via ACL)
 * - Pagination limits
 * - Cache optimization
 *
 * @api
 */
interface AbandonedCartRepositoryInterface
{
    /**
     * Retrieve abandoned carts matching search criteria
     *
     * Returns paginated list of abandoned carts matching the provided filters.
     * Supports filtering by:
     * - store_id
     * - created_at (from/to)
     * - updated_at (from/to)
     * - grand_total (min/max)
     * - customer_id
     * - customer_email
     *
     * Search criteria supports:
     * - Filter groups (AND/OR conditions)
     * - Sort orders (multiple fields)
     * - Pagination (page size and current page)
     *
     * Performance:
     * - Results are cached (default 3600s)
     * - Related data loaded in batch (prevents N+1 queries)
     * - Database queries optimized with composite indexes
     *
     * Example usage:
     * ```php
     * $searchCriteria = $searchCriteriaBuilder
     *     ->addFilter('store_id', 1, 'eq')
     *     ->addFilter('created_at', '2024-01-01', 'gteq')
     *     ->addSortOrder('updated_at', 'DESC')
     *     ->setPageSize(50)
     *     ->setCurrentPage(1)
     *     ->create();
     *
     * $results = $repository->getList($searchCriteria);
     * ```
     *
     * @param SearchCriteriaInterface $searchCriteria Search criteria with filters and pagination
     * @return AbandonedCartSearchResultsInterface Search results with items and total count
     * @throws LocalizedException If API is disabled or query fails
     */
    public function getList(SearchCriteriaInterface $searchCriteria): AbandonedCartSearchResultsInterface;

    /**
     * Retrieve single abandoned cart by quote ID
     *
     * Returns a single abandoned cart DTO with complete data:
     * - Cart items with product options
     * - Customer activity (if registered customer)
     * - Opt-in status (newsletter subscription)
     *
     * Validates that quote meets abandonment criteria:
     * - is_active = 1
     * - items_count > 0
     * - created_at < (NOW - threshold_hours)
     * - grand_total >= min_cart_value
     * - Not excluded by guest cart policy
     *
     * Example usage:
     * ```php
     * try {
     *     $cart = $repository->getByQuoteId(12345);
     *     echo $cart->getCustomerEmail();
     * } catch (NoSuchEntityException $e) {
     *     // Cart not found or does not meet abandonment criteria
     * }
     * ```
     *
     * @param int $quoteId Quote/Cart ID
     * @return AbandonedCartInterface Abandoned cart DTO with enriched data
     * @throws NoSuchEntityException If cart not found or does not meet abandonment criteria
     * @throws LocalizedException If API is disabled or retrieval fails
     */
    public function getByQuoteId(int $quoteId): AbandonedCartInterface;
}
