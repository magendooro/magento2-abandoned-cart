/**
 * TypeScript interfaces for Magento Abandoned Cart API
 *
 * These interfaces match the Magento API DTOs defined in the module
 */

/**
 * Product option for configurable/bundle products
 */
export interface ProductOption {
  option_id: string;
  option_label: string;
  option_value: string;
  option_type: string;
}

/**
 * Cart item interface
 */
export interface CartItem {
  item_id: number;
  sku: string;
  name: string;
  product_type: string;
  qty: number;
  price: number;
  row_total: number;
  product_url: string;
  image_url: string | null;
  options: ProductOption[];
}

/**
 * Customer activity data
 */
export interface CustomerActivity {
  last_login_at: string | null;
  last_logout_at: string | null;
  total_orders: number;
  total_spent: number;
  avg_order_value: number;
  days_since_last_order: number | null;
  customer_group_id: number;
  customer_group_code: string;
}

/**
 * Newsletter subscription status
 */
export interface OptInStatus {
  newsletter_subscribed: boolean;
  subscribed_at: string | null;
  confirmation_required: boolean;
  subscription_status: string;
}

/**
 * Main abandoned cart interface
 */
export interface AbandonedCart {
  quote_id: number;
  customer_id: number | null;
  customer_email: string;
  customer_firstname: string | null;
  customer_lastname: string | null;
  store_id: number;
  created_at: string;
  updated_at: string;
  is_active: boolean;
  items_count: number;
  items_qty: number;
  subtotal: number;
  grand_total: number;
  currency_code: string;
  items: CartItem[];
  customer_activity: CustomerActivity | null;
  opt_in_status: OptInStatus | null;
  checkout_method: string | null;
  abandoned_at: string;
  recovery_url: string;
  extension_attributes?: Record<string, any>;
}

/**
 * Search results page info
 */
export interface PageInfo {
  page_size: number;
  current_page: number;
  total_pages: number;
}

/**
 * Search results interface
 */
export interface AbandonedCartSearchResults {
  items: AbandonedCart[];
  total_count: number;
  page_info: PageInfo;
}

/**
 * Metadata interface for aggregate statistics
 */
export interface Metadata {
  total_count: number;
  total_value: number;
  avg_cart_value: number;
  currency_code: string;
  threshold_hours: number;
  generated_at: string;
}

/**
 * Search criteria filter condition
 */
export interface FilterCondition {
  field: string;
  value: string | number | boolean;
  condition_type?: 'eq' | 'neq' | 'gt' | 'lt' | 'gteq' | 'lteq' | 'like' | 'in' | 'nin' | 'from' | 'to';
}

/**
 * Search criteria for list queries
 */
export interface SearchCriteria {
  pageSize?: number;
  currentPage?: number;
  filters?: FilterCondition[];
  sortOrders?: {
    field: string;
    direction: 'ASC' | 'DESC';
  }[];
}

/**
 * Customer data for registration
 */
export interface CustomerData {
  email: string;
  firstname: string;
  lastname: string;
  password: string;
  subscribe_newsletter?: boolean;
}

/**
 * Shipping/billing address
 */
export interface Address {
  firstname: string;
  lastname: string;
  street: string[];
  city: string;
  region: string;
  region_id?: number;
  postcode: string;
  country_id: string;
  telephone: string;
  company?: string;
}

/**
 * Test product data
 */
export interface TestProduct {
  sku: string;
  name: string;
  price: number;
  type?: 'simple' | 'configurable' | 'bundle' | 'virtual';
  url?: string;
}

/**
 * Magento API error response
 */
export interface ApiError {
  message: string;
  parameters?: Record<string, any>;
  trace?: string;
}

/**
 * Token response from Magento
 */
export interface TokenResponse {
  token: string;
  expires_in?: number;
}

/**
 * Environment configuration
 */
export interface TestConfig {
  baseUrl: string;
  adminUsername: string;
  adminPassword: string;
  adminToken?: string;
  storeId: number;
  storeCode: string;
  thresholdHours: number;
  thresholdDays: number;
  timeout: number;
  apiTimeout: number;
}
