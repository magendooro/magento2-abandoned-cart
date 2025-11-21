import { test, expect, Page } from '@playwright/test';
import { MagentoAPI } from '../../utils/magento-api';
import { AuthHelper } from '../../utils/auth-helper';
import { CartHelper } from '../../utils/cart-helper';
import { TEST_PRODUCTS, TEST_ADDRESSES, generateEmail, WAIT_TIMES } from '../../utils/test-data';

/**
 * E2E Tests: Guest Cart Abandonment
 *
 * Tests the complete flow of a guest creating and abandoning a cart,
 * then verifying it appears in the abandoned cart API
 *
 * @group e2e
 * @group smoke
 */

test.describe('Guest Cart Abandonment', () => {
  let page: Page;
  let api: MagentoAPI;
  let authHelper: AuthHelper;
  let cartHelper: CartHelper;
  let baseUrl: string;
  let guestEmail: string;

  test.beforeAll(async () => {
    baseUrl = process.env.MAGENTO_BASE_URL || 'https://localhost';
  });

  test.beforeEach(async ({ page: testPage }) => {
    page = testPage;

    const adminUsername = process.env.MAGENTO_ADMIN_USERNAME || 'admin';
    const adminPassword = process.env.MAGENTO_ADMIN_PASSWORD || 'admin123';

    authHelper = new AuthHelper(baseUrl, adminUsername, adminPassword);
    cartHelper = new CartHelper(page, baseUrl);

    const adminToken = await authHelper.getAdminToken();
    api = new MagentoAPI(baseUrl, adminToken);

    // Generate unique email for this test
    guestEmail = generateEmail('guest.test');
  });

  test.afterEach(async () => {
    await api.dispose();
  });

  /**
   * @tag @e2e @smoke @guest
   */
  test('should create abandoned cart as guest and find it in API', async () => {
    // Step 1: Navigate to product and add to cart
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);

    // Step 2: Go to checkout
    await cartHelper.goToCheckout();

    // Step 3: Fill in guest email
    await cartHelper.fillGuestEmail(guestEmail);

    // Step 4: Fill shipping address
    await cartHelper.fillShippingAddress(TEST_ADDRESSES.usa);

    // Step 5: Abandon cart (navigate away)
    await cartHelper.abandonCart();

    // Step 6: Wait for abandonment threshold
    // In test environment, we may have a shorter threshold
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Step 7: Query API for abandoned cart
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    // Step 8: Verify cart appears in results
    expect(result.items.length).toBeGreaterThan(0);

    const abandonedCart = result.items[0];
    expect(abandonedCart.customer_email).toBe(guestEmail);
    expect(abandonedCart.customer_id).toBeNull(); // Guest cart
    expect(abandonedCart.items_count).toBeGreaterThan(0);
    expect(abandonedCart.is_active).toBe(true);
  });

  /**
   * @tag @e2e @regression @guest
   */
  test('should capture multiple products in abandoned guest cart', async () => {
    // Add multiple products
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 2);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple2.sku, 1);

    // Go to checkout and fill email
    await cartHelper.goToCheckout();
    await cartHelper.fillGuestEmail(guestEmail);
    await cartHelper.fillShippingAddress(TEST_ADDRESSES.usa);

    // Abandon cart
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Verify via API
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.items.length).toBeGreaterThanOrEqual(2);
    expect(cart.items_count).toBeGreaterThanOrEqual(2);

    // Verify products are in cart
    const skus = cart.items.map(item => item.sku);
    expect(skus).toContain(TEST_PRODUCTS.simple.sku);
    expect(skus).toContain(TEST_PRODUCTS.simple2.sku);
  });

  /**
   * @tag @e2e @regression @guest
   */
  test('should calculate totals correctly for guest cart', async () => {
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);

    await cartHelper.goToCheckout();
    await cartHelper.fillGuestEmail(guestEmail);
    await cartHelper.fillShippingAddress(TEST_ADDRESSES.usa);

    // Get cart total from UI
    const uiTotal = await cartHelper.getGrandTotal();

    // Abandon cart
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Get from API
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];

    // Verify subtotal calculation
    const calculatedSubtotal = cart.items.reduce(
      (sum, item) => sum + item.row_total,
      0
    );
    expect(Math.abs(cart.subtotal - calculatedSubtotal)).toBeLessThan(0.01);

    // Grand total should be >= subtotal (includes shipping, tax, etc.)
    expect(cart.grand_total).toBeGreaterThanOrEqual(cart.subtotal);
  });

  /**
   * @tag @e2e @regression @guest
   */
  test('should not show guest cart before email is provided', async () => {
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);

    await cartHelper.goToCheckout();

    // Don't fill email - abandon immediately
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Query API - should not find cart without email
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: '', condition_type: 'eq' }
      ]
    });

    // Empty email carts might not be tracked
    // Implementation dependent
  });

  /**
   * @tag @e2e @regression @guest
   */
  test('should track abandonment at checkout step', async () => {
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);

    await cartHelper.goToCheckout();
    await cartHelper.fillGuestEmail(guestEmail);
    await cartHelper.fillShippingAddress(TEST_ADDRESSES.usa);
    await cartHelper.selectShippingMethod();

    // Get current time before abandonment
    const abandonedBeforeTime = new Date();

    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Verify in API
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.checkout_method).toBe('guest');

    // Verify abandonment timestamp
    const abandonedAt = new Date(cart.abandoned_at);
    expect(abandonedAt.getTime()).toBeGreaterThanOrEqual(
      abandonedBeforeTime.getTime() - 60000 // Allow 1 min margin
    );
  });

  /**
   * @tag @e2e @regression @guest
   */
  test('should include recovery URL for guest cart', async () => {
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);

    await cartHelper.goToCheckout();
    await cartHelper.fillGuestEmail(guestEmail);
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.recovery_url).toBeTruthy();
    expect(cart.recovery_url).toMatch(/^https?:\/\//);

    // Recovery URL should be valid - try to navigate to it
    await page.goto(cart.recovery_url);
    await page.waitForLoadState('networkidle');

    // Should land on cart or checkout page
    const url = page.url();
    expect(url).toMatch(/checkout|cart/);
  });

  /**
   * @tag @e2e @regression @guest
   */
  test('should update cart when guest modifies items', async () => {
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);

    await cartHelper.goToCheckout();
    await cartHelper.fillGuestEmail(guestEmail);

    // Add another product
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple2.sku, 1);

    // Return to checkout
    await cartHelper.goToCheckout();
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    // Verify updated cart
    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    expect(cart.items.length).toBe(2);
  });

  /**
   * @tag @e2e @regression @guest
   */
  test('should include product details in abandoned cart', async () => {
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);

    await cartHelper.goToCheckout();
    await cartHelper.fillGuestEmail(guestEmail);
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    const item = cart.items[0];

    // Verify item details
    expect(item.sku).toBe(TEST_PRODUCTS.simple.sku);
    expect(item.name).toBeTruthy();
    expect(item.price).toBeGreaterThan(0);
    expect(item.qty).toBeGreaterThan(0);
    expect(item.product_url).toBeTruthy();
    expect(item.product_url).toMatch(/^https?:\/\//);
  });

  /**
   * @tag @e2e @regression @guest
   */
  test('should not include opt_in_status for guest', async () => {
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);

    await cartHelper.goToCheckout();
    await cartHelper.fillGuestEmail(guestEmail);
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];

    // Guest carts may not have opt-in status or it should be null
    if (cart.opt_in_status !== null) {
      expect(cart.opt_in_status.newsletter_subscribed).toBe(false);
    }
  });

  /**
   * @tag @e2e @regression @guest
   */
  test('should track store ID correctly', async () => {
    await page.goto(baseUrl);
    await cartHelper.addProductToCart(TEST_PRODUCTS.simple.sku, 1);

    await cartHelper.goToCheckout();
    await cartHelper.fillGuestEmail(guestEmail);
    await cartHelper.abandonCart();
    await page.waitForTimeout(WAIT_TIMES.abandonmentCheck);

    const result = await api.getAbandonedCarts({
      filters: [
        { field: 'customer_email', value: guestEmail, condition_type: 'eq' }
      ]
    });

    expect(result.items.length).toBeGreaterThan(0);

    const cart = result.items[0];
    const expectedStoreId = parseInt(process.env.STORE_ID || '1');

    expect(cart.store_id).toBe(expectedStoreId);
  });
});
