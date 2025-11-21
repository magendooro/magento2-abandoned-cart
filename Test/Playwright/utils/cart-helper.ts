import { Page, expect } from '@playwright/test';
import { Address, TestProduct } from './types';

/**
 * Cart helper for managing shopping cart operations in E2E tests
 */
export class CartHelper {
  private page: Page;
  private baseUrl: string;

  /**
   * Constructor
   *
   * @param page - Playwright page instance
   * @param baseUrl - Magento base URL
   */
  constructor(page: Page, baseUrl: string) {
    this.page = page;
    this.baseUrl = baseUrl.replace(/\/$/, '');
  }

  /**
   * Add a product to cart by SKU
   *
   * @param sku - Product SKU
   * @param qty - Quantity to add (default: 1)
   * @throws Error if product cannot be added
   */
  async addProductToCart(sku: string, qty: number = 1): Promise<void> {
    try {
      // Navigate to product page (assuming SKU-based URL)
      await this.page.goto(`${this.baseUrl}/catalog/product/view/sku/${sku}`);

      // Wait for product page to load
      await this.page.waitForLoadState('networkidle');

      // Update quantity if needed
      if (qty > 1) {
        const qtyInput = this.page.locator('#qty');
        await qtyInput.fill(qty.toString());
      }

      // Click add to cart button
      const addToCartButton = this.page.locator('#product-addtocart-button, button[type="submit"][title*="Add to Cart"]').first();
      await addToCartButton.waitFor({ state: 'visible' });
      await addToCartButton.click();

      // Wait for success message
      await this.page.waitForSelector('.message-success', { timeout: 10000 });

      // Verify success message
      const successMessage = await this.page.locator('.message-success').textContent();
      expect(successMessage).toContain('added to your shopping cart');

    } catch (error) {
      throw new Error(`Failed to add product ${sku} to cart: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Add product to cart by direct URL navigation
   *
   * @param productUrl - Full product URL
   * @param qty - Quantity to add
   */
  async addProductByUrl(productUrl: string, qty: number = 1): Promise<void> {
    try {
      await this.page.goto(productUrl);
      await this.page.waitForLoadState('networkidle');

      if (qty > 1) {
        await this.page.locator('#qty').fill(qty.toString());
      }

      await this.page.locator('#product-addtocart-button').click();
      await this.page.waitForSelector('.message-success', { timeout: 10000 });
    } catch (error) {
      throw new Error(`Failed to add product from URL ${productUrl}: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Add multiple products to cart
   *
   * @param products - Array of products with SKU and quantity
   */
  async addMultipleProducts(products: Array<{ sku: string; qty: number }>): Promise<void> {
    for (const product of products) {
      await this.addProductToCart(product.sku, product.qty);
    }
  }

  /**
   * Navigate to checkout page
   */
  async goToCheckout(): Promise<void> {
    try {
      // Click on cart icon/link
      const cartLink = this.page.locator('a.showcart, a[href*="checkout/cart"]').first();
      await cartLink.click();

      // Wait for cart page or minicart
      await this.page.waitForLoadState('networkidle');

      // Click proceed to checkout
      const checkoutButton = this.page.locator('button[data-role="proceed-to-checkout"], #top-cart-btn-checkout').first();
      await checkoutButton.waitFor({ state: 'visible', timeout: 5000 });
      await checkoutButton.click();

      // Wait for checkout page to load
      await this.page.waitForURL('**/checkout/**', { timeout: 15000 });
      await this.page.waitForLoadState('networkidle');

    } catch (error) {
      throw new Error(`Failed to navigate to checkout: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Fill guest email on checkout page
   *
   * @param email - Guest email address
   */
  async fillGuestEmail(email: string): Promise<void> {
    try {
      // Wait for checkout page to fully load
      await this.page.waitForLoadState('networkidle');

      // Find and fill email field
      const emailField = this.page.locator('#customer-email, input[name="username"]').first();
      await emailField.waitFor({ state: 'visible', timeout: 10000 });
      await emailField.fill(email);

      // Blur to trigger validation
      await emailField.blur();

      // Small wait for any validation
      await this.page.waitForTimeout(500);

    } catch (error) {
      throw new Error(`Failed to fill guest email: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Fill shipping address on checkout page
   *
   * @param address - Shipping address data
   */
  async fillShippingAddress(address: Address): Promise<void> {
    try {
      await this.page.waitForLoadState('networkidle');

      // Fill first name
      const firstname = this.page.locator('input[name="firstname"]').first();
      await firstname.waitFor({ state: 'visible' });
      await firstname.fill(address.firstname);

      // Fill last name
      await this.page.locator('input[name="lastname"]').first().fill(address.lastname);

      // Fill street address
      if (Array.isArray(address.street)) {
        for (let i = 0; i < address.street.length; i++) {
          await this.page.locator(`input[name="street[${i}]"]`).fill(address.street[i]);
        }
      } else {
        await this.page.locator('input[name="street[0]"]').fill(address.street);
      }

      // Fill city
      await this.page.locator('input[name="city"]').fill(address.city);

      // Select region/state
      const regionSelect = this.page.locator('select[name="region_id"]');
      if (await regionSelect.isVisible()) {
        await regionSelect.selectOption({ label: address.region });
      } else {
        await this.page.locator('input[name="region"]').fill(address.region);
      }

      // Fill postcode
      await this.page.locator('input[name="postcode"]').fill(address.postcode);

      // Select country
      await this.page.locator('select[name="country_id"]').selectOption(address.country_id);

      // Fill telephone
      await this.page.locator('input[name="telephone"]').fill(address.telephone);

      // Wait for address validation
      await this.page.waitForTimeout(1000);

    } catch (error) {
      throw new Error(`Failed to fill shipping address: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Select shipping method
   *
   * @param methodCode - Shipping method code (default: 'flatrate_flatrate')
   */
  async selectShippingMethod(methodCode: string = 'flatrate_flatrate'): Promise<void> {
    try {
      const shippingMethod = this.page.locator(`input[type="radio"][value="${methodCode}"]`);
      await shippingMethod.waitFor({ state: 'visible', timeout: 10000 });
      await shippingMethod.check();

      // Wait for method to be selected
      await this.page.waitForTimeout(500);

    } catch (error) {
      throw new Error(`Failed to select shipping method: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Click "Next" button to proceed to payment
   */
  async proceedToPayment(): Promise<void> {
    try {
      const nextButton = this.page.locator('button[data-role="opc-continue"], .button.action.continue.primary').first();
      await nextButton.waitFor({ state: 'visible' });
      await nextButton.click();

      // Wait for payment step to load
      await this.page.waitForLoadState('networkidle');
      await this.page.waitForTimeout(2000);

    } catch (error) {
      throw new Error(`Failed to proceed to payment: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Get quote ID from page context (from localStorage or cookies)
   *
   * @returns Promise resolving to quote ID
   */
  async getQuoteIdFromSession(): Promise<number | null> {
    try {
      // Try to get from Magento's section data
      const quoteId = await this.page.evaluate(() => {
        // Check localStorage for cart section data
        const sectionData = localStorage.getItem('mage-cache-storage');
        if (sectionData) {
          const data = JSON.parse(sectionData);
          if (data.cart && data.cart.quote_id) {
            return parseInt(data.cart.quote_id);
          }
        }

        // Check for quote ID in page content
        const matches = document.body.innerHTML.match(/quote_id["\s:]+(\d+)/);
        if (matches && matches[1]) {
          return parseInt(matches[1]);
        }

        return null;
      });

      return quoteId;
    } catch (error) {
      console.warn('Failed to get quote ID from session:', error);
      return null;
    }
  }

  /**
   * Get cart items count
   *
   * @returns Promise resolving to number of items in cart
   */
  async getCartItemsCount(): Promise<number> {
    try {
      const counterElement = this.page.locator('.counter.qty, .counter-number').first();
      const text = await counterElement.textContent();
      return parseInt(text?.trim() || '0');
    } catch {
      return 0;
    }
  }

  /**
   * Clear cart completely
   */
  async clearCart(): Promise<void> {
    try {
      // Navigate to cart
      await this.page.goto(`${this.baseUrl}/checkout/cart`);
      await this.page.waitForLoadState('networkidle');

      // Check if cart is empty
      const emptyCart = this.page.locator('.cart-empty');
      if (await emptyCart.isVisible()) {
        return; // Cart already empty
      }

      // Remove all items
      const removeButtons = this.page.locator('a.action.action-delete');
      const count = await removeButtons.count();

      for (let i = 0; i < count; i++) {
        await removeButtons.first().click();
        await this.page.waitForLoadState('networkidle');
      }

    } catch (error) {
      console.warn('Failed to clear cart:', error);
    }
  }

  /**
   * Abandon cart (close browser without completing checkout)
   * This is a helper method that just navigates away from checkout
   */
  async abandonCart(): Promise<void> {
    // Simply navigate to home page
    await this.page.goto(this.baseUrl);
  }

  /**
   * Get cart grand total
   *
   * @returns Promise resolving to grand total amount
   */
  async getGrandTotal(): Promise<number> {
    try {
      const totalElement = this.page.locator('.grand.totals .price').first();
      const text = await totalElement.textContent();
      const amount = text?.replace(/[^0-9.]/g, '') || '0';
      return parseFloat(amount);
    } catch {
      return 0;
    }
  }

  /**
   * Verify cart contains specific product
   *
   * @param sku - Product SKU to verify
   * @returns Promise resolving to boolean
   */
  async cartContainsProduct(sku: string): Promise<boolean> {
    try {
      await this.page.goto(`${this.baseUrl}/checkout/cart`);
      await this.page.waitForLoadState('networkidle');

      const productElement = this.page.locator(`[data-sku="${sku}"]`);
      return await productElement.isVisible();
    } catch {
      return false;
    }
  }
}
