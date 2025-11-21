-- ============================================================================
-- Create Sample Abandoned Carts for Testing
-- ============================================================================
-- This script creates 10 abandoned carts (5 guest, 5 customer) with backdated
-- timestamps so they can be immediately retrieved by the API
-- ============================================================================

-- Cleanup existing test data
DELETE FROM quote WHERE customer_email LIKE '%abandonedcart.test%';
DELETE FROM customer_entity WHERE email LIKE '%abandonedcart.test%';

-- Insert 5 test customers
INSERT INTO customer_entity
    (website_id, email, group_id, store_id, created_at, updated_at, is_active, firstname, lastname)
VALUES
    (1, 'customer1@abandonedcart.test', 1, 1, DATE_SUB(NOW(), INTERVAL 30 DAY), NOW(), 1, 'Test', 'Customer1'),
    (1, 'customer2@abandonedcart.test', 1, 1, DATE_SUB(NOW(), INTERVAL 30 DAY), NOW(), 1, 'Test', 'Customer2'),
    (1, 'customer3@abandonedcart.test', 1, 1, DATE_SUB(NOW(), INTERVAL 30 DAY), NOW(), 1, 'Test', 'Customer3'),
    (1, 'customer4@abandonedcart.test', 1, 1, DATE_SUB(NOW(), INTERVAL 30 DAY), NOW(), 1, 'Test', 'Customer4'),
    (1, 'customer5@abandonedcart.test', 1, 1, DATE_SUB(NOW(), INTERVAL 30 DAY), NOW(), 1, 'Test', 'Customer5');

-- Get the customer IDs (will use these for customer carts)
SET @customer1_id = (SELECT entity_id FROM customer_entity WHERE email = 'customer1@abandonedcart.test');
SET @customer2_id = (SELECT entity_id FROM customer_entity WHERE email = 'customer2@abandonedcart.test');
SET @customer3_id = (SELECT entity_id FROM customer_entity WHERE email = 'customer3@abandonedcart.test');
SET @customer4_id = (SELECT entity_id FROM customer_entity WHERE email = 'customer4@abandonedcart.test');
SET @customer5_id = (SELECT entity_id FROM customer_entity WHERE email = 'customer5@abandonedcart.test');

-- Insert 5 guest carts (2 days old, 3 days old, 5 days old, 1 week old, 2 weeks old)
INSERT INTO quote
    (store_id, created_at, updated_at, is_active, is_virtual, items_count, items_qty,
     customer_is_guest, customer_email, grand_total, base_grand_total,
     base_currency_code, quote_currency_code)
VALUES
    -- Guest cart 1: 2 days old, $125.50
    (1, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), 1, 0, 3, 3,
     1, 'guest1@abandonedcart.test', 125.50, 125.50, 'USD', 'USD'),

    -- Guest cart 2: 3 days old, $89.99
    (1, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY), 1, 0, 2, 2,
     1, 'guest2@abandonedcart.test', 89.99, 89.99, 'USD', 'USD'),

    -- Guest cart 3: 5 days old, $299.00
    (1, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), 1, 0, 5, 5,
     1, 'guest3@abandonedcart.test', 299.00, 299.00, 'USD', 'USD'),

    -- Guest cart 4: 1 week old, $45.00
    (1, DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY), 1, 0, 1, 1,
     1, 'guest4@abandonedcart.test', 45.00, 45.00, 'USD', 'USD'),

    -- Guest cart 5: 2 weeks old, $567.89
    (1, DATE_SUB(NOW(), INTERVAL 14 DAY), DATE_SUB(NOW(), INTERVAL 14 DAY), 1, 0, 4, 4,
     1, 'guest5@abandonedcart.test', 567.89, 567.89, 'USD', 'USD');

-- Insert 5 customer carts (2 days old, 3 days old, 5 days old, 1 week old, 2 weeks old)
INSERT INTO quote
    (store_id, created_at, updated_at, is_active, is_virtual, items_count, items_qty,
     customer_id, customer_is_guest, customer_email, customer_firstname, customer_lastname,
     grand_total, base_grand_total, base_currency_code, quote_currency_code)
VALUES
    -- Customer cart 1: 2 days old, $199.99
    (1, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), 1, 0, 2, 2,
     @customer1_id, 0, 'customer1@abandonedcart.test', 'Test', 'Customer1',
     199.99, 199.99, 'USD', 'USD'),

    -- Customer cart 2: 3 days old, $350.00
    (1, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY), 1, 0, 3, 3,
     @customer2_id, 0, 'customer2@abandonedcart.test', 'Test', 'Customer2',
     350.00, 350.00, 'USD', 'USD'),

    -- Customer cart 3: 5 days old, $75.50
    (1, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), 1, 0, 1, 1,
     @customer3_id, 0, 'customer3@abandonedcart.test', 'Test', 'Customer3',
     75.50, 75.50, 'USD', 'USD'),

    -- Customer cart 4: 1 week old, $420.00
    (1, DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY), 1, 0, 4, 4,
     @customer4_id, 0, 'customer4@abandonedcart.test', 'Test', 'Customer4',
     420.00, 420.00, 'USD', 'USD'),

    -- Customer cart 5: 2 weeks old, $99.99
    (1, DATE_SUB(NOW(), INTERVAL 14 DAY), DATE_SUB(NOW(), INTERVAL 14 DAY), 1, 0, 2, 2,
     @customer5_id, 0, 'customer5@abandonedcart.test', 'Test', 'Customer5',
     99.99, 99.99, 'USD', 'USD');

-- Display summary
SELECT 'Sample Abandoned Carts Created!' as Status;
SELECT
    CASE
        WHEN customer_is_guest = 1 THEN 'Guest'
        ELSE 'Customer'
    END as Type,
    entity_id as QuoteID,
    customer_email as Email,
    items_count as Items,
    CONCAT('$', FORMAT(grand_total, 2)) as Total,
    CONCAT(DATEDIFF(NOW(), created_at), ' days old') as Age
FROM quote
WHERE customer_email LIKE '%abandonedcart.test%'
ORDER BY created_at DESC;

SELECT
    CONCAT('Total Abandoned Carts: ', COUNT(*)) as Summary,
    CONCAT('Total Value: $', FORMAT(SUM(grand_total), 2)) as TotalValue
FROM quote
WHERE customer_email LIKE '%abandonedcart.test%';
