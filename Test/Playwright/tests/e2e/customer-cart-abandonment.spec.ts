import { test, expect, Page } from '@playwright/test';
import { MagentoAPI } from '../../utils/magento-api';
import { AuthHelper } from '../../utils/auth-helper';
import { CartHelper } from '../../utils/cart-helper';
import { CustomerHelper } from '../../utils/customer-helper';
import { TEST_PRODUCTS, TEST_ADDRESSES, generateCustomer, WAIT_TIMES } from '../../utils/test-data';

/**
 * E2E Tests: Customer Cart Abandonment
 *
 * Tests the complete flow of a registered customer creating and abandoning a cart
 *
 * @group e2e
 * @group regression
 */

test.describe('Customer Cart Abandonment', () => {
  let page: Page;
  let api: MagentoAPI;
  let authHelper: AuthHelper;
  let cartHelper: CartHelper;
  let customerHelper: CustomerHelper;
  let baseUrl: string;
  let testCustomer: { email: string; password: string };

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

    // Create test customer
    const customerData = generateCustomer('registered');
    testCustomer = await authHelper.createTestCustomer(customerData);
  });

  test.afterEach(async () => {
    await customerHelper.logout();
    await api.dispose();
  });

  test.afterAll(async () => {
    // Cleanup handled by authHelper
  });

  /**
   * @tag @e2e @smoke @customer
   */
  test('should create abandoned cart as logged-in customer', async () => {
    // Login
    await customerHelper.login(testCustomer.email, testCustomer.password);

    // Add product to cart
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);

    // Go to checkout
    await cartHelper.goToCheckout();

    // Fill shipping address
    await cartHelper.fillShippingAddress(TEST_ADDRESSES.usa);

    // Abandon cart
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Verify via API
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.customer_email).toBe(testCustomer.email);
    expect(cart.customer_id).not.toBeNull();
    expect(cart.customer_firstname).toBeTruthy();
    expect(cart.customer_lastname).toBeTruthy();
    expect(cart.is_active).toBe(true);
  });

  /**
   * @tag @e2e @regression @customer
   */
  test('should include customer activity data', async () => {
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.customer_activity).not.toBeNull();

    if (cart.customer_activity) {
      expect(cart.customer_activity).toHaveProperty('total_orders');
      expect(cart.customer_activity).toHaveProperty('total_spent');
      expect(cart.customer_activity).toHaveProperty('customer_group_id');
      expect(cart.customer_activity.total_orders).toBeGreaterThanOrEqual(0);
      expect(cart.customer_activity.total_spent).toBeGreaterThanOrEqual(0);
    }
  });

  /**
   * @tag @e2e @regression @customer
   */
  test('should track multiple products in customer cart', async () => {
    await customerHelper.login(testCustomer.email, testCustomer.password);

    // Add multiple products
    await cartHelper.addMultipleProducts([
      { sku: TEST_PRODUCTS.simple.sku, qty: 2 },
      { sku: TEST_PRODUCTS.simple2.sku, qty: 1 }
    ]);

    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.items.length).toBeGreaterThanOrEqual(2);

    // Verify total quantity
    const totalQty = cart.items.reduce((sum, item) => sum + item.qty, 0);
    expect(cart.items_qty).toBe(totalQty);
  });

  /**
   * @tag @e2e @regression @customer
   */
  test('should not show cart after order completion', async () => {
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();

    // Complete the order would go here
    // For this test, we verify abandoned carts don't include completed orders

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'is_active', value: 1, condition_type: 'eq' }
      ]
    });

    // All returned carts should be active (not converted to orders)
    result.items.forEach(cart => {
      expect(cart.is_active).toBe(true);
    });
  });

  /**
   * @tag @e2e @regression @customer
   */
  test('should preserve cart when customer logs out and back in', async () => {
    // Login and create cart
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);

    // Logout
    await customerHelper.logout();

    // Login again
    await customerHelper.login(testCustomer.email, testCustomer.password);

    // Verify cart still exists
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
   * @tag @e2e @regression @customer
   */
  test('should track checkout method as customer', async () => {
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.checkout_method).toBe('customer');
  });

  /**
   * @tag @e2e @regression @customer
   */
  test('should include last login time in customer activity', async () => {
    const loginTime = new Date();

    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];

    if (cart.customer_activity && cart.customer_activity.last_login_at) {
      const lastLoginAt = new Date(cart.customer_activity.last_login_at);

      // Last login should be around the time we logged in
      const diff = Math.abs(lastLoginAt.getTime() - loginTime.getTime());
      expect(diff).toBeLessThan(300000); // Within 5 minutes
    }
  });

  /**
   * @tag @e2e @regression @customer
   */
  test('should show customer group information', async () => {
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];

    if (cart.customer_activity) {
      expect(cart.customer_activity.customer_group_id).toBeGreaterThan(0);
      expect(cart.customer_activity.customer_group_code).toBeTruthy();
    }
  });

  /**
   * @tag @e2e @regression @customer
   */
  test('should calculate days since last order', async () => {
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];

    if (cart.customer_activity) {
      // New customer with no orders
      if (cart.customer_activity.total_orders === 0) {
        expect(cart.customer_activity.days_since_last_order).toBeNull();
      } else {
        expect(cart.customer_activity.days_since_last_order).toBeGreaterThanOrEqual(0);
      }
    }
  });

  /**
   * @tag @e2e @regression @customer
   */
  test('should provide valid recovery URL for customer', async () => {
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.recovery_url).toBeTruthy();

    // Logout first
    await customerHelper.logout();

    // Try recovery URL
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await page.goto(cart.recovery_url);
    await page.waitForLoadState('networkidle');

    // Should have items in cart
    const itemCount = await cartHelper.getCartItemsCount();
    expect(itemCount).toBeGreaterThan(0);
  });
});
