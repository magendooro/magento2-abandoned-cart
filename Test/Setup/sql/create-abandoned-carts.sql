-- ============================================================
-- Create Abandoned Cart Test Data
-- ============================================================
-- Copyright © Magendoo. All rights reserved.
-- See COPYING.txt for license details.
--
-- This script creates realistic abandoned cart test data including:
-- - Guest carts with email addresses
-- - Customer carts linked to existing customers
-- - Cart items with product references
-- - Billing/shipping addresses
-- - Proper timestamps for abandonment simulation
--
-- Usage:
--   1. Review and update variables below
--   2. Execute in MySQL/MariaDB client
--   3. Verify data with SELECT queries at the end
-- ============================================================

SET @store_id = 1;
SET @days_old = 3;
SET @created_at = DATE_SUB(NOW(), INTERVAL @days_old DAY);
SET @updated_at = DATE_ADD(@created_at, INTERVAL 1 HOUR);

-- ============================================================
-- GUEST ABANDONED CART #1
-- ============================================================
-- Creates a guest cart with 3 items
-- Email: guest.test1@abandonedcart.test
-- ============================================================

INSERT INTO quote (
    store_id,
    created_at,
    updated_at,
    is_active,
    is_virtual,
    items_count,
    items_qty,
    customer_email,
    customer_firstname,
    customer_lastname,
    customer_is_guest,
    base_currency_code,
    store_currency_code,
    quote_currency_code,
    base_to_quote_rate
) VALUES (
    @store_id,
    @created_at,
    @updated_at,
    1,                                      -- is_active
    0,                                      -- is_virtual
    3,                                      -- items_count
    3,                                      -- items_qty
    'guest.test1@abandonedcart.test',      -- customer_email
    'John',                                 -- customer_firstname
    'Doe',                                  -- customer_lastname
    1,                                      -- customer_is_guest
    'USD',                                  -- base_currency_code
    'USD',                                  -- store_currency_code
    'USD',                                  -- quote_currency_code
    1                                       -- base_to_quote_rate
);

SET @guest_quote_id_1 = LAST_INSERT_ID();

-- Add quote items for guest cart #1
-- NOTE: Replace {product_id} and {product_sku} with actual product IDs and SKUs from your database
-- Query to find products: SELECT entity_id, sku, name, price FROM catalog_product_entity cpe
--                         JOIN catalog_product_entity_varchar cpev ON cpe.entity_id = cpev.entity_id
--                         WHERE cpev.attribute_id = (SELECT attribute_id FROM eav_attribute WHERE attribute_code = 'name' AND entity_type_id = 4) LIMIT 10;

-- Item 1
INSERT INTO quote_item (
    quote_id,
    created_at,
    updated_at,
    product_id,
    store_id,
    sku,
    name,
    qty,
    price,
    base_price,
    row_total,
    base_row_total
) VALUES (
    @guest_quote_id_1,
    @created_at,
    @updated_at,
    1,                          -- {product_id} - REPLACE with actual product ID
    @store_id,
    'TEST-PRODUCT-001',         -- {product_sku} - REPLACE with actual SKU
    'Test Product 1',           -- Product name
    1,                          -- qty
    29.99,                      -- price
    29.99,                      -- base_price
    29.99,                      -- row_total
    29.99                       -- base_row_total
);

-- Item 2
INSERT INTO quote_item (
    quote_id,
    created_at,
    updated_at,
    product_id,
    store_id,
    sku,
    name,
    qty,
    price,
    base_price,
    row_total,
    base_row_total
) VALUES (
    @guest_quote_id_1,
    @created_at,
    @updated_at,
    2,                          -- {product_id} - REPLACE with actual product ID
    @store_id,
    'TEST-PRODUCT-002',         -- {product_sku} - REPLACE with actual SKU
    'Test Product 2',           -- Product name
    1,                          -- qty
    49.99,                      -- price
    49.99,                      -- base_price
    49.99,                      -- row_total
    49.99                       -- base_row_total
);

-- Item 3
INSERT INTO quote_item (
    quote_id,
    created_at,
    updated_at,
    product_id,
    store_id,
    sku,
    name,
    qty,
    price,
    base_price,
    row_total,
    base_row_total
) VALUES (
    @guest_quote_id_1,
    @created_at,
    @updated_at,
    3,                          -- {product_id} - REPLACE with actual product ID
    @store_id,
    'TEST-PRODUCT-003',         -- {product_sku} - REPLACE with actual SKU
    'Test Product 3',           -- Product name
    1,                          -- qty
    19.99,                      -- price
    19.99,                      -- base_price
    19.99,                      -- row_total
    19.99                       -- base_row_total
);

-- Add billing address for guest cart #1
INSERT INTO quote_address (
    quote_id,
    created_at,
    updated_at,
    address_type,
    email,
    firstname,
    lastname,
    street,
    city,
    region,
    region_id,
    postcode,
    country_id,
    telephone
) VALUES (
    @guest_quote_id_1,
    @created_at,
    @updated_at,
    'billing',
    'guest.test1@abandonedcart.test',
    'John',
    'Doe',
    '123 Test Street',
    'Los Angeles',
    'California',
    12,                         -- California region_id
    '90001',
    'US',
    '555-0100'
);

-- Update quote totals
UPDATE quote
SET
    base_subtotal = 99.97,
    subtotal = 99.97,
    base_grand_total = 99.97,
    grand_total = 99.97
WHERE entity_id = @guest_quote_id_1;

-- ============================================================
-- GUEST ABANDONED CART #2
-- ============================================================
-- Creates another guest cart with different items
-- Email: guest.test2@abandonedcart.test
-- ============================================================

INSERT INTO quote (
    store_id,
    created_at,
    updated_at,
    is_active,
    is_virtual,
    items_count,
    items_qty,
    customer_email,
    customer_firstname,
    customer_lastname,
    customer_is_guest,
    base_currency_code,
    store_currency_code,
    quote_currency_code,
    base_to_quote_rate
) VALUES (
    @store_id,
    DATE_SUB(NOW(), INTERVAL (@days_old + 1) DAY),  -- Older cart
    DATE_SUB(NOW(), INTERVAL (@days_old + 1) DAY),
    1,
    0,
    2,                                      -- items_count
    2,                                      -- items_qty
    'guest.test2@abandonedcart.test',
    'Jane',
    'Smith',
    1,
    'USD',
    'USD',
    'USD',
    1
);

SET @guest_quote_id_2 = LAST_INSERT_ID();

-- Add items for guest cart #2
INSERT INTO quote_item (
    quote_id,
    created_at,
    updated_at,
    product_id,
    store_id,
    sku,
    name,
    qty,
    price,
    base_price,
    row_total,
    base_row_total
) VALUES (
    @guest_quote_id_2,
    DATE_SUB(NOW(), INTERVAL (@days_old + 1) DAY),
    DATE_SUB(NOW(), INTERVAL (@days_old + 1) DAY),
    4,                          -- {product_id} - REPLACE
    @store_id,
    'TEST-PRODUCT-004',         -- {product_sku} - REPLACE
    'Premium Product',
    1,
    149.99,
    149.99,
    149.99,
    149.99
);

UPDATE quote
SET
    base_subtotal = 149.99,
    subtotal = 149.99,
    base_grand_total = 149.99,
    grand_total = 149.99
WHERE entity_id = @guest_quote_id_2;

-- ============================================================
-- CUSTOMER ABANDONED CART
-- ============================================================
-- Creates a cart linked to an existing customer
-- NOTE: Replace {customer_id} with actual customer ID
-- Query to find customers: SELECT entity_id, email, firstname, lastname FROM customer_entity LIMIT 5;
-- ============================================================

SET @customer_id = 1;  -- REPLACE with actual customer ID

-- Get customer details
SELECT
    @customer_email := email,
    @customer_firstname := IFNULL(
        (SELECT value FROM customer_entity_varchar
         WHERE entity_id = ce.entity_id
         AND attribute_id = (SELECT attribute_id FROM eav_attribute WHERE attribute_code = 'firstname' AND entity_type_id = 1)
         LIMIT 1),
        'Customer'
    ),
    @customer_lastname := IFNULL(
        (SELECT value FROM customer_entity_varchar
         WHERE entity_id = ce.entity_id
         AND attribute_id = (SELECT attribute_id FROM eav_attribute WHERE attribute_code = 'lastname' AND entity_type_id = 1)
         LIMIT 1),
        'Test'
    )
FROM customer_entity ce
WHERE entity_id = @customer_id;

INSERT INTO quote (
    store_id,
    created_at,
    updated_at,
    is_active,
    is_virtual,
    items_count,
    items_qty,
    customer_id,
    customer_email,
    customer_firstname,
    customer_lastname,
    customer_is_guest,
    base_currency_code,
    store_currency_code,
    quote_currency_code,
    base_to_quote_rate
) VALUES (
    @store_id,
    @created_at,
    @updated_at,
    1,
    0,
    2,
    3,                          -- items_qty (different from count due to quantities)
    @customer_id,
    @customer_email,
    @customer_firstname,
    @customer_lastname,
    0,                          -- Not a guest
    'USD',
    'USD',
    'USD',
    1
);

SET @customer_quote_id = LAST_INSERT_ID();

-- Add items for customer cart
INSERT INTO quote_item (
    quote_id,
    created_at,
    updated_at,
    product_id,
    store_id,
    sku,
    name,
    qty,
    price,
    base_price,
    row_total,
    base_row_total
) VALUES (
    @customer_quote_id,
    @created_at,
    @updated_at,
    1,                          -- {product_id} - REPLACE
    @store_id,
    'TEST-PRODUCT-001',         -- {product_sku} - REPLACE
    'Test Product 1',
    2,                          -- qty = 2
    29.99,
    29.99,
    59.98,                      -- 2 * 29.99
    59.98
);

INSERT INTO quote_item (
    quote_id,
    created_at,
    updated_at,
    product_id,
    store_id,
    sku,
    name,
    qty,
    price,
    base_price,
    row_total,
    base_row_total
) VALUES (
    @customer_quote_id,
    @created_at,
    @updated_at,
    5,                          -- {product_id} - REPLACE
    @store_id,
    'TEST-PRODUCT-005',         -- {product_sku} - REPLACE
    'Another Product',
    1,
    79.99,
    79.99,
    79.99,
    79.99
);

UPDATE quote
SET
    base_subtotal = 139.97,
    subtotal = 139.97,
    base_grand_total = 139.97,
    grand_total = 139.97
WHERE entity_id = @customer_quote_id;

-- ============================================================
-- VERIFICATION QUERIES
-- ============================================================

SELECT '=== Created Abandoned Carts ===' AS '';

SELECT
    q.entity_id AS quote_id,
    q.customer_email,
    q.customer_firstname,
    q.customer_lastname,
    IF(q.customer_is_guest = 1, 'Guest', 'Customer') AS type,
    q.items_count,
    q.items_qty,
    CONCAT('$', FORMAT(q.grand_total, 2)) AS total,
    q.created_at,
    DATEDIFF(NOW(), q.created_at) AS days_old
FROM quote q
WHERE q.entity_id IN (@guest_quote_id_1, @guest_quote_id_2, @customer_quote_id)
ORDER BY q.entity_id;

SELECT '=== Quote Items ===' AS '';

SELECT
    qi.quote_id,
    qi.item_id,
    qi.sku,
    qi.name,
    qi.qty,
    CONCAT('$', FORMAT(qi.price, 2)) AS price,
    CONCAT('$', FORMAT(qi.row_total, 2)) AS row_total
FROM quote_item qi
WHERE qi.quote_id IN (@guest_quote_id_1, @guest_quote_id_2, @customer_quote_id)
ORDER BY qi.quote_id, qi.item_id;

-- ============================================================
-- CLEANUP (if needed)
-- ============================================================
-- Uncomment to remove created test data:
-- DELETE FROM quote_address WHERE quote_id IN (@guest_quote_id_1, @guest_quote_id_2, @customer_quote_id);
-- DELETE FROM quote_item WHERE quote_id IN (@guest_quote_id_1, @guest_quote_id_2, @customer_quote_id);
-- DELETE FROM quote WHERE entity_id IN (@guest_quote_id_1, @guest_quote_id_2, @customer_quote_id);
