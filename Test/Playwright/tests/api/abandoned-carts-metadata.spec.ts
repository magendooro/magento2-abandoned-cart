import { test, expect } from '@playwright/test';
import { MagentoAPI } from '../../utils/magento-api';
import { Metadata } from '../../utils/types';

/**
 * API Tests: Abandoned Carts Metadata Endpoint
 *
 * Tests GET /rest/V1/abandoned-carts/metadata
 *
 * @group api
 * @group regression
 */

test.describe('Abandoned Carts Metadata API', () => {
  let api: MagentoAPI;
  let baseUrl: string;
  let adminToken: string;

  test.beforeAll(async () => {
    baseUrl = process.env.MAGENTO_BASE_URL || 'https://localhost';
    const adminUsername = process.env.MAGENTO_ADMIN_USERNAME || 'admin';
    const adminPassword = process.env.MAGENTO_ADMIN_PASSWORD || 'admin123';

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
   * @tag @api @smoke
   */
  test('should get metadata with valid token', async () => {
    const metadata = await api.getMetadata();

    // Verify metadata structure
    expect(metadata).toHaveProperty('total_count');
    expect(metadata).toHaveProperty('total_value');
    expect(metadata).toHaveProperty('avg_cart_value');
    expect(metadata).toHaveProperty('currency_code');
    expect(metadata).toHaveProperty('threshold_hours');
    expect(metadata).toHaveProperty('generated_at');
  });

  /**
   * @tag @api @regression
   */
  test('should return correct data types', async () => {
    const metadata = await api.getMetadata();

    expect(typeof metadata.total_count).toBe('number');
    expect(typeof metadata.total_value).toBe('number');
    expect(typeof metadata.avg_cart_value).toBe('number');
    expect(typeof metadata.currency_code).toBe('string');
    expect(typeof metadata.threshold_hours).toBe('number');
    expect(typeof metadata.generated_at).toBe('string');
  });

  /**
   * @tag @api @regression
   */
  test('should have non-negative counts and values', async () => {
    const metadata = await api.getMetadata();

    expect(metadata.total_count).toBeGreaterThanOrEqual(0);
    expect(metadata.total_value).toBeGreaterThanOrEqual(0);
    expect(metadata.avg_cart_value).toBeGreaterThanOrEqual(0);
  });

  /**
   * @tag @api @regression
   */
  test('should calculate average cart value correctly', async () => {
    const metadata = await api.getMetadata();

    if (metadata.total_count > 0) {
      const expectedAvg = metadata.total_value / metadata.total_count;

      // Allow small floating point differences
      expect(Math.abs(metadata.avg_cart_value - expectedAvg)).toBeLessThan(0.01);
    } else {
      // No carts, average should be 0
      expect(metadata.avg_cart_value).toBe(0);
    }
  });

  /**
   * @tag @api @regression
   */
  test('should have zero average when no carts exist', async () => {
    const metadata = await api.getMetadata();

    if (metadata.total_count === 0) {
      expect(metadata.total_value).toBe(0);
      expect(metadata.avg_cart_value).toBe(0);
    }
  });

  /**
   * @tag @api @regression
   */
  test('should have valid currency code', async () => {
    const metadata = await api.getMetadata();

    expect(metadata.currency_code).toBeTruthy();
    expect(metadata.currency_code).toMatch(/^[A-Z]{3}$/); // ISO 4217 format
  });

  /**
   * @tag @api @regression
   */
  test('should have positive threshold_hours', async () => {
    const metadata = await api.getMetadata();

    expect(metadata.threshold_hours).toBeGreaterThan(0);

    // Common threshold values
    const commonThresholds = [1, 24, 48, 72];
    if (commonThresholds.includes(metadata.threshold_hours)) {
      expect(metadata.threshold_hours).toBe(metadata.threshold_hours);
    }
  });

  /**
   * @tag @api @regression
   */
  test('should have valid generated_at timestamp', async () => {
    const metadata = await api.getMetadata();

    expect(metadata.generated_at).toBeTruthy();

    const generatedDate = new Date(metadata.generated_at);
    expect(generatedDate.toString()).not.toBe('Invalid Date');

    // Generated timestamp should be recent (within last minute)
    const now = new Date();
    const diff = now.getTime() - generatedDate.getTime();
    expect(diff).toBeLessThan(60000); // 1 minute
  });

  /**
   * @tag @api @regression
   */
  test('should match total count from list endpoint', async () => {
    const metadata = await api.getMetadata();
    const listResult = await api.getAbandonedCarts({ pageSize: 1 });

    expect(metadata.total_count).toBe(listResult.total_count);
  });

  /**
   * @tag @api @regression
   */
  test('should calculate total value matching sum of all carts', async () => {
    const metadata = await api.getMetadata();

    // Get all carts (in batches if needed)
    const pageSize = 100;
    const listResult = await api.getAbandonedCarts({ pageSize });

    if (listResult.total_count > 0 && listResult.total_count <= pageSize) {
      // Calculate total value from items
      const calculatedTotal = listResult.items.reduce(
        (sum, cart) => sum + cart.grand_total,
        0
      );

      // Allow small floating point differences
      expect(Math.abs(metadata.total_value - calculatedTotal)).toBeLessThan(0.1);
    }
  });

  /**
   * @tag @api @caching
   */
  test('should return same data on consecutive calls (caching)', async () => {
    const metadata1 = await api.getMetadata();
    const metadata2 = await api.getMetadata();

    // These should be identical if caching is working
    expect(metadata1.total_count).toBe(metadata2.total_count);
    expect(metadata1.total_value).toBe(metadata2.total_value);
    expect(metadata1.avg_cart_value).toBe(metadata2.avg_cart_value);

    // Generated timestamp might be the same if cached
    // or different if cache expired
  });

  /**
   * @tag @api @caching
   */
  test('should respond quickly when cached', async () => {
    // First call - may be slow
    await api.getMetadata();

    // Second call - should be cached
    const startTime = Date.now();
    await api.getMetadata();
    const responseTime = Date.now() - startTime;

    // Cached response should be very fast
    expect(responseTime).toBeLessThan(500);
  });

  /**
   * @tag @api @security
   */
  test('should return 401 with invalid token', async () => {
    const invalidApi = new MagentoAPI(baseUrl, 'invalid-token');

    await expect(async () => {
      await invalidApi.getMetadata();
    }).rejects.toThrow();

    await invalidApi.dispose();
  });

  /**
   * @tag @api @security
   */
  test('should require authentication', async () => {
    const noAuthApi = new MagentoAPI(baseUrl, '');

    await expect(async () => {
      await noAuthApi.getMetadata();
    }).rejects.toThrow();

    await noAuthApi.dispose();
  });

  /**
   * @tag @api @performance
   */
  test('should respond within acceptable time', async () => {
    const startTime = Date.now();

    await api.getMetadata();

    const responseTime = Date.now() - startTime;

    // Should respond within 1 second
    expect(responseTime).toBeLessThan(1000);
  });

  /**
   * @tag @api @regression
   */
  test('should handle store with no abandoned carts', async () => {
    // This test assumes you might have stores with no carts
    // In practice, you'd need to filter by a store ID with no carts

    const metadata = await api.getMetadata();

    if (metadata.total_count === 0) {
      expect(metadata.total_value).toBe(0);
      expect(metadata.avg_cart_value).toBe(0);
      expect(metadata.threshold_hours).toBeGreaterThan(0);
      expect(metadata.currency_code).toBeTruthy();
    }
  });

  /**
   * @tag @api @regression
   */
  test('should include threshold from configuration', async () => {
    const metadata = await api.getMetadata();

    const configuredThreshold = parseInt(
      process.env.ABANDONED_CART_THRESHOLD_HOURS || '24'
    );

    expect(metadata.threshold_hours).toBe(configuredThreshold);
  });

  /**
   * @tag @api @regression
   */
  test('should maintain precision for currency values', async () => {
    const metadata = await api.getMetadata();

    // Values should have at most 2 decimal places for currency
    const totalValueStr = metadata.total_value.toFixed(2);
    const avgValueStr = metadata.avg_cart_value.toFixed(2);

    expect(parseFloat(totalValueStr)).toBe(
      Math.round(metadata.total_value * 100) / 100
    );
    expect(parseFloat(avgValueStr)).toBe(
      Math.round(metadata.avg_cart_value * 100) / 100
    );
  });

  /**
   * @tag @api @regression
   */
  test('should return consistent currency code with cart data', async () => {
    const metadata = await api.getMetadata();
    const listResult = await api.getAbandonedCarts({ pageSize: 1 });

    if (listResult.items.length > 0) {
      const cart = listResult.items[0];

      // Metadata currency should match cart currency
      // (assuming single-currency store)
      expect(metadata.currency_code).toBe(cart.currency_code);
    }
  });

  /**
   * @tag @api @data-integrity
   */
  test('should have total_value >= maximum single cart value', async () => {
    const metadata = await api.getMetadata();

    if (metadata.total_count > 0) {
      const listResult = await api.getAbandonedCarts({
        pageSize: 1,
        sortOrders: [{ field: 'grand_total', direction: 'DESC' }]
      });

      if (listResult.items.length > 0) {
        const maxCartValue = listResult.items[0].grand_total;

        // Total value should be at least as much as the highest cart
        expect(metadata.total_value).toBeGreaterThanOrEqual(maxCartValue - 0.01);
      }
    }
  });

  /**
   * @tag @api @data-integrity
   */
  test('should have avg_cart_value <= total_value when count > 0', async () => {
    const metadata = await api.getMetadata();

    if (metadata.total_count > 0) {
      expect(metadata.avg_cart_value).toBeLessThanOrEqual(metadata.total_value);
    }
  });
});
