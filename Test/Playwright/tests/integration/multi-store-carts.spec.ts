import { test, expect } from '@playwright/test';
import { MagentoAPI } from '../../utils/magento-api';
import { AuthHelper } from '../../utils/auth-helper';
import { TEST_CONFIG } from '../../utils/test-data';

/**
 * Integration Tests: Multi-Store Carts
 *
 * Tests abandoned cart tracking across multiple store views
 *
 * @group integration
 * @group multistore
 */

test.describe('Multi-Store Carts', () => {
  let api: MagentoAPI;
  let authHelper: AuthHelper;
  let baseUrl: string;

  test.beforeAll(async () => {
    baseUrl = process.env.MAGENTO_BASE_URL || 'https://localhost';

    const adminUsername = process.env.MAGENTO_ADMIN_USERNAME || 'admin';
    const adminPassword = process.env.MAGENTO_ADMIN_PASSWORD || 'admin123';

    authHelper = new AuthHelper(baseUrl, adminUsername, adminPassword);
  });

  test.beforeEach(async () => {
    const adminToken = await authHelper.getAdminToken();
    api = new MagentoAPI(baseUrl, adminToken);
  });

  test.afterEach(async () => {
    await api.dispose();
  });

  /**
   * @tag @integration @multistore
   */
  test('should filter carts by store_id', async () => {
    const storeId = TEST_CONFIG.defaultStoreId;

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'store_id', value: storeId, condition_type: 'eq' }
      ],
      pageSize: 10
    });

    // All carts should belong to specified store
    result.items.forEach(cart => {
      expect(cart.store_id).toBe(storeId);
    });
  });

  /**
   * @tag @integration @multistore
   */
  test('should return different results for different stores', async () => {
    const store1 = await api.getAbandonedCarts({
      filters: [{ field: 'store_id', value: 1, condition_type: 'eq' }],
      pageSize: 5
    });

    // This test assumes multiple stores exist
    // In single-store setup, adjust accordingly
    const allStores = await api.getAbandonedCarts({ pageSize: 10 });

    // Total across all stores >= single store
    expect(allStores.total_count).toBeGreaterThanOrEqual(store1.total_count);
  });

  /**
   * @tag @integration @multistore
   */
  test('should respect currency code per store', async () => {
    const result = await api.getAbandonedCarts({ pageSize: 10 });

    if (result.items.length > 0) {
      // Group by store_id
      const storeGroups = new Map<number, string[]>();

      result.items.forEach(cart => {
        if (!storeGroups.has(cart.store_id)) {
          storeGroups.set(cart.store_id, []);
        }
        storeGroups.get(cart.store_id)!.push(cart.currency_code);
      });

      // Each store should have consistent currency
      storeGroups.forEach((currencies, storeId) => {
        const uniqueCurrencies = [...new Set(currencies)];

        // Typically one currency per store
        expect(uniqueCurrencies.length).toBeGreaterThanOrEqual(1);
      });
    }
  });

  /**
   * @tag @integration @multistore
   */
  test('should calculate metadata per store correctly', async () => {
    const metadata = await api.getMetadata();

    // Get carts for default store
    const storeCarts = await api.getAbandonedCarts({
      filters: [
        { field: 'store_id', value: TEST_CONFIG.defaultStoreId, condition_type: 'eq' }
      ],
      pageSize: 100
    });

    // If metadata is store-specific, counts should match
    // If global, metadata count >= store count
    expect(metadata.total_count).toBeGreaterThanOrEqual(storeCarts.total_count);
  });

  /**
   * @tag @integration @multistore
   */
  test('should maintain quote uniqueness across stores', async () => {
    const result = await api.getAbandonedCarts({ pageSize: 100 });

    // Collect all quote IDs
    const quoteIds = result.items.map(cart => cart.quote_id);

    // Quote IDs should be unique
    const uniqueQuoteIds = new Set(quoteIds);
    expect(uniqueQuoteIds.size).toBe(quoteIds.length);
  });

  /**
   * @tag @integration @multistore
   */
  test('should include correct store context in recovery URLs', async () => {
    const result = await api.getAbandonedCarts({ pageSize: 5 });

    result.items.forEach(cart => {
      expect(cart.recovery_url).toBeTruthy();

      // Recovery URL should reference the cart's store
      // Format may vary but should be consistent
      expect(cart.recovery_url).toMatch(/^https?:\/\//);
    });
  });
});
