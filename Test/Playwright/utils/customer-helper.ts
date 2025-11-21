import { Page, expect } from '@playwright/test';
import { CustomerData } from './types';

/**
 * Customer helper for managing customer operations in E2E tests
 */
export class CustomerHelper {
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
   * Login as a customer
   *
   * @param email - Customer email
   * @param password - Customer password
   * @throws Error if login fails
   */
  async login(email: string, password: string): Promise<void> {
    try {
      // Navigate to login page
      await this.page.goto(`${this.baseUrl}/customer/account/login`);
      await this.page.waitForLoadState('networkidle');

      // Fill in credentials
      await this.page.locator('#email').fill(email);
      await this.page.locator('#pass').fill(password);

      // Click login button
      await this.page.locator('#send2, button[type="submit"]').first().click();

      // Wait for redirect to account page
      await this.page.waitForURL('**/customer/account/**', { timeout: 10000 });

      // Verify login success
      const welcomeMessage = this.page.locator('.welcome-msg, .logged-in');
      await expect(welcomeMessage).toBeVisible({ timeout: 5000 });

    } catch (error) {
      throw new Error(`Failed to login customer ${email}: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Register a new customer account
   *
   * @param customerData - Customer registration data
   * @throws Error if registration fails
   */
  async register(customerData: CustomerData): Promise<void> {
    try {
      // Navigate to registration page
      await this.page.goto(`${this.baseUrl}/customer/account/create`);
      await this.page.waitForLoadState('networkidle');

      // Fill in registration form
      await this.page.locator('#firstname').fill(customerData.firstname);
      await this.page.locator('#lastname').fill(customerData.lastname);
      await this.page.locator('#email_address').fill(customerData.email);
      await this.page.locator('#password').fill(customerData.password);
      await this.page.locator('#password-confirmation').fill(customerData.password);

      // Subscribe to newsletter if requested
      if (customerData.subscribe_newsletter) {
        const newsletterCheckbox = this.page.locator('#is_subscribed');
        if (await newsletterCheckbox.isVisible()) {
          await newsletterCheckbox.check();
        }
      }

      // Submit registration form
      await this.page.locator('button[type="submit"][title*="Create"]').click();

      // Wait for successful registration
      await this.page.waitForURL('**/customer/account/**', { timeout: 15000 });

      // Verify success message
      const successMessage = this.page.locator('.message-success');
      await expect(successMessage).toBeVisible({ timeout: 5000 });

    } catch (error) {
      throw new Error(`Failed to register customer ${customerData.email}: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Logout current customer
   */
  async logout(): Promise<void> {
    try {
      // Find and click logout link
      const logoutLink = this.page.locator('a[href*="customer/account/logout"]').first();

      if (await logoutLink.isVisible()) {
        await logoutLink.click();
        await this.page.waitForLoadState('networkidle');
      }

    } catch (error) {
      console.warn('Failed to logout customer:', error);
    }
  }

  /**
   * Subscribe to newsletter (for logged-in customer)
   *
   * @param email - Customer email (for guest subscription)
   */
  async subscribeNewsletter(email?: string): Promise<void> {
    try {
      if (email) {
        // Guest subscription via footer form
        await this.page.goto(this.baseUrl);
        await this.page.waitForLoadState('networkidle');

        const newsletterInput = this.page.locator('#newsletter, input[name="email"]').first();
        await newsletterInput.fill(email);

        const subscribeButton = this.page.locator('button[title*="Subscribe"], .subscribe button').first();
        await subscribeButton.click();

        // Wait for success message
        await this.page.waitForSelector('.message-success', { timeout: 5000 });

      } else {
        // Logged-in customer subscription via account
        await this.page.goto(`${this.baseUrl}/newsletter/manage`);
        await this.page.waitForLoadState('networkidle');

        const subscriptionCheckbox = this.page.locator('#subscription');
        if (!(await subscriptionCheckbox.isChecked())) {
          await subscriptionCheckbox.check();
        }

        await this.page.locator('button[type="submit"]').click();
        await this.page.waitForSelector('.message-success', { timeout: 5000 });
      }

    } catch (error) {
      throw new Error(`Failed to subscribe to newsletter: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Unsubscribe from newsletter
   */
  async unsubscribeNewsletter(): Promise<void> {
    try {
      await this.page.goto(`${this.baseUrl}/newsletter/manage`);
      await this.page.waitForLoadState('networkidle');

      const subscriptionCheckbox = this.page.locator('#subscription');
      if (await subscriptionCheckbox.isChecked()) {
        await subscriptionCheckbox.uncheck();
      }

      await this.page.locator('button[type="submit"]').click();
      await this.page.waitForSelector('.message-success', { timeout: 5000 });

    } catch (error) {
      throw new Error(`Failed to unsubscribe from newsletter: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Check if customer is logged in
   *
   * @returns Promise resolving to boolean
   */
  async isLoggedIn(): Promise<boolean> {
    try {
      const logoutLink = this.page.locator('a[href*="customer/account/logout"]');
      return await logoutLink.isVisible();
    } catch {
      return false;
    }
  }

  /**
   * Get customer name from header
   *
   * @returns Promise resolving to customer name or null
   */
  async getCustomerName(): Promise<string | null> {
    try {
      const welcomeMessage = this.page.locator('.welcome-msg, .logged-in').first();
      const text = await welcomeMessage.textContent();
      return text?.trim() || null;
    } catch {
      return null;
    }
  }

  /**
   * Navigate to customer account dashboard
   */
  async goToAccountDashboard(): Promise<void> {
    await this.page.goto(`${this.baseUrl}/customer/account`);
    await this.page.waitForLoadState('networkidle');
  }

  /**
   * Navigate to order history
   */
  async goToOrderHistory(): Promise<void> {
    await this.page.goto(`${this.baseUrl}/sales/order/history`);
    await this.page.waitForLoadState('networkidle');
  }

  /**
   * Get order count for logged-in customer
   *
   * @returns Promise resolving to number of orders
   */
  async getOrderCount(): Promise<number> {
    try {
      await this.goToOrderHistory();

      const noOrdersMessage = this.page.locator('.message.info.empty');
      if (await noOrdersMessage.isVisible()) {
        return 0;
      }

      const orderRows = this.page.locator('.table-order-items tbody tr');
      return await orderRows.count();
    } catch {
      return 0;
    }
  }

  /**
   * Update account information
   *
   * @param updates - Fields to update
   */
  async updateAccountInfo(updates: { firstname?: string; lastname?: string; email?: string }): Promise<void> {
    try {
      await this.page.goto(`${this.baseUrl}/customer/account/edit`);
      await this.page.waitForLoadState('networkidle');

      if (updates.firstname) {
        await this.page.locator('#firstname').fill(updates.firstname);
      }

      if (updates.lastname) {
        await this.page.locator('#lastname').fill(updates.lastname);
      }

      if (updates.email) {
        await this.page.locator('#email').fill(updates.email);
        // Magento requires password confirmation for email change
        const changeEmailCheckbox = this.page.locator('#change-email');
        if (await changeEmailCheckbox.isVisible()) {
          await changeEmailCheckbox.check();
        }
      }

      await this.page.locator('button[type="submit"]').click();
      await this.page.waitForSelector('.message-success', { timeout: 5000 });

    } catch (error) {
      throw new Error(`Failed to update account info: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Register during checkout (guest to customer conversion)
   *
   * @param password - Password for new account
   */
  async registerDuringCheckout(password: string): Promise<void> {
    try {
      // On checkout page, look for "Create an Account" checkbox
      const createAccountCheckbox = this.page.locator('#customer-password, input[name="customer_password"]').first();

      if (await createAccountCheckbox.isVisible()) {
        await createAccountCheckbox.fill(password);
      } else {
        // Some themes have different implementation
        const registerCheckbox = this.page.locator('input[name="create_account"]');
        if (await registerCheckbox.isVisible()) {
          await registerCheckbox.check();
          await this.page.locator('input[name="customer_password"]').fill(password);
        }
      }

    } catch (error) {
      console.warn('Failed to register during checkout:', error);
    }
  }

  /**
   * Add address to customer account
   *
   * @param address - Address data
   */
  async addAddress(address: {
    firstname: string;
    lastname: string;
    street: string[];
    city: string;
    region: string;
    postcode: string;
    country_id: string;
    telephone: string;
    default_billing?: boolean;
    default_shipping?: boolean;
  }): Promise<void> {
    try {
      await this.page.goto(`${this.baseUrl}/customer/address/new`);
      await this.page.waitForLoadState('networkidle');

      await this.page.locator('#firstname').fill(address.firstname);
      await this.page.locator('#lastname').fill(address.lastname);
      await this.page.locator('#street_1').fill(address.street[0]);
      if (address.street[1]) {
        await this.page.locator('#street_2').fill(address.street[1]);
      }
      await this.page.locator('#city').fill(address.city);

      const regionSelect = this.page.locator('#region_id');
      if (await regionSelect.isVisible()) {
        await regionSelect.selectOption({ label: address.region });
      } else {
        await this.page.locator('#region').fill(address.region);
      }

      await this.page.locator('#zip').fill(address.postcode);
      await this.page.locator('#country').selectOption(address.country_id);
      await this.page.locator('#telephone').fill(address.telephone);

      if (address.default_billing) {
        await this.page.locator('#primary_billing').check();
      }

      if (address.default_shipping) {
        await this.page.locator('#primary_shipping').check();
      }

      await this.page.locator('button[type="submit"]').click();
      await this.page.waitForSelector('.message-success', { timeout: 5000 });

    } catch (error) {
      throw new Error(`Failed to add address: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Clear all customer sessions/cookies
   */
  async clearSessions(): Promise<void> {
    await this.page.context().clearCookies();
    await this.page.evaluate(() => {
      localStorage.clear();
      sessionStorage.clear();
    });
  }
}
