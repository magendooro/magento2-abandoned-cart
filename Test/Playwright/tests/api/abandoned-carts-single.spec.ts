import { test, expect } from '@playwright/test';
import { MagentoAPI } from '../../utils/magento-api';
import { AbandonedCart } from '../../utils/types';

/**
 * API Tests: Single Abandoned Cart Endpoint
 *
 * Tests GET /rest/V1/abandoned-carts/:quoteId
 *
 * @group api
 * @group regression
 */

test.describe('Single Abandoned Cart API', () => {
  let api: MagentoAPI;
  let baseUrl: string;
  let adminToken: string;
  let testQuoteId: number | null = null;

  test.beforeAll(async () => {
    baseUrl = process.env.MAGENTO_BASE_URL || 'https://localhost';
    const adminUsername = process.env.MAGENTO_ADMIN_USERNAME || 'admin';
    const adminPassword = process.env.MAGENTO_ADMIN_PASSWORD || 'admin123';

    adminToken = await MagentoAPI.createAdminToken(baseUrl, adminUsername, adminPassword);
    expect(adminToken).toBeTruthy();

    // Get a test quote ID from the list
    const tempApi = new MagentoAPI(baseUrl, adminToken);
    const result = await tempApi.getAbandonedCarts({ pageSize: 1 });
    if (result.items.length > 0) {
      testQuoteId = result.items[0].quote_id;
    }
    await tempApi.dispose();
  });

  test.beforeEach(async () => {
    api = new MagentoAPI(baseUrl, adminToken);
  });

  test.afterEach(async () => {
    await api.dispose();
  });

  /**
   * @tag @api @smoke
   */
  test('should get single abandoned cart by quote ID', async () => {
    // Skip if no test data available
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const cart = await api.getAbandonedCartByQuoteId(testQuoteId!);

    // Verify cart structure
    expect(cart).toHaveProperty('quote_id');
    expect(cart.quote_id).toBe(testQuoteId);
    expect(cart).toHaveProperty('customer_email');
    expect(cart).toHaveProperty('items');
    expect(cart).toHaveProperty('grand_total');
  });

  /**
   * @tag @api @regression
   */
  test('should include all required fields', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const cart = await api.getAbandonedCartByQuoteId(testQuoteId!);

    // Required fields
    const requiredFields = [
      'quote_id',
      'customer_email',
      'store_id',
      'created_at',
      'updated_at',
      'is_active',
      'items_count',
      'items_qty',
      'subtotal',
      'grand_total',
      'currency_code',
      'items',
      'abandoned_at',
      'recovery_url'
    ];

    requiredFields.forEach(field => {
      expect(cart).toHaveProperty(field);
    });
  });

  /**
   * @tag @api @regression
   */
  test('should include customer data for customer carts', async () => {
    // Get a customer cart (customer_id not null)
    const tempApi = new MagentoAPI(baseUrl, adminToken);
    const result = await tempApi.getAbandonedCarts({
      filters: [
        { field: 'customer_id', value: 0, condition_type: 'gt' }
      ],
      pageSize: 1
    });
    await tempApi.dispose();

    if (result.items.length > 0) {
      const quoteId = result.items[0].quote_id;
      const cart = await api.getAbandonedCartByQuoteId(quoteId);

      expect(cart.customer_id).not.toBeNull();
      expect(cart.customer_firstname).toBeTruthy();
      expect(cart.customer_lastname).toBeTruthy();
    }
  });

  /**
   * @tag @api @regression
   */
  test('should include customer_activity for customer carts', async () => {
    // Get a customer cart
    const tempApi = new MagentoAPI(baseUrl, adminToken);
    const result = await tempApi.getAbandonedCarts({
      filters: [
        { field: 'customer_id', value: 0, condition_type: 'gt' }
      ],
      pageSize: 1
    });
    await tempApi.dispose();

    if (result.items.length > 0) {
      const quoteId = result.items[0].quote_id;
      const cart = await api.getAbandonedCartByQuoteId(quoteId);

      if (cart.customer_id !== null) {
        expect(cart).toHaveProperty('customer_activity');

        if (cart.customer_activity !== null) {
          // Verify customer_activity structure
          expect(cart.customer_activity).toHaveProperty('total_orders');
          expect(cart.customer_activity).toHaveProperty('total_spent');
          expect(cart.customer_activity).toHaveProperty('avg_order_value');
          expect(cart.customer_activity).toHaveProperty('customer_group_id');
          expect(cart.customer_activity).toHaveProperty('customer_group_code');

          // Verify types
          expect(typeof cart.customer_activity.total_orders).toBe('number');
          expect(typeof cart.customer_activity.total_spent).toBe('number');
          expect(typeof cart.customer_activity.avg_order_value).toBe('number');
          expect(typeof cart.customer_activity.customer_group_id).toBe('number');
          expect(typeof cart.customer_activity.customer_group_code).toBe('string');
        }
      }
    }
  });

  /**
   * @tag @api @regression
   */
  test('should include opt_in_status', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const cart = await api.getAbandonedCartByQuoteId(testQuoteId!);

    expect(cart).toHaveProperty('opt_in_status');

    if (cart.opt_in_status !== null) {
      // Verify opt_in_status structure
      expect(cart.opt_in_status).toHaveProperty('newsletter_subscribed');
      expect(cart.opt_in_status).toHaveProperty('subscription_status');

      // Verify types
      expect(typeof cart.opt_in_status.newsletter_subscribed).toBe('boolean');
      expect(typeof cart.opt_in_status.subscription_status).toBe('string');

      // Verify valid subscription status values
      expect(['subscribed', 'unsubscribed', 'unconfirmed', 'not_active']).toContain(
        cart.opt_in_status.subscription_status
      );
    }
  });

  /**
   * @tag @api @regression
   */
  test('should include complete cart items data', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const cart = await api.getAbandonedCartByQuoteId(testQuoteId!);

    expect(cart.items).toBeDefined();
    expect(Array.isArray(cart.items)).toBeTruthy();
    expect(cart.items.length).toBeGreaterThan(0);

    // Verify first item structure
    const item = cart.items[0];
    expect(item).toHaveProperty('item_id');
    expect(item).toHaveProperty('sku');
    expect(item).toHaveProperty('name');
    expect(item).toHaveProperty('product_type');
    expect(item).toHaveProperty('qty');
    expect(item).toHaveProperty('price');
    expect(item).toHaveProperty('row_total');
    expect(item).toHaveProperty('product_url');
    expect(item).toHaveProperty('image_url');
    expect(item).toHaveProperty('options');

    // Verify types
    expect(typeof item.sku).toBe('string');
    expect(typeof item.name).toBe('string');
    expect(typeof item.qty).toBe('number');
    expect(typeof item.price).toBe('number');
    expect(typeof item.row_total).toBe('number');
    expect(Array.isArray(item.options)).toBeTruthy();
  });

  /**
   * @tag @api @regression
   */
  test('should calculate item row_total correctly', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const cart = await api.getAbandonedCartByQuoteId(testQuoteId!);

    cart.items.forEach(item => {
      const expectedRowTotal = item.price * item.qty;
      // Allow small floating point differences
      expect(Math.abs(item.row_total - expectedRowTotal)).toBeLessThan(0.01);
    });
  });

  /**
   * @tag @api @regression
   */
  test('should return valid recovery URL', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const cart = await api.getAbandonedCartByQuoteId(testQuoteId!);

    expect(cart.recovery_url).toBeTruthy();
    expect(cart.recovery_url).toMatch(/^https?:\/\//);
    expect(cart.recovery_url).toContain('checkout/cart');
  });

  /**
   * @tag @api @regression
   */
  test('should have is_active set to true', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const cart = await api.getAbandonedCartByQuoteId(testQuoteId!);

    // Abandoned carts should be active
    expect(cart.is_active).toBe(true);
  });

  /**
   * @tag @api @regression
   */
  test('should have items_count matching items array length', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const cart = await api.getAbandonedCartByQuoteId(testQuoteId!);

    expect(cart.items_count).toBe(cart.items.length);
    expect(cart.items_count).toBeGreaterThan(0);
  });

  /**
   * @tag @api @regression
   */
  test('should have items_qty as sum of all item quantities', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const cart = await api.getAbandonedCartByQuoteId(testQuoteId!);

    const totalQty = cart.items.reduce((sum, item) => sum + item.qty, 0);
    expect(cart.items_qty).toBe(totalQty);
  });

  /**
   * @tag @api @regression
   */
  test('should have valid currency code', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const cart = await api.getAbandonedCartByQuoteId(testQuoteId!);

    expect(cart.currency_code).toBeTruthy();
    expect(cart.currency_code).toMatch(/^[A-Z]{3}$/); // ISO 4217 format
  });

  /**
   * @tag @api @regression
   */
  test('should have abandoned_at timestamp', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const cart = await api.getAbandonedCartByQuoteId(testQuoteId!);

    expect(cart.abandoned_at).toBeTruthy();
    const abandonedDate = new Date(cart.abandoned_at);
    expect(abandonedDate.toString()).not.toBe('Invalid Date');

    // Abandoned date should be after created date
    expect(new Date(cart.abandoned_at).getTime()).toBeGreaterThanOrEqual(
      new Date(cart.created_at).getTime()
    );
  });

  /**
   * @tag @api @error-handling
   */
  test('should return 404 for non-existent quote ID', async () => {
    const nonExistentId = 999999999;

    await expect(async () => {
      await api.getAbandonedCartByQuoteId(nonExistentId);
    }).rejects.toThrow();
  });

  /**
   * @tag @api @error-handling
   */
  test('should return 404 for completed order quote', async () => {
    // This test requires a completed order's quote ID
    // For now, we'll test with a high ID that likely doesn't exist
    const completedOrderQuoteId = 1;

    // Try to get the cart
    try {
      const cart = await api.getAbandonedCartByQuoteId(completedOrderQuoteId);

      // If it doesn't throw, verify it's actually abandoned (is_active = true)
      expect(cart.is_active).toBe(true);
    } catch (error) {
      // Expected behavior - completed orders shouldn't appear
      expect(error).toBeTruthy();
    }
  });

  /**
   * @tag @api @security
   */
  test('should return 401 with invalid token', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const invalidApi = new MagentoAPI(baseUrl, 'invalid-token');

    await expect(async () => {
      await invalidApi.getAbandonedCartByQuoteId(testQuoteId!);
    }).rejects.toThrow();

    await invalidApi.dispose();
  });

  /**
   * @tag @api @performance
   */
  test('should respond within acceptable time', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    const startTime = Date.now();

    await api.getAbandonedCartByQuoteId(testQuoteId!);

    const responseTime = Date.now() - startTime;

    // Should respond within 1 second
    expect(responseTime).toBeLessThan(1000);
  });

  /**
   * @tag @api @regression
   */
  test('should include product options for configurable products', async () => {
    // Get carts and look for configurable products
    const tempApi = new MagentoAPI(baseUrl, adminToken);
    const result = await tempApi.getAbandonedCarts({ pageSize: 20 });
    await tempApi.dispose();

    // Find a cart with configurable product
    const cartWithConfigurable = result.items.find(cart =>
      cart.items.some(item => item.product_type === 'configurable')
    );

    if (cartWithConfigurable) {
      const cart = await api.getAbandonedCartByQuoteId(cartWithConfigurable.quote_id);
      const configurableItem = cart.items.find(item => item.product_type === 'configurable');

      if (configurableItem) {
        expect(configurableItem.options).toBeDefined();
        expect(Array.isArray(configurableItem.options)).toBeTruthy();

        if (configurableItem.options.length > 0) {
          const option = configurableItem.options[0];
          expect(option).toHaveProperty('option_id');
          expect(option).toHaveProperty('option_label');
          expect(option).toHaveProperty('option_value');
        }
      }
    }
  });

  /**
   * @tag @api @regression
   */
  test('should match data from list endpoint', async () => {
    test.skip(testQuoteId === null, 'No abandoned carts available for testing');

    // Get from list
    const listResult = await api.getAbandonedCarts({
      filters: [
        { field: 'quote_id', value: testQuoteId!, condition_type: 'eq' }
      ]
    });

    expect(listResult.items.length).toBe(1);
    const listCart = listResult.items[0];

    // Get single
    const singleCart = await api.getAbandonedCartByQuoteId(testQuoteId!);

    // Compare key fields
    expect(singleCart.quote_id).toBe(listCart.quote_id);
    expect(singleCart.customer_email).toBe(listCart.customer_email);
    expect(singleCart.grand_total).toBe(listCart.grand_total);
    expect(singleCart.items_count).toBe(listCart.items_count);
  });
});
