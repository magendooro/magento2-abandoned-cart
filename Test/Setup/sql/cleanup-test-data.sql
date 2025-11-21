-- ============================================================
-- Cleanup Abandoned Cart Test Data
-- ============================================================
-- Copyright © Magendoo. All rights reserved.
-- See COPYING.txt for license details.
--
-- This script removes all test data created for abandoned cart testing.
-- It identifies test data by email domain pattern and SKU prefix.
--
-- CAUTION: This will permanently delete data. Always backup first!
--
-- Usage:
--   1. Review the preview queries
--   2. Uncomment DELETE statements when ready
--   3. Execute the script
--   4. Verify with the verification queries
-- ============================================================

-- ============================================================
-- CONFIGURATION
-- ============================================================

-- Test data identification patterns
SET @test_email_domain = '%@abandonedcart.test';
SET @test_product_prefix = 'TEST-ABANDONED-%';

-- ============================================================
-- PREVIEW: What will be deleted
-- ============================================================

SELECT '=== Preview: Test Quotes to Delete ===' AS '';

SELECT
    q.entity_id AS quote_id,
    q.customer_email,
    q.customer_firstname,
    q.customer_lastname,
    IF(q.customer_is_guest = 1, 'Guest', 'Customer') AS type,
    q.items_count,
    CONCAT('$', FORMAT(q.grand_total, 2)) AS total,
    q.created_at
FROM quote q
WHERE q.customer_email LIKE @test_email_domain
ORDER BY q.entity_id;

SET @quotes_to_delete = (
    SELECT COUNT(*)
    FROM quote
    WHERE customer_email LIKE @test_email_domain
);

SELECT CONCAT('Total quotes to delete: ', @quotes_to_delete) AS summary;

-- ============================================================

SELECT '=== Preview: Test Customers to Delete ===' AS '';

SELECT
    ce.entity_id AS customer_id,
    ce.email,
    (SELECT value FROM customer_entity_varchar cev
     WHERE cev.entity_id = ce.entity_id
     AND cev.attribute_id = (SELECT attribute_id FROM eav_attribute
                              WHERE attribute_code = 'firstname'
                              AND entity_type_id = 1)
     LIMIT 1) AS firstname,
    (SELECT value FROM customer_entity_varchar cev
     WHERE cev.entity_id = ce.entity_id
     AND cev.attribute_id = (SELECT attribute_id FROM eav_attribute
                              WHERE attribute_code = 'lastname'
                              AND entity_type_id = 1)
     LIMIT 1) AS lastname,
    ce.created_at
FROM customer_entity ce
WHERE ce.email LIKE @test_email_domain
ORDER BY ce.entity_id;

SET @customers_to_delete = (
    SELECT COUNT(*)
    FROM customer_entity
    WHERE email LIKE @test_email_domain
);

SELECT CONCAT('Total customers to delete: ', @customers_to_delete) AS summary;

-- ============================================================

SELECT '=== Preview: Test Products to Delete ===' AS '';

SELECT
    cpe.entity_id AS product_id,
    cpe.sku,
    (SELECT value FROM catalog_product_entity_varchar cpev
     WHERE cpev.entity_id = cpe.entity_id
     AND cpev.attribute_id = (SELECT attribute_id FROM eav_attribute
                               WHERE attribute_code = 'name'
                               AND entity_type_id = 4)
     LIMIT 1) AS name,
    cpe.created_at
FROM catalog_product_entity cpe
WHERE cpe.sku LIKE @test_product_prefix
ORDER BY cpe.entity_id;

SET @products_to_delete = (
    SELECT COUNT(*)
    FROM catalog_product_entity
    WHERE sku LIKE @test_product_prefix
);

SELECT CONCAT('Total products to delete: ', @products_to_delete) AS summary;

-- ============================================================

SELECT '=== Preview: Test Newsletter Subscribers to Delete ===' AS '';

SELECT
    ns.subscriber_id,
    ns.subscriber_email,
    ns.subscriber_status,
    ns.subscriber_confirm_code
FROM newsletter_subscriber ns
WHERE ns.subscriber_email LIKE @test_email_domain
ORDER BY ns.subscriber_id;

SET @subscribers_to_delete = (
    SELECT COUNT(*)
    FROM newsletter_subscriber
    WHERE subscriber_email LIKE @test_email_domain
);

SELECT CONCAT('Total subscribers to delete: ', @subscribers_to_delete) AS summary;

-- ============================================================
-- CLEANUP EXECUTION
-- ============================================================
-- Uncomment the DELETE statements below to execute cleanup
-- CAUTION: This action is irreversible!
-- ============================================================

/*
-- Start transaction for safety
START TRANSACTION;

-- ============================================================
-- STEP 1: Delete Quote Related Data
-- ============================================================

-- Delete quote addresses
DELETE FROM quote_address
WHERE quote_id IN (
    SELECT entity_id FROM quote
    WHERE customer_email LIKE @test_email_domain
);

SELECT CONCAT('✓ Deleted quote addresses') AS result;

-- Delete quote items
DELETE FROM quote_item
WHERE quote_id IN (
    SELECT entity_id FROM quote
    WHERE customer_email LIKE @test_email_domain
);

SELECT CONCAT('✓ Deleted quote items') AS result;

-- Delete quote payments
DELETE FROM quote_payment
WHERE quote_id IN (
    SELECT entity_id FROM quote
    WHERE customer_email LIKE @test_email_domain
);

SELECT CONCAT('✓ Deleted quote payments') AS result;

-- Delete quotes
DELETE FROM quote
WHERE customer_email LIKE @test_email_domain;

SELECT CONCAT('✓ Deleted ', ROW_COUNT(), ' test quotes') AS result;

-- ============================================================
-- STEP 2: Delete Customer Related Data
-- ============================================================

-- Get customer IDs to delete
CREATE TEMPORARY TABLE temp_customers_to_delete AS
SELECT entity_id
FROM customer_entity
WHERE email LIKE @test_email_domain;

-- Delete customer address entities
DELETE FROM customer_address_entity
WHERE parent_id IN (SELECT entity_id FROM temp_customers_to_delete);

SELECT CONCAT('✓ Deleted customer addresses') AS result;

-- Delete customer entity varchar attributes
DELETE FROM customer_entity_varchar
WHERE entity_id IN (SELECT entity_id FROM temp_customers_to_delete);

-- Delete customer entity int attributes
DELETE FROM customer_entity_int
WHERE entity_id IN (SELECT entity_id FROM temp_customers_to_delete);

-- Delete customer entity text attributes
DELETE FROM customer_entity_text
WHERE entity_id IN (SELECT entity_id FROM temp_customers_to_delete);

-- Delete customer entity datetime attributes
DELETE FROM customer_entity_datetime
WHERE entity_id IN (SELECT entity_id FROM temp_customers_to_delete);

-- Delete customer entity decimal attributes
DELETE FROM customer_entity_decimal
WHERE entity_id IN (SELECT entity_id FROM temp_customers_to_delete);

SELECT CONCAT('✓ Deleted customer attributes') AS result;

-- Delete customer log
DELETE FROM customer_log
WHERE customer_id IN (SELECT entity_id FROM temp_customers_to_delete);

SELECT CONCAT('✓ Deleted customer logs') AS result;

-- Delete customers
DELETE FROM customer_entity
WHERE entity_id IN (SELECT entity_id FROM temp_customers_to_delete);

SELECT CONCAT('✓ Deleted ', ROW_COUNT(), ' test customers') AS result;

DROP TEMPORARY TABLE temp_customers_to_delete;

-- ============================================================
-- STEP 3: Delete Product Related Data
-- ============================================================

-- Get product IDs to delete
CREATE TEMPORARY TABLE temp_products_to_delete AS
SELECT entity_id
FROM catalog_product_entity
WHERE sku LIKE @test_product_prefix;

-- Delete product attributes
DELETE FROM catalog_product_entity_varchar
WHERE entity_id IN (SELECT entity_id FROM temp_products_to_delete);

DELETE FROM catalog_product_entity_int
WHERE entity_id IN (SELECT entity_id FROM temp_products_to_delete);

DELETE FROM catalog_product_entity_text
WHERE entity_id IN (SELECT entity_id FROM temp_products_to_delete);

DELETE FROM catalog_product_entity_datetime
WHERE entity_id IN (SELECT entity_id FROM temp_products_to_delete);

DELETE FROM catalog_product_entity_decimal
WHERE entity_id IN (SELECT entity_id FROM temp_products_to_delete);

SELECT CONCAT('✓ Deleted product attributes') AS result;

-- Delete product stock
DELETE FROM cataloginventory_stock_item
WHERE product_id IN (SELECT entity_id FROM temp_products_to_delete);

SELECT CONCAT('✓ Deleted product stock data') AS result;

-- Delete product website associations
DELETE FROM catalog_product_website
WHERE product_id IN (SELECT entity_id FROM temp_products_to_delete);

-- Delete product category associations
DELETE FROM catalog_category_product
WHERE product_id IN (SELECT entity_id FROM temp_products_to_delete);

-- Delete products
DELETE FROM catalog_product_entity
WHERE entity_id IN (SELECT entity_id FROM temp_products_to_delete);

SELECT CONCAT('✓ Deleted ', ROW_COUNT(), ' test products') AS result;

DROP TEMPORARY TABLE temp_products_to_delete;

-- ============================================================
-- STEP 4: Delete Newsletter Subscribers
-- ============================================================

DELETE FROM newsletter_subscriber
WHERE subscriber_email LIKE @test_email_domain;

SELECT CONCAT('✓ Deleted ', ROW_COUNT(), ' test subscribers') AS result;

-- ============================================================
-- STEP 5: Commit Changes
-- ============================================================

-- Review the results above. If everything looks correct, commit:
COMMIT;
-- Or rollback if something went wrong:
-- ROLLBACK;

SELECT '=== Cleanup Complete ===' AS '';
SELECT CONCAT('✓ All test data has been removed') AS result;

*/

-- ============================================================
-- VERIFICATION QUERIES (run after cleanup)
-- ============================================================

/*
SELECT '=== Verification: Remaining Test Data ===' AS '';

-- Check for remaining test quotes
SELECT
    CONCAT('Test quotes remaining: ', COUNT(*)) AS check_quotes
FROM quote
WHERE customer_email LIKE @test_email_domain;

-- Check for remaining test customers
SELECT
    CONCAT('Test customers remaining: ', COUNT(*)) AS check_customers
FROM customer_entity
WHERE email LIKE @test_email_domain;

-- Check for remaining test products
SELECT
    CONCAT('Test products remaining: ', COUNT(*)) AS check_products
FROM catalog_product_entity
WHERE sku LIKE @test_product_prefix;

-- Check for remaining test subscribers
SELECT
    CONCAT('Test subscribers remaining: ', COUNT(*)) AS check_subscribers
FROM newsletter_subscriber
WHERE subscriber_email LIKE @test_email_domain;

-- All counts should be 0
*/

-- ============================================================
-- ALTERNATIVE: Cleanup by Date Range
-- ============================================================
-- Use this if you want to delete test data created in a specific time range

/*
SET @cleanup_start_date = '2025-01-01 00:00:00';
SET @cleanup_end_date = '2025-12-31 23:59:59';

-- Preview quotes in date range
SELECT
    entity_id,
    customer_email,
    created_at,
    items_count,
    grand_total
FROM quote
WHERE customer_email LIKE @test_email_domain
  AND created_at BETWEEN @cleanup_start_date AND @cleanup_end_date;

-- Delete (uncomment to execute)
-- DELETE FROM quote_address WHERE quote_id IN (...);
-- DELETE FROM quote_item WHERE quote_id IN (...);
-- DELETE FROM quote WHERE customer_email LIKE @test_email_domain
--   AND created_at BETWEEN @cleanup_start_date AND @cleanup_end_date;
*/

-- ============================================================
-- ALTERNATIVE: Cleanup by Quote IDs
-- ============================================================
-- Use this if you want to delete specific quotes by ID

/*
SET @quote_ids_to_delete = '1,2,3,4,5';  -- Comma-separated list

-- Preview
SELECT entity_id, customer_email, created_at, items_count, grand_total
FROM quote
WHERE FIND_IN_SET(entity_id, @quote_ids_to_delete);

-- Delete (uncomment to execute)
-- DELETE FROM quote_address WHERE FIND_IN_SET(quote_id, @quote_ids_to_delete);
-- DELETE FROM quote_item WHERE FIND_IN_SET(quote_id, @quote_ids_to_delete);
-- DELETE FROM quote WHERE FIND_IN_SET(entity_id, @quote_ids_to_delete);
*/
