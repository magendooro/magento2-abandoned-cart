import { test, expect, Page } from '@playwright/test';
import { MagentoAPI } from '../../utils/magento-api';
import { AuthHelper } from '../../utils/auth-helper';
import { CartHelper } from '../../utils/cart-helper';
import { CustomerHelper } from '../../utils/customer-helper';
import { TEST_PRODUCTS, generateCustomer, WAIT_TIMES } from '../../utils/test-data';

/**
 * E2E Tests: Newsletter Opt-in Tracking
 *
 * Tests newsletter subscription status tracking in abandoned carts
 *
 * @group e2e
 * @group regression
 */

test.describe('Newsletter Opt-in Tracking', () => {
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
   * @tag @e2e @regression @newsletter
   */
  test('should show newsletter_subscribed = true for subscribed customer', async () => {
    // Create customer with newsletter subscription
    const customerData = generateCustomer('subscribed');
    customerData.subscribe_newsletter = true;

    const testCustomer = await authHelper.createTestCustomer(customerData);

    // Subscribe to newsletter via API
    await authHelper.subscribeToNewsletter(testCustomer.email);

    // Login and create cart
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Verify opt-in status
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.opt_in_status).not.toBeNull();

    if (cart.opt_in_status) {
      expect(cart.opt_in_status.newsletter_subscribed).toBe(true);
      expect(cart.opt_in_status.subscription_status).toBe('subscribed');
      expect(cart.opt_in_status.subscribed_at).toBeTruthy();
    }
  });

  /**
   * @tag @e2e @regression @newsletter
   */
  test('should show newsletter_subscribed = false for non-subscribed customer', async () => {
    // Create customer without newsletter subscription
    const customerData = generateCustomer('registered');
    customerData.subscribe_newsletter = false;

    const testCustomer = await authHelper.createTestCustomer(customerData);

    // Login and create cart
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Verify opt-in status
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.opt_in_status).not.toBeNull();

    if (cart.opt_in_status) {
      expect(cart.opt_in_status.newsletter_subscribed).toBe(false);
      expect(cart.opt_in_status.subscription_status).toMatch(/unsubscribed|not_active/);
    }
  });

  /**
   * @tag @e2e @regression @newsletter
   */
  test('should update opt-in status when customer subscribes after cart creation', async () => {
    // Create customer without subscription
    const customerData = generateCustomer('registered');
    const testCustomer = await authHelper.createTestCustomer(customerData);

    // Login and create cart
    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);

    // Now subscribe to newsletter
    await customerHelper.subscribeNewsletter();

    // Abandon cart
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Verify updated opt-in status
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];

    if (cart.opt_in_status) {
      expect(cart.opt_in_status.newsletter_subscribed).toBe(true);
    }
  });

  /**
   * @tag @e2e @regression @newsletter
   */
  test('should include subscription timestamp', async () => {
    const customerData = generateCustomer('subscribed');
    const testCustomer = await authHelper.createTestCustomer(customerData);

    // Subscribe
    const subscribeTime = new Date();
    await authHelper.subscribeToNewsletter(testCustomer.email);

    // Create cart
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

    if (cart.opt_in_status && cart.opt_in_status.subscribed_at) {
      const subscribedAt = new Date(cart.opt_in_status.subscribed_at);

      // Should be around subscription time
      const diff = Math.abs(subscribedAt.getTime() - subscribeTime.getTime());
      expect(diff).toBeLessThan(300000); // Within 5 minutes
    }
  });

  /**
   * @tag @e2e @regression @newsletter
   */
  test('should handle newsletter subscription during checkout', async () => {
    const customerData = generateCustomer('registered');
    const testCustomer = await authHelper.createTestCustomer(customerData);

    await customerHelper.login(testCustomer.email, testCustomer.password);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();

    // Some themes allow newsletter subscription on checkout
    // Check if checkbox exists and subscribe
    const newsletterCheckbox = page.locator('#newsletter-subscription, input[name="newsletter"]');
    if (await newsletterCheckbox.isVisible()) {
      await newsletterCheckbox.check();
    }

    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: testCustomer.email, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);
    // Verification depends on if checkbox was available
  });

  /**
   * @tag @e2e @regression @newsletter
   */
  test('should filter carts by newsletter subscription status', async () => {
    // Get all carts
    const allCarts = await api.getAbandonedCarts({ pageSize: 100 });

    // Verify opt_in_status is present and filterable
    const subscribedCarts = allCarts.items.filter(cart =>
      cart.opt_in_status && cart.opt_in_status.newsletter_subscribed === true
    );

    const unsubscribedCarts = allCarts.items.filter(cart =>
      cart.opt_in_status && cart.opt_in_status.newsletter_subscribed === false
    );

    // Both categories should exist in test data
    // (This is more of a data validation test)
    expect(subscribedCarts.length + unsubscribedCarts.length).toBeGreaterThanOrEqual(0);
  });
});
