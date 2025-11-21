-- ============================================================
-- Update Cart Timestamps to Simulate Abandonment
-- ============================================================
-- Copyright © Magendoo. All rights reserved.
-- See COPYING.txt for license details.
--
-- This script updates existing quote timestamps to simulate
-- abandoned carts by backdating their creation time.
--
-- Usage:
--   1. Find quote ID you want to mark as abandoned
--   2. Set @quote_id variable
--   3. Set @days_old to how many days to backdate
--   4. Execute the script
--
-- Example:
--   SET @quote_id = 123;
--   SET @days_old = 3;
--   SOURCE update-cart-timestamps.sql
-- ============================================================

-- ============================================================
-- CONFIGURATION VARIABLES
-- ============================================================
-- Set these variables before running the script

SET @quote_id = 0;          -- REPLACE with actual quote ID
SET @days_old = 2;          -- Number of days to backdate the cart

-- ============================================================
-- CALCULATE TIMESTAMPS
-- ============================================================

SET @new_created_at = DATE_SUB(NOW(), INTERVAL @days_old DAY);
SET @new_updated_at = DATE_ADD(@new_created_at, INTERVAL 30 MINUTE);

-- ============================================================
-- VALIDATION
-- ============================================================

-- Check if quote exists
SELECT
    CASE
        WHEN COUNT(*) = 0 THEN
            CONCAT('ERROR: Quote ID ', @quote_id, ' does not exist')
        WHEN is_active = 0 THEN
            CONCAT('WARNING: Quote ID ', @quote_id, ' is not active (already converted to order?)')
        WHEN items_count = 0 THEN
            CONCAT('WARNING: Quote ID ', @quote_id, ' has no items')
        ELSE
            CONCAT('OK: Quote ID ', @quote_id, ' can be backdated')
    END AS validation_status,
    entity_id AS quote_id,
    customer_email,
    is_active,
    items_count,
    created_at AS current_created_at,
    updated_at AS current_updated_at
FROM quote
WHERE entity_id = @quote_id;

-- ============================================================
-- PREVIEW CHANGES
-- ============================================================

SELECT '=== Preview of Changes ===' AS '';

SELECT
    @quote_id AS quote_id,
    created_at AS old_created_at,
    @new_created_at AS new_created_at,
    updated_at AS old_updated_at,
    @new_updated_at AS new_updated_at,
    CONCAT(@days_old, ' days') AS age_to_set,
    customer_email
FROM quote
WHERE entity_id = @quote_id;

-- ============================================================
-- APPLY CHANGES
-- ============================================================

-- Uncomment the following UPDATE statement to apply changes:
/*
UPDATE quote
SET
    created_at = @new_created_at,
    updated_at = @new_updated_at
WHERE entity_id = @quote_id;

-- Also update quote items timestamps to match
UPDATE quote_item
SET
    created_at = @new_created_at,
    updated_at = @new_updated_at
WHERE quote_id = @quote_id;

-- Update quote addresses timestamps to match
UPDATE quote_address
SET
    created_at = @new_created_at,
    updated_at = @new_updated_at
WHERE quote_id = @quote_id;

SELECT CONCAT('✓ Successfully backdated quote ', @quote_id, ' by ', @days_old, ' days') AS result;
*/

-- ============================================================
-- VERIFICATION QUERY
-- ============================================================
-- Run this after applying changes to verify

/*
SELECT
    entity_id AS quote_id,
    customer_email,
    created_at,
    updated_at,
    DATEDIFF(NOW(), created_at) AS days_old,
    is_active,
    items_count,
    CONCAT('$', FORMAT(grand_total, 2)) AS total
FROM quote
WHERE entity_id = @quote_id;
*/

-- ============================================================
-- BULK UPDATE MULTIPLE QUOTES
-- ============================================================
-- Use this to backdate multiple quotes at once
-- Example: Backdate all active quotes created today

/*
-- Set configuration
SET @bulk_days_old = 3;
SET @bulk_created_at = DATE_SUB(NOW(), INTERVAL @bulk_days_old DAY);
SET @bulk_updated_at = DATE_ADD(@bulk_created_at, INTERVAL 1 HOUR);

-- Preview which quotes will be affected
SELECT
    entity_id,
    customer_email,
    created_at,
    items_count,
    grand_total
FROM quote
WHERE is_active = 1
  AND items_count > 0
  AND DATE(created_at) = CURDATE()  -- Today only
LIMIT 10;

-- Apply bulk update (uncomment to execute)
UPDATE quote
SET
    created_at = @bulk_created_at,
    updated_at = @bulk_updated_at
WHERE is_active = 1
  AND items_count > 0
  AND DATE(created_at) = CURDATE();

UPDATE quote_item qi
INNER JOIN quote q ON qi.quote_id = q.entity_id
SET
    qi.created_at = @bulk_created_at,
    qi.updated_at = @bulk_updated_at
WHERE q.is_active = 1
  AND q.items_count > 0
  AND DATE(q.created_at) = CURDATE();
*/

-- ============================================================
-- USAGE EXAMPLES
-- ============================================================

-- Example 1: Backdate a specific quote by 3 days
-- SET @quote_id = 123;
-- SET @days_old = 3;
-- [Then run the UPDATE statements above]

-- Example 2: Backdate by 1 week
-- SET @quote_id = 456;
-- SET @days_old = 7;
-- [Then run the UPDATE statements above]

-- Example 3: Find recent quotes to backdate
-- SELECT entity_id, customer_email, created_at, items_count, grand_total
-- FROM quote
-- WHERE is_active = 1
--   AND items_count > 0
--   AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
-- ORDER BY created_at DESC
-- LIMIT 10;
