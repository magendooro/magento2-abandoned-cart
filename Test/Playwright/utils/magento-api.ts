import { request, APIRequestContext } from '@playwright/test';
import {
  AbandonedCart,
  AbandonedCartSearchResults,
  Metadata,
  SearchCriteria,
  ApiError,
  TokenResponse
} from './types';

/**
 * Magento API client for abandoned cart operations
 *
 * Provides methods to interact with Magento REST API endpoints
 */
export class MagentoAPI {
  private baseUrl: string;
  private adminToken: string;
  private context: APIRequestContext | null = null;

  /**
   * Constructor
   *
   * @param baseUrl - Magento base URL
   * @param adminToken - Admin authentication token
   */
  constructor(baseUrl: string, adminToken: string) {
    this.baseUrl = baseUrl.replace(/\/$/, ''); // Remove trailing slash
    this.adminToken = adminToken;
  }

  /**
   * Initialize API request context
   */
  private async getContext(): Promise<APIRequestContext> {
    if (!this.context) {
      this.context = await request.newContext({
        baseURL: this.baseUrl,
        extraHTTPHeaders: {
          'Authorization': `Bearer ${this.adminToken}`,
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        ignoreHTTPSErrors: true
      });
    }
    return this.context;
  }

  /**
   * Dispose of the API context
   */
  async dispose(): Promise<void> {
    if (this.context) {
      await this.context.dispose();
      this.context = null;
    }
  }

  /**
   * Build search criteria query string
   *
   * @param criteria - Search criteria object
   * @returns URL query string
   */
  private buildSearchCriteriaQuery(criteria?: SearchCriteria): string {
    if (!criteria) {
      return '';
    }

    const params: string[] = [];

    // Page size
    if (criteria.pageSize) {
      params.push(`searchCriteria[pageSize]=${criteria.pageSize}`);
    }

    // Current page
    if (criteria.currentPage) {
      params.push(`searchCriteria[currentPage]=${criteria.currentPage}`);
    }

    // Filters
    if (criteria.filters && criteria.filters.length > 0) {
      criteria.filters.forEach((filter, index) => {
        params.push(`searchCriteria[filter_groups][${index}][filters][0][field]=${filter.field}`);
        params.push(`searchCriteria[filter_groups][${index}][filters][0][value]=${filter.value}`);
        if (filter.condition_type) {
          params.push(`searchCriteria[filter_groups][${index}][filters][0][condition_type]=${filter.condition_type}`);
        }
      });
    }

    // Sort orders
    if (criteria.sortOrders && criteria.sortOrders.length > 0) {
      criteria.sortOrders.forEach((sortOrder, index) => {
        params.push(`searchCriteria[sortOrders][${index}][field]=${sortOrder.field}`);
        params.push(`searchCriteria[sortOrders][${index}][direction]=${sortOrder.direction}`);
      });
    }

    return params.length > 0 ? '?' + params.join('&') : '';
  }

  /**
   * Get list of abandoned carts
   *
   * @param criteria - Search criteria for filtering and pagination
   * @returns Promise resolving to search results
   * @throws Error if API request fails
   */
  async getAbandonedCarts(criteria?: SearchCriteria): Promise<AbandonedCartSearchResults> {
    try {
      const context = await this.getContext();
      const queryString = this.buildSearchCriteriaQuery(criteria);
      const endpoint = `/rest/V1/abandoned-carts${queryString}`;

      const startTime = Date.now();
      const response = await context.get(endpoint);
      const elapsed = Date.now() - startTime;

      if (!response.ok()) {
        console.log('\n❌ Get Abandoned Carts Failed');
        console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        console.log(`Status: ${response.status()} ${response.statusText()}`);
        console.log(`Endpoint: ${endpoint}`);
        console.log(`Response Time: ${elapsed}ms`);

        const responseText = await response.text();
        console.log(`Response Body: ${responseText}`);

        let magentoError = '';
        try {
          const errorData = JSON.parse(responseText);
          magentoError = errorData.message || '';
        } catch (e) {
          // Not JSON
        }

        console.log('\n💡 Possible Solutions:');
        if (response.status() === 401 || response.status() === 403) {
          console.log('  1. Admin token may be expired - generate a new one');
          console.log('  2. Check ACL permissions: Magendoo_AbandonedCart::view');
          console.log('  3. Verify admin user has correct role');
        } else if (response.status() === 404) {
          console.log('  1. Abandoned Cart API endpoint not found');
          console.log('  2. Check module is enabled: bin/magento module:status');
          console.log('  3. Run setup:upgrade if needed');
        } else if (response.status() >= 500) {
          console.log('  1. Magento server error');
          console.log('  2. Check var/log/exception.log');
          console.log('  3. Check var/log/system.log');
        }
        console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n');

        const error = await response.json() as ApiError;
        throw new Error(`API request failed: ${error.message || response.statusText()}`);
      }

      return await response.json() as AbandonedCartSearchResults;
    } catch (error) {
      throw new Error(`Failed to get abandoned carts: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Get a single abandoned cart by quote ID
   *
   * @param quoteId - Quote ID to retrieve
   * @returns Promise resolving to abandoned cart
   * @throws Error if API request fails
   */
  async getAbandonedCartByQuoteId(quoteId: number): Promise<AbandonedCart> {
    try {
      const context = await this.getContext();
      const response = await context.get(`/rest/V1/abandoned-carts/${quoteId}`);

      if (!response.ok()) {
        const error = await response.json() as ApiError;
        throw new Error(`API request failed: ${error.message || response.statusText()}`);
      }

      return await response.json() as AbandonedCart;
    } catch (error) {
      throw new Error(`Failed to get abandoned cart ${quoteId}: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Get metadata about abandoned carts
   *
   * @returns Promise resolving to metadata
   * @throws Error if API request fails
   */
  async getMetadata(): Promise<Metadata> {
    try {
      const context = await this.getContext();
      const response = await context.get('/rest/V1/abandoned-carts/metadata');

      if (!response.ok()) {
        const error = await response.json() as ApiError;
        throw new Error(`API request failed: ${error.message || response.statusText()}`);
      }

      return await response.json() as Metadata;
    } catch (error) {
      throw new Error(`Failed to get metadata: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Create admin integration token
   *
   * @param username - Admin username
   * @param password - Admin password
   * @returns Promise resolving to token string
   * @throws Error if authentication fails
   */
  static async createAdminToken(baseUrl: string, username: string, password: string): Promise<string> {
    try {
      console.log('\n🔐 Admin Token Generation');
      console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
      console.log(`URL: ${baseUrl}/rest/V1/integration/admin/token`);
      console.log(`Username: ${username}`);
      console.log(`Password: ${'*'.repeat(password.length)}`);
      console.log('');

      const context = await request.newContext({
        baseURL: baseUrl.replace(/\/$/, ''),
        ignoreHTTPSErrors: true
      });

      const startTime = Date.now();

      const response = await context.post('/rest/V1/integration/admin/token', {
        data: {
          username,
          password
        },
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        timeout: 30000
      });

      const elapsed = Date.now() - startTime;

      // Log request details
      console.log(`⏱️  Response Time: ${elapsed}ms`);
      console.log(`📊 Status: ${response.status()} ${response.statusText()}`);
      console.log(`📍 URL: ${response.url()}`);

      // Get response body for debugging
      const responseText = await response.text();

      await context.dispose();

      if (!response.ok()) {
        console.log('\n❌ Authentication Failed');
        console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        console.log(`Status Code: ${response.status()}`);
        console.log(`Status Text: ${response.statusText()}`);
        console.log(`Response Body:\n${responseText}`);

        // Parse Magento error message if available
        let magentoError = '';
        try {
          const errorData = JSON.parse(responseText);
          magentoError = errorData.message || errorData.error || '';
          if (errorData.parameters) {
            console.log(`Parameters: ${JSON.stringify(errorData.parameters)}`);
          }
        } catch (e) {
          // Not JSON, show raw response
        }

        console.log('');
        console.log('💡 Possible Solutions:');

        if (response.status() === 401) {
          console.log('  1. Check admin username is correct');
          console.log('  2. Verify admin password is correct');
          console.log('  3. Check if admin account is active');
          console.log('  4. Try resetting admin password:');
          console.log('     bin/magento admin:user:create --admin-user=admin ...');
        } else if (response.status() === 404) {
          console.log('  1. Magento REST API not accessible');
          console.log('  2. Check Magento base URL is correct');
          console.log('  3. Verify Magento is running');
        } else if (response.status() >= 500) {
          console.log('  1. Magento server error');
          console.log('  2. Check Magento logs: var/log/exception.log');
          console.log('  3. Check Magento logs: var/log/system.log');
        }

        console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n');

        throw new Error(
          `Admin token creation failed\n` +
          `Status: ${response.status()} ${response.statusText()}\n` +
          `URL: ${baseUrl}/rest/V1/integration/admin/token\n` +
          `Magento Error: ${magentoError}\n` +
          `Full Response: ${responseText.substring(0, 500)}`
        );
      }

      // Success
      const token = responseText.replace(/^"|"$/g, ''); // Remove quotes
      console.log(`✅ Token Generated Successfully`);
      console.log(`Token Length: ${token.length} characters`);
      console.log(`Token Preview: ${token.substring(0, 20)}...`);
      console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n');

      return token;

    } catch (error) {
      // Network or other errors
      console.log('\n❌ Critical Error During Token Creation');
      console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

      if (error instanceof Error) {
        console.log(`Error Type: ${error.name}`);
        console.log(`Error Message: ${error.message}`);
        console.log(`Stack Trace:\n${error.stack}`);

        // Specific network error handling
        if (error.message.includes('ECONNREFUSED')) {
          console.log('\n💡 Connection Refused:');
          console.log('  1. Magento is not running at the configured URL');
          console.log('  2. Check if Magento is accessible:');
          console.log(`     curl ${baseUrl}`);
        } else if (error.message.includes('ETIMEDOUT')) {
          console.log('\n💡 Connection Timeout:');
          console.log('  1. Magento is too slow to respond');
          console.log('  2. Network connectivity issues');
          console.log('  3. Check Magento performance');
        } else if (error.message.includes('ENOTFOUND')) {
          console.log('\n💡 Host Not Found:');
          console.log('  1. DNS resolution failed');
          console.log('  2. Check MAGENTO_BASE_URL in .env');
          console.log(`  3. Current URL: ${baseUrl}`);
        }
      }

      console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n');

      throw error;
    }
  }

  /**
   * Create customer token
   *
   * @param baseUrl - Magento base URL
   * @param email - Customer email
   * @param password - Customer password
   * @returns Promise resolving to token string
   * @throws Error if authentication fails
   */
  static async createCustomerToken(baseUrl: string, email: string, password: string): Promise<string> {
    try {
      const context = await request.newContext({
        baseURL: baseUrl.replace(/\/$/, ''),
        ignoreHTTPSErrors: true
      });

      const response = await context.post('/rest/V1/integration/customer/token', {
        data: {
          username: email,
          password
        }
      });

      await context.dispose();

      if (!response.ok()) {
        const error = await response.json() as ApiError;
        throw new Error(`Authentication failed: ${error.message || response.statusText()}`);
      }

      const token = await response.text();
      return token.replace(/^"|"$/g, '');
    } catch (error) {
      throw new Error(`Failed to create customer token: ${error instanceof Error ? error.message : String(error)}`);
    }
  }

  /**
   * Raw GET request to any Magento API endpoint
   *
   * @param endpoint - API endpoint path
   * @param token - Optional custom token (defaults to admin token)
   * @returns Promise resolving to response data
   */
  async get(endpoint: string, token?: string): Promise<any> {
    const context = await request.newContext({
      baseURL: this.baseUrl,
      extraHTTPHeaders: {
        'Authorization': `Bearer ${token || this.adminToken}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      ignoreHTTPSErrors: true
    });

    try {
      const response = await context.get(endpoint);
      if (!response.ok()) {
        const error = await response.json() as ApiError;
        throw new Error(`GET ${endpoint} failed: ${error.message || response.statusText()}`);
      }
      return await response.json();
    } finally {
      await context.dispose();
    }
  }

  /**
   * Raw POST request to any Magento API endpoint
   *
   * @param endpoint - API endpoint path
   * @param data - Request body data
   * @param token - Optional custom token
   * @returns Promise resolving to response data
   */
  async post(endpoint: string, data: any, token?: string): Promise<any> {
    const context = await request.newContext({
      baseURL: this.baseUrl,
      extraHTTPHeaders: {
        'Authorization': `Bearer ${token || this.adminToken}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      ignoreHTTPSErrors: true
    });

    try {
      const response = await context.post(endpoint, { data });
      if (!response.ok()) {
        const error = await response.json() as ApiError;
        throw new Error(`POST ${endpoint} failed: ${error.message || response.statusText()}`);
      }
      return await response.json();
    } finally {
      await context.dispose();
    }
  }

  /**
   * Check if abandoned cart API is enabled
   *
   * @returns Promise resolving to boolean
   */
  async isApiEnabled(): Promise<boolean> {
    try {
      await this.getMetadata();
      return true;
    } catch (error) {
      return false;
    }
  }
}
