/**
 * Test data fixtures for Playwright tests
 *
 * Provides reusable test data for products, customers, and addresses
 */

import { TestProduct, CustomerData, Address } from './types';

/**
 * Test products
 * Note: These should exist in your Magento test environment
 */
export const TEST_PRODUCTS: Record<string, TestProduct> = {
  simple: {
    sku: 'TEST-SIMPLE-001',
    name: 'Test Simple Product',
    price: 10.00,
    type: 'simple'
  },
  simple2: {
    sku: 'TEST-SIMPLE-002',
    name: 'Test Simple Product 2',
    price: 25.00,
    type: 'simple'
  },
  virtual: {
    sku: 'TEST-VIRTUAL-001',
    name: 'Test Virtual Product',
    price: 15.00,
    type: 'virtual'
  },
  configurable: {
    sku: 'TEST-CONFIG-001',
    name: 'Test Configurable Product',
    price: 50.00,
    type: 'configurable'
  },
  bundle: {
    sku: 'TEST-BUNDLE-001',
    name: 'Test Bundle Product',
    price: 100.00,
    type: 'bundle'
  }
};

/**
 * Test customers with different scenarios
 */
export const TEST_CUSTOMERS: Record<string, Omit<CustomerData, 'email'> & { emailPrefix: string }> = {
  registered: {
    emailPrefix: 'test.customer',
    firstname: 'John',
    lastname: 'Doe',
    password: 'Test123!@#',
    subscribe_newsletter: false
  },
  subscribed: {
    emailPrefix: 'subscribed.customer',
    firstname: 'Jane',
    lastname: 'Smith',
    password: 'Test123!@#',
    subscribe_newsletter: true
  },
  premium: {
    emailPrefix: 'premium.customer',
    firstname: 'Robert',
    lastname: 'Johnson',
    password: 'Test123!@#',
    subscribe_newsletter: true
  }
};

/**
 * Test addresses
 */
export const TEST_ADDRESSES: Record<string, Address> = {
  usa: {
    firstname: 'John',
    lastname: 'Doe',
    street: ['123 Test Street', 'Apt 4B'],
    city: 'Los Angeles',
    region: 'California',
    region_id: 12,
    postcode: '90210',
    country_id: 'US',
    telephone: '555-123-4567'
  },
  usaSimple: {
    firstname: 'Jane',
    lastname: 'Smith',
    street: ['456 Main St'],
    city: 'New York',
    region: 'New York',
    region_id: 43,
    postcode: '10001',
    country_id: 'US',
    telephone: '555-987-6543'
  },
  uk: {
    firstname: 'James',
    lastname: 'Brown',
    street: ['789 High Street'],
    city: 'London',
    region: 'Greater London',
    postcode: 'SW1A 1AA',
    country_id: 'GB',
    telephone: '+44 20 7946 0958'
  },
  canada: {
    firstname: 'Emily',
    lastname: 'Wilson',
    street: ['321 Maple Avenue'],
    city: 'Toronto',
    region: 'Ontario',
    postcode: 'M5H 2N2',
    country_id: 'CA',
    telephone: '+1 416 555 0123'
  }
};

/**
 * Generate unique email address
 *
 * @param prefix - Email prefix
 * @returns Unique email address
 */
export function generateEmail(prefix: string = 'test'): string {
  const timestamp = Date.now();
  const random = Math.random().toString(36).substring(2, 8);
  return `${prefix}.${timestamp}.${random}@example.com`;
}

/**
 * Generate unique customer data
 *
 * @param template - Customer template to use
 * @returns Complete customer data with unique email
 */
export function generateCustomer(template: keyof typeof TEST_CUSTOMERS = 'registered'): CustomerData {
  const customerTemplate = TEST_CUSTOMERS[template];
  return {
    email: generateEmail(customerTemplate.emailPrefix),
    firstname: customerTemplate.firstname,
    lastname: customerTemplate.lastname,
    password: customerTemplate.password,
    subscribe_newsletter: customerTemplate.subscribe_newsletter
  };
}

/**
 * Get test product by SKU
 *
 * @param sku - Product SKU
 * @returns Test product or undefined
 */
export function getProductBySku(sku: string): TestProduct | undefined {
  return Object.values(TEST_PRODUCTS).find(p => p.sku === sku);
}

/**
 * Configuration values for testing
 */
export const TEST_CONFIG = {
  // Timeouts
  defaultTimeout: 30000,
  apiTimeout: 10000,
  shortTimeout: 5000,
  longTimeout: 60000,

  // Abandoned cart settings
  abandonmentThresholdHours: 24,
  abandonmentThresholdDays: 1,

  // Pagination
  defaultPageSize: 10,
  maxPageSize: 100,

  // Store configuration
  defaultStoreId: 1,
  defaultStoreCode: 'default',
  defaultWebsiteId: 1,

  // Customer groups
  customerGroups: {
    notLoggedIn: 0,
    general: 1,
    wholesale: 2,
    retailer: 3
  },

  // Currencies
  defaultCurrency: 'USD',
  availableCurrencies: ['USD', 'EUR', 'GBP', 'CAD']
};

/**
 * API endpoint paths
 */
export const API_ENDPOINTS = {
  abandonedCarts: '/rest/V1/abandoned-carts',
  abandonedCartById: (id: number) => `/rest/V1/abandoned-carts/${id}`,
  metadata: '/rest/V1/abandoned-carts/metadata',
  adminToken: '/rest/V1/integration/admin/token',
  customerToken: '/rest/V1/integration/customer/token',
  customers: '/rest/V1/customers',
  customerSearch: '/rest/V1/customers/search',
  newsletter: '/rest/V1/newsletter/subscribers',
  storeConfig: '/rest/V1/store/storeConfigs'
};

/**
 * Expected error messages
 */
export const ERROR_MESSAGES = {
  unauthorized: 'Consumer is not authorized',
  notFound: 'Requested entity doesn\'t exist',
  invalidToken: 'The consumer isn\'t authorized to access',
  apiDisabled: 'API is disabled',
  invalidPageSize: 'Page size exceeds maximum allowed',
  requiredField: 'is a required field'
};

/**
 * CSS Selectors for common Magento elements
 */
export const SELECTORS = {
  // Cart
  addToCartButton: '#product-addtocart-button',
  cartCounter: '.counter.qty',
  miniCart: '.showcart',
  cartPage: '.checkout.cart',

  // Checkout
  checkoutButton: '#top-cart-btn-checkout',
  emailField: '#customer-email',
  shippingFirstname: 'input[name="firstname"]',
  shippingLastname: 'input[name="lastname"]',
  nextButton: 'button[data-role="opc-continue"]',

  // Customer
  loginEmail: '#email',
  loginPassword: '#pass',
  loginButton: '#send2',
  logoutLink: 'a[href*="customer/account/logout"]',
  welcomeMessage: '.welcome-msg',

  // Messages
  successMessage: '.message-success',
  errorMessage: '.message-error',
  warningMessage: '.message-warning'
};

/**
 * Wait times for specific scenarios (in milliseconds)
 */
export const WAIT_TIMES = {
  pageLoad: 2000,
  ajax: 1000,
  animation: 500,
  cartUpdate: 2000,
  checkoutLoad: 3000,
  abandonmentCheck: 5000
};

/**
 * Sample abandoned cart scenarios for testing
 */
export const ABANDONMENT_SCENARIOS = [
  {
    name: 'Single item guest cart',
    products: [{ sku: TEST_PRODUCTS.simple.sku, qty: 1 }],
    customerType: 'guest',
    email: generateEmail('single.guest')
  },
  {
    name: 'Multiple items customer cart',
    products: [
      { sku: TEST_PRODUCTS.simple.sku, qty: 2 },
      { sku: TEST_PRODUCTS.simple2.sku, qty: 1 }
    ],
    customerType: 'customer',
    email: generateEmail('multi.customer')
  },
  {
    name: 'High value cart',
    products: [
      { sku: TEST_PRODUCTS.configurable.sku, qty: 2 },
      { sku: TEST_PRODUCTS.bundle.sku, qty: 1 }
    ],
    customerType: 'customer',
    email: generateEmail('high.value')
  },
  {
    name: 'Virtual product cart',
    products: [{ sku: TEST_PRODUCTS.virtual.sku, qty: 3 }],
    customerType: 'customer',
    email: generateEmail('virtual.cart')
  }
];

/**
 * GraphQL query templates
 */
export const GRAPHQL_QUERIES = {
  abandonedCarts: `
    query GetAbandonedCarts($pageSize: Int, $currentPage: Int) {
      abandonedCarts(pageSize: $pageSize, currentPage: $currentPage) {
        items {
          quote_id
          customer_email
          customer_firstname
          customer_lastname
          grand_total
          items_count
          created_at
          items {
            sku
            name
            qty
            price
          }
        }
        total_count
        page_info {
          page_size
          current_page
          total_pages
        }
      }
    }
  `,

  abandonedCartById: `
    query GetAbandonedCart($quoteId: Int!) {
      abandonedCart(quoteId: $quoteId) {
        quote_id
        customer_email
        customer_id
        grand_total
        items {
          sku
          name
          qty
          price
        }
        customer_activity {
          last_login_at
          total_orders
          total_spent
        }
        opt_in_status {
          newsletter_subscribed
          subscription_status
        }
      }
    }
  `
};
