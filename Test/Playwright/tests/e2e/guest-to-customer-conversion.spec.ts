import { test, expect, Page } from '@playwright/test';
import { MagentoAPI } from '../../utils/magento-api';
import { AuthHelper } from '../../utils/auth-helper';
import { CartHelper } from '../../utils/cart-helper';
import { CustomerHelper } from '../../utils/customer-helper';
import { TEST_PRODUCTS, TEST_ADDRESSES, generateEmail, generateCustomer, WAIT_TIMES } from '../../utils/test-data';

/**
 * E2E Tests: Guest to Customer Conversion
 *
 * Tests cart tracking when guest converts to customer during checkout
 *
 * @group e2e
 * @group regression
 */

test.describe('Guest to Customer Conversion', () => {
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
   * @tag @e2e @regression @conversion
   */
  test('should track cart when guest registers during checkout', async () => {
    const guestEmail = generateEmail('guest.convert');
    const password = 'Test123!@#';

    // Start as guest
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();

    // Fill guest email
    await cartHelper.fillGuestEmail(guestEmail);
    await cartHelper.fillShippingAddress(TEST_ADDRESSES.usa);

    // Register during checkout
    await customerHelper.registerDuringCheckout(password);

    // Abandon cart
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Verify cart is tracked under customer account
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.customer_email).toBe(guestEmail);

    // Should now be associated with customer ID
    expect(cart.customer_id).not.toBeNull();
  });

  /**
   * @tag @e2e @regression @conversion
   */
  test('should preserve cart items after guest to customer conversion', async () => {
    const guestEmail = generateEmail('guest.items');
    const password = 'Test123!@#';

    // Add multiple products as guest
    await page.goto(baseUrl);
    await cartHelper.addMultipleProducts([
      { sku: TEST_PRODUCTS.simple.sku, qty: 2 },
      { sku: TEST_PRODUCTS.simple2.sku, qty: 1 }
    ]);

    await cartHelper.goToCheckout();
    await cartHelper.fillGuestEmail(guestEmail);
    await cartHelper.fillShippingAddress(TEST_ADDRESSES.usa);

    // Register
    await customerHelper.registerDuringCheckout(password);

    // Abandon
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Verify items preserved
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.items.length).toBeGreaterThanOrEqual(2);

    const skus = cart.items.map(item => item.sku);
    expect(skus).toContain(TEST_PRODUCTS.simple.sku);
    expect(skus).toContain(TEST_PRODUCTS.simple2.sku);
  });

  /**
   * @tag @e2e @regression @conversion
   */
  test('should update checkout_method after conversion', async () => {
    const guestEmail = generateEmail('guest.method');
    const password = 'Test123!@#';

    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.fillGuestEmail(guestEmail);
    await customerHelper.registerDuringCheckout(password);
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];

    // After registration, should be 'customer' method
    expect(cart.checkout_method).toMatch(/customer|register/);
  });

  /**
   * @tag @e2e @regression @conversion
   */
  test('should include customer_activity after conversion', async () => {
    const guestEmail = generateEmail('guest.activity');
    const password = 'Test123!@#';

    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.fillGuestEmail(guestEmail);
    await customerHelper.registerDuringCheckout(password);
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];

    // Should now have customer_activity
    expect(cart.customer_activity).not.toBeNull();

    if (cart.customer_activity) {
      // New customer should have 0 orders
      expect(cart.customer_activity.total_orders).toBe(0);
      expect(cart.customer_activity.total_spent).toBe(0);
    }
  });

  /**
   * @tag @e2e @regression @conversion
   */
  test('should allow cart recovery as customer after conversion', async () => {
    const guestEmail = generateEmail('guest.recovery');
    const password = 'Test123!@#';

    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);
    await cartHelper.goToCheckout();
    await cartHelper.fillGuestEmail(guestEmail);
    await customerHelper.registerDuringCheckout(password);
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];

    // Logout
    await customerHelper.logout();

    // Login as the new customer
    await customerHelper.login(guestEmail, password);

    // Navigate to recovery URL
    await page.goto(cart.recovery_url);
    await page.waitForLoadState('networkidle');

    // Cart should be restored
    const itemCount = await cartHelper.getCartItemsCount();
    expect(itemCount).toBeGreaterThan(0);
  });
});
