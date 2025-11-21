import { Page } from '@playwright/test';
import { MagentoAPI } from './magento-api';
import { CustomerData } from './types';

/**
 * Authentication helper for managing tokens and test users
 */
export class AuthHelper {
  private baseUrl: string;
  private adminUsername: string;
  private adminPassword: string;
  private cachedAdminToken: string | null = null;
  private testCustomers: Array<{ email: string; password: string }> = [];

  /**
   * Constructor
   *
   * @param baseUrl - Magento base URL
   * @param adminUsername - Admin username
   * @param adminPassword - Admin password
   */
  constructor(baseUrl: string, adminUsername: string, adminPassword: string) {
    this.baseUrl = baseUrl;
    this.adminUsername = adminUsername;
    this.adminPassword = adminPassword;
  }

  /**
   * Get admin authentication token (cached)
   *
   * @returns Promise resolving to admin token
   */
  async getAdminToken(): Promise<string> {
    if (this.cachedAdminToken) {
      return this.cachedAdminToken;
    }

    this.cachedAdminToken = await MagentoAPI.createAdminToken(
      this.baseUrl,
      this.adminUsername,
      this.adminPassword
    );

    return this.cachedAdminToken;
  }

  /**
   * Clear cached admin token
   */
  clearAdminToken(): void {
    this.cachedAdminToken = null;
  }

  /**
   * Create a test customer account
   *
   * @param customerData - Optional customer data (auto-generated if not provided)
   * @returns Promise resolving to customer credentials
   */
  async createTestCustomer(customerData?: Partial<CustomerData>): Promise<{ email: string; password: string }> {
    const timestamp = Date.now();
    const randomStr = Math.random().toString(36).substring(7);

    const customer = {
      email: customerData?.email || `test.customer.${timestamp}.${randomStr}@example.com`,
      firstname: customerData?.firstname || 'Test',
      lastname: customerData?.lastname || 'Customer',
      password: customerData?.password || 'Test123!@#',
      subscribe_newsletter: customerData?.subscribe_newsletter || false
    };

    try {
      const token = await this.getAdminToken();
      const api = new MagentoAPI(this.baseUrl, token);

      // Create customer via API
      await api.post('/rest/V1/customers', {
        customer: {
          email: customer.email,
          firstname: customer.firstname,
          lastname: customer.lastname,
          website_id: 1,
          group_id: 1,
          store_id: 1
        },
        password: customer.password
      });

      // Track for cleanup
      this.testCustomers.push({
        email: customer.email,
        password: customer.password
      });

      await api.dispose();

      return {
        email: customer.email,
        password: customer.password
      };
    } catch (error) {
      throw new Error(`Failed to create test customer: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Create multiple test customers
   *
   * @param count - Number of customers to create
   * @returns Promise resolving to array of customer credentials
   */
  async createTestCustomers(count: number): Promise<Array<{ email: string; password: string }>> {
    const customers: Array<{ email: string; password: string }> = [];

    for (let i = 0; i < count; i++) {
      const customer = await this.createTestCustomer();
      customers.push(customer);
    }

    return customers;
  }

  /**
   * Delete a customer by email
   *
   * @param email - Customer email
   */
  async deleteCustomer(email: string): Promise<void> {
    try {
      const token = await this.getAdminToken();
      const api = new MagentoAPI(this.baseUrl, token);

      // Get customer by email first
      const customers = await api.get(`/rest/V1/customers/search?searchCriteria[filterGroups][0][filters][0][field]=email&searchCriteria[filterGroups][0][filters][0][value]=${email}`);

      if (customers.items && customers.items.length > 0) {
        const customerId = customers.items[0].id;

        // Delete customer - using template literal for clarity
        await api.get(`/rest/V1/customers/${customerId}`, token);
      }

      await api.dispose();
    } catch (error) {
      // Silently fail if customer doesn't exist
      console.warn(`Failed to delete customer ${email}:`, error);
    }
  }

  /**
   * Clean up all test customers created during the session
   */
  async cleanupTestCustomers(): Promise<void> {
    console.log(`Cleaning up ${this.testCustomers.length} test customers...`);

    for (const customer of this.testCustomers) {
      await this.deleteCustomer(customer.email);
    }

    this.testCustomers = [];
  }

  /**
   * Subscribe customer to newsletter
   *
   * @param email - Customer email
   */
  async subscribeToNewsletter(email: string): Promise<void> {
    try {
      const token = await this.getAdminToken();
      const api = new MagentoAPI(this.baseUrl, token);

      await api.post('/rest/V1/newsletter/subscribers', {
        subscriber: {
          email: email,
          store_id: 1,
          status: 1 // Subscribed
        }
      });

      await api.dispose();
    } catch (error) {
      throw new Error(`Failed to subscribe to newsletter: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Check if customer is logged in
   *
   * @param page - Playwright page instance
   * @returns Promise resolving to boolean
   */
  async isCustomerLoggedIn(page: Page): Promise<boolean> {
    try {
      // Check if customer section shows logged in state
      const logoutLink = page.locator('a[href*="customer/account/logout"]');
      return await logoutLink.isVisible();
    } catch {
      return false;
    }
  }

  /**
   * Get customer token for API calls
   *
   * @param email - Customer email
   * @param password - Customer password
   * @returns Promise resolving to customer token
   */
  async getCustomerToken(email: string, password: string): Promise<string> {
    return await MagentoAPI.createCustomerToken(this.baseUrl, email, password);
  }

  /**
   * Verify admin token is valid
   *
   * @returns Promise resolving to boolean
   */
  async verifyAdminToken(): Promise<boolean> {
    try {
      const token = await this.getAdminToken();
      const api = new MagentoAPI(this.baseUrl, token);

      // Try to access a protected endpoint
      await api.get('/rest/V1/store/storeViews');
      await api.dispose();

      return true;
    } catch {
      return false;
    }
  }

  /**
   * Get all test customers created in this session
   *
   * @returns Array of customer credentials
   */
  getTestCustomers(): Array<{ email: string; password: string }> {
    return [...this.testCustomers];
  }
}
