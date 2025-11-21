import { test, expect } from '@playwright/test';
import { MagentoAPI } from '../../utils/magento-api';
import { TEST_CONFIG, API_ENDPOINTS, ERROR_MESSAGES } from '../../utils/test-data';
import { SearchCriteria } from '../../utils/types';

/**
 * API Tests: Abandoned Carts List Endpoint
 *
 * Tests GET /rest/V1/abandoned-carts with various search criteria
 *
 * @group api
 * @group smoke
 */

test.describe('Abandoned Carts List API', () => {
  let api: MagentoAPI;
  let baseUrl: string;
  let adminToken: string;

  test.beforeAll(async () => {
    baseUrl = process.env.MAGENTO_BASE_URL || 'https://localhost';
    const adminUsername = process.env.MAGENTO_ADMIN_USERNAME || 'admin';
    const adminPassword = process.env.MAGENTO_ADMIN_PASSWORD || 'admin123';

    // Get admin token
    adminToken = await MagentoAPI.createAdminToken(baseUrl, adminUsername, adminPassword);
    expect(adminToken).toBeTruthy();
  });

  test.beforeEach(async () => {
    api = new MagentoAPI(baseUrl, adminToken);
  });

  test.afterEach(async () => {
    await api.dispose();
  });

  /**
   * @tag @smoke @api
   */
  test('should get abandoned carts with valid admin token', async () => {
    const result = await api.getAbandonedCarts();

    // Verify response structure
    expect(result).toHaveProperty('items');
    expect(result).toHaveProperty('total_count');
    expect(result).toHaveProperty('page_info');
    expect(Array.isArray(result.items)).toBeTruthy();
    expect(typeof result.total_count).toBe('number');

    // Verify page info
    expect(result.page_info).toHaveProperty('page_size');
    expect(result.page_info).toHaveProperty('current_page');
    expect(result.page_info).toHaveProperty('total_pages');
  });

  /**
   * @tag @api @regression
   */
  test('should respect pagination parameters', async () => {
    const pageSize = 5;
    const currentPage = 1;

    const criteria: SearchCriteria = {
      pageSize,
      currentPage
    };

    const result = await api.getAbandonedCarts(criteria);

    expect(result.page_info.page_size).toBe(pageSize);
    expect(result.page_info.current_page).toBe(currentPage);
    expect(result.items.length).toBeLessThanOrEqual(pageSize);
  });

  /**
   * @tag @api @regression
   */
  test('should handle multiple pages correctly', async () => {
    const pageSize = 2;

    // Get first page
    const page1 = await api.getAbandonedCarts({ pageSize, currentPage: 1 });

    if (page1.total_count > pageSize) {
      // Get second page
      const page2 = await api.getAbandonedCarts({ pageSize, currentPage: 2 });

      // Verify pages are different
      if (page1.items.length > 0 && page2.items.length > 0) {
        expect(page1.items[0].quote_id).not.toBe(page2.items[0].quote_id);
      }

      // Verify page info
      expect(page2.page_info.current_page).toBe(2);
    }
  });

  /**
   * @tag @api @regression
   */
  test('should filter by store_id', async () => {
    const storeId = parseInt(process.env.STORE_ID || '1');

    const criteria: SearchCriteria = {
      filters: [
        { field: 'store_id', value: storeId, condition_type: 'eq' }
      ]
    };

    const result = await api.getAbandonedCarts(criteria);

    // All carts should be from the specified store
    result.items.forEach(cart => {
      expect(cart.store_id).toBe(storeId);
    });
  });

  /**
   * @tag @api @regression
   */
  test('should filter by customer email', async () => {
    const testEmail = 'test@example.com';

    const criteria: SearchCriteria = {
      filters: [
        { field: 'customer_email', value: testEmail, condition_type: 'eq' }
      ]
    };

    const result = await api.getAbandonedCarts(criteria);

    // All carts should match the email filter
    result.items.forEach(cart => {
      expect(cart.customer_email.toLowerCase()).toBe(testEmail.toLowerCase());
    });
  });

  /**
   * @tag @api @regression
   */
  test('should filter by date range', async () => {
    const fromDate = '2024-01-01';

    const criteria: SearchCriteria = {
      filters: [
        { field: 'created_at', value: fromDate, condition_type: 'gteq' }
      ]
    };

    const result = await api.getAbandonedCarts(criteria);

    // All carts should be created after the specified date
    result.items.forEach(cart => {
      expect(new Date(cart.created_at).getTime()).toBeGreaterThanOrEqual(
        new Date(fromDate).getTime()
      );
    });
  });

  /**
   * @tag @api @regression
   */
  test('should sort results by created_at descending', async () => {
    const criteria: SearchCriteria = {
      pageSize: 10,
      sortOrders: [
        { field: 'created_at', direction: 'DESC' }
      ]
    };

    const result = await api.getAbandonedCarts(criteria);

    if (result.items.length > 1) {
      for (let i = 0; i < result.items.length - 1; i++) {
        const currentDate = new Date(result.items[i].created_at).getTime();
        const nextDate = new Date(result.items[i + 1].created_at).getTime();
        expect(currentDate).toBeGreaterThanOrEqual(nextDate);
      }
    }
  });

  /**
   * @tag @api @regression
   */
  test('should sort results by grand_total ascending', async () => {
    const criteria: SearchCriteria = {
      pageSize: 10,
      sortOrders: [
        { field: 'grand_total', direction: 'ASC' }
      ]
    };

    const result = await api.getAbandonedCarts(criteria);

    if (result.items.length > 1) {
      for (let i = 0; i < result.items.length - 1; i++) {
        expect(result.items[i].grand_total).toBeLessThanOrEqual(
          result.items[i + 1].grand_total
        );
      }
    }
  });

  /**
   * @tag @api @regression
   */
  test('should handle max page size limit', async () => {
    const maxPageSize = TEST_CONFIG.maxPageSize;

    const criteria: SearchCriteria = {
      pageSize: maxPageSize + 10 // Request more than max
    };

    const result = await api.getAbandonedCarts(criteria);

    // Should respect max page size
    expect(result.items.length).toBeLessThanOrEqual(maxPageSize);
  });

  /**
   * @tag @api @regression
   */
  test('should return empty array when no carts match criteria', async () => {
    const criteria: SearchCriteria = {
      filters: [
        { field: 'customer_email', value: 'nonexistent@example.com', condition_type: 'eq' }
      ]
    };

    const result = await api.getAbandonedCarts(criteria);

    expect(result.items).toEqual([]);
    expect(result.total_count).toBe(0);
  });

  /**
   * @tag @api @security
   */
  test('should return 401 with invalid token', async () => {
    const invalidApi = new MagentoAPI(baseUrl, 'invalid-token-12345');

    await expect(async () => {
      await invalidApi.getAbandonedCarts();
    }).rejects.toThrow();

    await invalidApi.dispose();
  });

  /**
   * @tag @api @security
   */
  test('should return 401 without authorization header', async () => {
    const noAuthApi = new MagentoAPI(baseUrl, '');

    await expect(async () => {
      await noAuthApi.getAbandonedCarts();
    }).rejects.toThrow();

    await noAuthApi.dispose();
  });

  /**
   * @tag @api @regression
   */
  test('should include cart items in response', async () => {
    const result = await api.getAbandonedCarts({ pageSize: 1 });

    if (result.items.length > 0) {
      const cart = result.items[0];

      expect(cart).toHaveProperty('items');
      expect(Array.isArray(cart.items)).toBeTruthy();

      if (cart.items.length > 0) {
        const item = cart.items[0];

        // Verify item structure
        expect(item).toHaveProperty('item_id');
        expect(item).toHaveProperty('sku');
        expect(item).toHaveProperty('name');
        expect(item).toHaveProperty('qty');
        expect(item).toHaveProperty('price');
        expect(item).toHaveProperty('row_total');
        expect(item).toHaveProperty('product_url');

        // Verify types
        expect(typeof item.sku).toBe('string');
        expect(typeof item.name).toBe('string');
        expect(typeof item.qty).toBe('number');
        expect(typeof item.price).toBe('number');
      }
    }
  });

  /**
   * @tag @api @regression
   */
  test('should include customer_activity when available', async () => {
    const criteria: SearchCriteria = {
      filters: [
        { field: 'customer_id', value: 0, condition_type: 'gt' } // Only customer carts
      ],
      pageSize: 1
    };

    const result = await api.getAbandonedCarts(criteria);

    if (result.items.length > 0) {
      const cart = result.items[0];

      if (cart.customer_id !== null) {
        expect(cart).toHaveProperty('customer_activity');

        if (cart.customer_activity !== null) {
          expect(cart.customer_activity).toHaveProperty('total_orders');
          expect(cart.customer_activity).toHaveProperty('total_spent');
          expect(cart.customer_activity).toHaveProperty('customer_group_id');
          expect(typeof cart.customer_activity.total_orders).toBe('number');
          expect(typeof cart.customer_activity.total_spent).toBe('number');
        }
      }
    }
  });

  /**
   * @tag @api @regression
   */
  test('should include opt_in_status when available', async () => {
    const criteria: SearchCriteria = {
      pageSize: 5
    };

    const result = await api.getAbandonedCarts(criteria);

    if (result.items.length > 0) {
      const cart = result.items[0];

      expect(cart).toHaveProperty('opt_in_status');

      if (cart.opt_in_status !== null) {
        expect(cart.opt_in_status).toHaveProperty('newsletter_subscribed');
        expect(cart.opt_in_status).toHaveProperty('subscription_status');
        expect(typeof cart.opt_in_status.newsletter_subscribed).toBe('boolean');
      }
    }
  });

  /**
   * @tag @api @regression
   */
  test('should include recovery_url in each cart', async () => {
    const result = await api.getAbandonedCarts({ pageSize: 1 });

    if (result.items.length > 0) {
      const cart = result.items[0];

      expect(cart).toHaveProperty('recovery_url');
      expect(typeof cart.recovery_url).toBe('string');
      expect(cart.recovery_url).toContain('http');
    }
  });

  /**
   * @tag @api @regression
   */
  test('should calculate totals correctly', async () => {
    const result = await api.getAbandonedCarts({ pageSize: 1 });

    if (result.items.length > 0) {
      const cart = result.items[0];

      expect(cart).toHaveProperty('subtotal');
      expect(cart).toHaveProperty('grand_total');
      expect(cart.subtotal).toBeGreaterThan(0);
      expect(cart.grand_total).toBeGreaterThanOrEqual(cart.subtotal);

      // Verify items total matches
      if (cart.items.length > 0) {
        const calculatedSubtotal = cart.items.reduce(
          (sum, item) => sum + item.row_total,
          0
        );
        // Allow small floating point differences
        expect(Math.abs(calculatedSubtotal - cart.subtotal)).toBeLessThan(0.01);
      }
    }
  });

  /**
   * @tag @api @regression
   */
  test('should handle combined filters correctly', async () => {
    const storeId = parseInt(process.env.STORE_ID || '1');
    const fromDate = '2024-01-01';

    const criteria: SearchCriteria = {
      filters: [
        { field: 'store_id', value: storeId, condition_type: 'eq' },
        { field: 'created_at', value: fromDate, condition_type: 'gteq' },
        { field: 'items_count', value: 0, condition_type: 'gt' }
      ],
      pageSize: 10,
      sortOrders: [
        { field: 'created_at', direction: 'DESC' }
      ]
    };

    const result = await api.getAbandonedCarts(criteria);

    result.items.forEach(cart => {
      expect(cart.store_id).toBe(storeId);
      expect(new Date(cart.created_at).getTime()).toBeGreaterThanOrEqual(
        new Date(fromDate).getTime()
      );
      expect(cart.items_count).toBeGreaterThan(0);
    });
  });

  /**
   * @tag @api @performance
   */
  test('should respond within acceptable time', async () => {
    const startTime = Date.now();

    await api.getAbandonedCarts({ pageSize: 10 });

    const responseTime = Date.now() - startTime;

    // Should respond within 2 seconds
    expect(responseTime).toBeLessThan(2000);
  });
});
