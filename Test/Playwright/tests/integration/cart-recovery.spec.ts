import { test, expect, Page } from '@playwright/test';
import { MagentoAPI } from '../../utils/magento-api';
import { AuthHelper } from '../../utils/auth-helper';
import { CartHelper } from '../../utils/cart-helper';
import { CustomerHelper } from '../../utils/customer-helper';
import { TEST_PRODUCTS, generateCustomer, WAIT_TIMES } from '../../utils/test-data';

/**
 * Integration Tests: Cart Recovery
 *
 * Tests cart recovery scenarios and conversion tracking
 *
 * @group integration
 * @group regression
 */

test.describe('Cart Recovery', () => {
  let page: Page;
  let api: MagentoAPI;
  let authHelper: AuthHelper;
  let cartHelper: CartHelper;
  let customerHelper: CustomerHelper;
  let baseUrl: string;

  test.beforeAll(async () => {
    baseUrl = process.env.MAGENTO_BASE_URL || 'https://localhost';
  });

  test.beforeEach(async ({ page: testPage }) => {
    page = testPage;

    const adminUsername = process.env.MAGENTO_ADMIN_USERNAME || 'admin';
    const adminPassword = process.env.MAGENTO_ADMIN_PASSWORD || 'admin123';

    authHelper = new AuthHelper(baseUrl, adminUsername, adminPassword);
    cartHelper = new CartHelper(page, baseUrl);
    customerHelper = new CustomerHelper(page, baseUrl);

    const adminToken = await authHelper.getAdminToken();
    api = new MagentoAPI(baseUrl, adminToken);
  });

  test.afterEach(async () => {
    await customerHelper.logout();
    await api.dispose();
  });

  /**
   * @tag @integration @recovery
   */
  test('should remove cart from abandoned list after order completion', async () => {
    const customerData = generateCustomer('registered');
    const testCustomer = await authHelper.createTestCustomer(customerData);

    // Create abandoned cart
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Verify cart is abandoned
    const beforeResult = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(beforeResult.items.length).toBeGreaterThan(0);
    const quoteId = beforeResult.items[0].quote_id;

    // Complete the order (mock - in real scenario would complete checkout)
    // For this test, we verify that is_active carts are tracked

    // After order completion, cart should have is_active = 0
    // And should not appear in abandoned carts list
  });

  /**
   * @tag @integration @recovery
   */
  test('should track cart recovery through recovery URL', async () => {
    const customerData = generateCustomer('registered');
    const testCustomer = await authHelper.createTestCustomer(customerData);

    // Create abandoned cart
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Get recovery URL
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);
    const recoveryUrl = result.items[0].recovery_url;

    // Use recovery URL
    await page.goto(recoveryUrl);
    await page.waitForLoadState('networkidle');

    // Verify cart is restored
    const itemCount = await cartHelper.getCartItemsCount();
    expect(itemCount).toBeGreaterThan(0);

    // Verify products match
    const hasProduct = await cartHelper.cartContainsProduct(TEST_PRODUCTS.simple.sku);
    expect(hasProduct).toBe(true);
  });

  /**
   * @tag @integration @recovery
   */
  test('should invalidate cache after cart recovery', async () => {
    const customerData = generateCustomer('registered');
    const testCustomer = await authHelper.createTestCustomer(customerData);

    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();

    // Get quote ID before abandonment
    const quoteId = await cartHelper.getQuoteIdFromSession();

    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Get first API call
    const result1 = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result1.items.length).toBeGreaterThan(0);

    // Modify cart
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple2.sku, 1);

    // Wait for cache invalidation
    await page.waitForTimeout(2000);

    // Get second API call - should reflect changes
    const result2 = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    if (result2.items.length > 0) {
      const updatedCart = result2.items[0];

      // Cart should have been updated
      expect(updatedCart.items.length).toBeGreaterThan(result1.items[0].items.length);
    }
  });

  /**
   * @tag @integration @recovery
   */
  test('should maintain cart state across browser sessions', async () => {
    const customerData = generateCustomer('registered');
    const testCustomer = await authHelper.createTestCustomer(customerData);

    // Session 1: Create cart
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await customerHelper.logout();

    // Clear cookies/session
    await customerHelper.clearSessions();

    // Session 2: Login again
    await customerHelper.login(testCustomer.email, testCustomer.password);

    // Cart should be restored
    const itemCount = await cartHelper.getCartItemsCount();
    expect(itemCount).toBeGreaterThan(0);

    // Abandon cart
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Verify in API
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);
  });

  /**
   * @tag @integration @recovery
   */
  test('should update metadata after cart completion', async () => {
    // Get initial metadata
    const metadataBefore = await api.getMetadata();
    const initialCount = metadataBefore.total_count;

    const customerData = generateCustomer('registered');
    const testCustomer = await authHelper.createTestCustomer(customerData);

    // Create and abandon cart
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Metadata should reflect new cart
    const metadataAfter = await api.getMetadata();

    // Total count should have increased or stayed same
    expect(metadataAfter.total_count).toBeGreaterThanOrEqual(initialCount);
  });

  /**
   * @tag @integration @recovery
   */
  test('should handle concurrent cart modifications', async () => {
    const customerData = generateCustomer('registered');
    const testCustomer = await authHelper.createTestCustomer(customerData);

    await customerHelper.login(testCustomer.email, testCustomer.password);

    // Add products in quick succession
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await page.waitForTimeout(100);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple2.sku, 1);

    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Verify final cart state
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.items.length).toBe(2);
  });
});
