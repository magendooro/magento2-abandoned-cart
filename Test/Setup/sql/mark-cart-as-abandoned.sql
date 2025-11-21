-- ============================================================
-- Mark Cart as Abandoned
-- ============================================================
-- Copyright © Magendoo. All rights reserved.
-- See COPYING.txt for license details.
--
-- This script ensures a cart meets all abandonment criteria:
-- - is_active = 1 (not converted to order)
-- - items_count > 0 (has products)
-- - Old enough based on configuration threshold
--
-- Usage:
--   1. Set @quote_id to the cart you want to mark as abandoned
--   2. Execute the script
--   3. Verify with the verification queries
-- ============================================================

-- ============================================================
-- CONFIGURATION
-- ============================================================

SET @quote_id = 0;              -- REPLACE with actual quote ID
SET @days_old = 2;              -- How many days old to make the cart

-- ============================================================
-- CURRENT STATE ANALYSIS
-- ============================================================

SELECT '=== Current Quote State ===' AS '';

SELECT
    q.entity_id AS quote_id,
    q.customer_email,
    q.is_active,
    q.items_count,
    q.items_qty,
    CONCAT('$', FORMAT(q.grand_total, 2)) AS total,
    q.created_at,
    q.updated_at,
    DATEDIFF(NOW(), q.created_at) AS days_old,
    -- Check if converted to order
    (SELECT COUNT(*) FROM sales_order so
     WHERE so.quote_id = q.entity_id) AS has_order,
    -- Abandonment criteria check
    CASE
        WHEN q.is_active = 0 THEN 'FAIL: Not active'
        WHEN q.items_count = 0 THEN 'FAIL: No items'
        WHEN (SELECT COUNT(*) FROM sales_order WHERE quote_id = q.entity_id) > 0
            THEN 'FAIL: Converted to order'
        WHEN DATEDIFF(NOW(), q.created_at) < 1 THEN 'WARN: Too recent'
        ELSE 'PASS: Meets criteria'
    END AS status
FROM quote q
WHERE q.entity_id = @quote_id;

-- ============================================================
-- FIX ISSUES
-- ============================================================

-- If quote doesn't exist, show error
SELECT
    CASE
        WHEN COUNT(*) = 0 THEN
            CONCAT('ERROR: Quote ID ', @quote_id, ' does not exist. Please check the quote ID.')
        ELSE
            'Quote exists, proceeding with fixes...'
    END AS check_result
FROM quote
WHERE entity_id = @quote_id;

-- ============================================================
-- STEP 1: Remove Associated Order (if exists)
-- ============================================================
-- WARNING: This will delete the order. Use with caution!
-- Only enable if you're sure you want to remove the order.

/*
-- Check if order exists
SELECT
    entity_id AS order_id,
    increment_id AS order_number,
    quote_id,
    customer_email,
    grand_total,
    created_at
FROM sales_order
WHERE quote_id = @quote_id;

-- Delete order and related data (uncomment to execute)
-- WARNING: THIS IS DESTRUCTIVE!

DELETE FROM sales_order_grid WHERE entity_id IN (
    SELECT entity_id FROM sales_order WHERE quote_id = @quote_id
);

DELETE FROM sales_order_address WHERE parent_id IN (
    SELECT entity_id FROM sales_order WHERE quote_id = @quote_id
);

DELETE FROM sales_order_item WHERE order_id IN (
    SELECT entity_id FROM sales_order WHERE quote_id = @quote_id
);

DELETE FROM sales_order_payment WHERE parent_id IN (
    SELECT entity_id FROM sales_order WHERE quote_id = @quote_id
);

DELETE FROM sales_order
WHERE quote_id = @quote_id;

SELECT CONCAT('✓ Removed order for quote ', @quote_id) AS result;
*/

-- ============================================================
-- STEP 2: Mark Quote as Active
-- ============================================================

UPDATE quote
SET
    is_active = 1,
    reserved_order_id = NULL,  -- Clear order reservation
    updated_at = DATE_SUB(NOW(), INTERVAL @days_old DAY)
WHERE entity_id = @quote_id;

SELECT CONCAT('✓ Set quote ', @quote_id, ' as active') AS result;

-- ============================================================
-- STEP 3: Ensure Quote Has Items
-- ============================================================

-- Check item count
SELECT
    CASE
        WHEN COUNT(*) = 0 THEN
            CONCAT('ERROR: Quote ', @quote_id, ' has no items. Please add items first.')
        ELSE
            CONCAT('✓ Quote has ', COUNT(*), ' items')
    END AS items_check
FROM quote_item
WHERE quote_id = @quote_id;

-- Update items_count and items_qty if incorrect
UPDATE quote q
SET
    items_count = (SELECT COUNT(*) FROM quote_item WHERE quote_id = q.entity_id),
    items_qty = (SELECT COALESCE(SUM(qty), 0) FROM quote_item WHERE quote_id = q.entity_id)
WHERE entity_id = @quote_id;

SELECT CONCAT('✓ Updated item counts for quote ', @quote_id) AS result;

-- ============================================================
-- STEP 4: Backdate Creation Timestamp
-- ============================================================

SET @new_created_at = DATE_SUB(NOW(), INTERVAL @days_old DAY);
SET @new_updated_at = DATE_ADD(@new_created_at, INTERVAL 1 HOUR);

UPDATE quote
SET
    created_at = @new_created_at,
    updated_at = @new_updated_at
WHERE entity_id = @quote_id;

UPDATE quote_item
SET
    created_at = @new_created_at,
    updated_at = @new_updated_at
WHERE quote_id = @quote_id;

UPDATE quote_address
SET
    created_at = @new_created_at,
    updated_at = @new_updated_at
WHERE quote_id = @quote_id;

SELECT CONCAT('✓ Backdated quote ', @quote_id, ' by ', @days_old, ' days') AS result;

-- ============================================================
-- STEP 5: Calculate and Update Totals
-- ============================================================

-- Recalculate quote totals from items
UPDATE quote q
SET
    subtotal = (
        SELECT COALESCE(SUM(row_total), 0)
        FROM quote_item
        WHERE quote_id = q.entity_id
    ),
    base_subtotal = (
        SELECT COALESCE(SUM(base_row_total), 0)
        FROM quote_item
        WHERE quote_id = q.entity_id
    )
WHERE entity_id = @quote_id;

-- Set grand_total = subtotal (assuming no tax/shipping for simplicity)
UPDATE quote
SET
    grand_total = subtotal,
    base_grand_total = base_subtotal
WHERE entity_id = @quote_id;

SELECT CONCAT('✓ Recalculated totals for quote ', @quote_id) AS result;

-- ============================================================
-- VERIFICATION
-- ============================================================

SELECT '=== Updated Quote State ===' AS '';

SELECT
    q.entity_id AS quote_id,
    q.customer_email,
    IF(q.customer_is_guest = 1, 'Guest', 'Customer') AS type,
    q.is_active AS active,
    q.items_count,
    q.items_qty,
    CONCAT('$', FORMAT(q.grand_total, 2)) AS total,
    q.created_at,
    q.updated_at,
    DATEDIFF(NOW(), q.created_at) AS days_old,
    -- Abandonment criteria
    CASE
        WHEN q.is_active = 1
         AND q.items_count > 0
         AND DATEDIFF(NOW(), q.created_at) >= 1
         AND NOT EXISTS (SELECT 1 FROM sales_order WHERE quote_id = q.entity_id)
            THEN '✓ ABANDONED'
        ELSE '✗ NOT ABANDONED'
    END AS abandonment_status
FROM quote q
WHERE q.entity_id = @quote_id;

SELECT '=== Quote Items ===' AS '';

SELECT
    qi.item_id,
    qi.sku,
    qi.name,
    qi.qty,
    CONCAT('$', FORMAT(qi.price, 2)) AS price,
    CONCAT('$', FORMAT(qi.row_total, 2)) AS row_total
FROM quote_item qi
WHERE qi.quote_id = @quote_id;

-- ============================================================
-- TEST API QUERY
-- ============================================================

SELECT '=== Test Query (simulating API filter) ===' AS '';

SELECT
    q.entity_id AS quote_id,
    q.customer_email,
    q.customer_firstname,
    q.customer_lastname,
    q.items_count,
    CONCAT('$', FORMAT(q.grand_total, 2)) AS total,
    q.created_at,
    DATEDIFF(NOW(), q.created_at) AS days_old
FROM quote q
WHERE q.entity_id = @quote_id
  AND q.is_active = 1
  AND q.items_count > 0
  AND q.created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)  -- Default threshold
  AND NOT EXISTS (
      SELECT 1 FROM sales_order so WHERE so.quote_id = q.entity_id
  );

-- If this query returns a row, the cart should appear in the API

-- ============================================================
-- BULK OPERATION: Mark Multiple Carts as Abandoned
-- ============================================================

/*
-- Find candidate quotes to mark as abandoned
SELECT
    q.entity_id,
    q.customer_email,
    q.created_at,
    q.is_active,
    q.items_count,
    q.grand_total,
    CASE
        WHEN EXISTS (SELECT 1 FROM sales_order WHERE quote_id = q.entity_id)
            THEN 'Has Order'
        ELSE 'No Order'
    END AS order_status
FROM quote q
WHERE q.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)  -- Recent quotes
  AND (q.is_active = 0 OR q.items_count = 0)  -- Currently not abandoned
LIMIT 20;

-- Bulk mark as abandoned (uncomment to execute)
SET @bulk_days_old = 2;

UPDATE quote
SET
    is_active = 1,
    reserved_order_id = NULL,
    created_at = DATE_SUB(NOW(), INTERVAL @bulk_days_old DAY),
    updated_at = DATE_SUB(NOW(), INTERVAL @bulk_days_old DAY)
WHERE entity_id IN (1, 2, 3, 4, 5)  -- Replace with actual quote IDs
  AND NOT EXISTS (SELECT 1 FROM sales_order WHERE quote_id = quote.entity_id);
*/
