/**
 * Connectivity Diagnostic Test
 *
 * This test verifies that Playwright can communicate with the Magento instance.
 * It performs a series of connectivity checks and provides detailed diagnostic output.
 *
 * Run with: npm run test:connectivity
 */

import { test, expect } from '@playwright/test';
import { request } from '@playwright/test';
import * as dotenv from 'dotenv';

// Force reload environment variables
dotenv.config({ override: true });

// ANSI color codes for better terminal output
const colors = {
  reset: '\x1b[0m',
  green: '\x1b[32m',
  red: '\x1b[31m',
  yellow: '\x1b[33m',
  blue: '\x1b[34m',
  cyan: '\x1b[36m',
  bold: '\x1b[1m',
};

function success(message: string) {
  console.log(`${colors.green}✓${colors.reset} ${message}`);
}

function error(message: string) {
  console.log(`${colors.red}✗${colors.reset} ${message}`);
}

function info(message: string) {
  console.log(`${colors.blue}ℹ${colors.reset} ${message}`);
}

function warn(message: string) {
  console.log(`${colors.yellow}⚠${colors.reset} ${message}`);
}

function section(title: string) {
  console.log(`\n${colors.bold}${colors.cyan}${'='.repeat(60)}${colors.reset}`);
  console.log(`${colors.bold}${colors.cyan}${title}${colors.reset}`);
  console.log(`${colors.bold}${colors.cyan}${'='.repeat(60)}${colors.reset}\n`);
}

test.describe('Connectivity Diagnostics', () => {
  test('should verify complete connectivity chain', async () => {
    section('CONNECTIVITY DIAGNOSTIC TEST');

    // Step 1: Print configuration
    section('Step 1: Configuration Check');

    const baseUrl = process.env.MAGENTO_BASE_URL;
    const adminUsername = process.env.MAGENTO_ADMIN_USERNAME;
    const adminPassword = process.env.MAGENTO_ADMIN_PASSWORD;
    const storeId = process.env.STORE_ID;

    info(`MAGENTO_BASE_URL: ${baseUrl || '[NOT SET]'}`);
    info(`MAGENTO_ADMIN_USERNAME: ${adminUsername || '[NOT SET]'}`);
    info(`MAGENTO_ADMIN_PASSWORD: ${adminPassword ? '[SET - ' + adminPassword.length + ' chars]' : '[NOT SET]'}`);
    info(`STORE_ID: ${storeId || '[NOT SET]'}`);
    info(`NODE_ENV: ${process.env.NODE_ENV || '[NOT SET]'}`);
    info(`Working Directory: ${process.cwd()}`);

    if (!baseUrl) {
      error('MAGENTO_BASE_URL is not set!');
      error('Check that .env file exists and contains MAGENTO_BASE_URL');
      throw new Error('Configuration error: MAGENTO_BASE_URL is required');
    }

    if (!adminUsername || !adminPassword) {
      error('Admin credentials are not set!');
      error('Check that .env file contains MAGENTO_ADMIN_USERNAME and MAGENTO_ADMIN_PASSWORD');
      throw new Error('Configuration error: Admin credentials are required');
    }

    success('Configuration loaded successfully');

    // Step 2: Test basic HTTP connectivity
    section('Step 2: Basic HTTP Connectivity');

    try {
      info(`Making request to: ${baseUrl}/`);

      const context = await request.newContext({
        ignoreHTTPSErrors: true,
      });

      const startTime = Date.now();
      const response = await context.get(baseUrl + '/');
      const duration = Date.now() - startTime;

      info(`Response Status: ${response.status()} ${response.statusText()}`);
      info(`Response Time: ${duration}ms`);
      info(`Content-Type: ${response.headers()['content-type'] || '[not set]'}`);

      await context.dispose();

      if (response.ok() || response.status() === 302 || response.status() === 301) {
        success(`Magento is accessible at ${baseUrl}`);
      } else {
        warn(`Received HTTP ${response.status()} - Magento may be misconfigured`);
      }
    } catch (err) {
      error('Failed to connect to Magento!');
      error(`Error: ${err instanceof Error ? err.message : String(err)}`);

      if (err instanceof Error) {
        if (err.message.includes('ECONNREFUSED')) {
          error('Connection refused - is Magento running?');
          error(`Try: curl ${baseUrl}/`);
        } else if (err.message.includes('ETIMEDOUT')) {
          error('Connection timeout - check your network and URL');
        } else if (err.message.includes('ENOTFOUND')) {
          error('Host not found - check your MAGENTO_BASE_URL');
        }
      }

      throw err;
    }

    // Step 3: Test REST API endpoint (no auth)
    section('Step 3: REST API Availability (No Auth)');

    try {
      const endpoint = '/rest/V1/store/storeConfigs';
      const fullUrl = baseUrl + endpoint;

      info(`Making request to: ${fullUrl}`);

      const context = await request.newContext({
        baseURL: baseUrl,
        ignoreHTTPSErrors: true,
      });

      const startTime = Date.now();
      const response = await context.get(endpoint);
      const duration = Date.now() - startTime;

      info(`Response Status: ${response.status()} ${response.statusText()}`);
      info(`Response Time: ${duration}ms`);

      await context.dispose();

      if (response.ok()) {
        success('REST API is accessible');

        const data = await response.json();
        if (Array.isArray(data)) {
          success(`Found ${data.length} store configuration(s)`);
          if (data.length > 0) {
            info(`Store Code: ${data[0].code}`);
            info(`Store Name: ${data[0].name || '[not set]'}`);
          }
        }
      } else {
        error(`REST API returned ${response.status()}`);
        try {
          const errorData = await response.json();
          error(`Error: ${JSON.stringify(errorData, null, 2)}`);
        } catch {
          const text = await response.text();
          error(`Response: ${text.substring(0, 200)}`);
        }
        throw new Error('REST API is not accessible');
      }
    } catch (err) {
      error('Failed to access REST API!');
      error(`Error: ${err instanceof Error ? err.message : String(err)}`);
      throw err;
    }

    // Step 4: Test admin authentication
    section('Step 4: Admin Authentication');

    let adminToken: string;

    try {
      const endpoint = '/rest/V1/integration/admin/token';
      const fullUrl = baseUrl + endpoint;

      info(`Making request to: ${fullUrl}`);
      info(`Username: ${adminUsername}`);
      info(`Password: ${adminPassword.replace(/./g, '*')}`);

      const context = await request.newContext({
        baseURL: baseUrl,
        ignoreHTTPSErrors: true,
      });

      const startTime = Date.now();
      const response = await context.post(endpoint, {
        data: {
          username: adminUsername,
          password: adminPassword
        }
      });
      const duration = Date.now() - startTime;

      info(`Response Status: ${response.status()} ${response.statusText()}`);
      info(`Response Time: ${duration}ms`);

      await context.dispose();

      if (response.ok()) {
        adminToken = await response.text();
        adminToken = adminToken.replace(/^"|"$/g, ''); // Remove quotes

        success('Admin authentication successful');
        info(`Token Length: ${adminToken.length} characters`);
        info(`Token Preview: ${adminToken.substring(0, 20)}...${adminToken.substring(adminToken.length - 10)}`);
      } else {
        error('Admin authentication failed!');

        try {
          const errorData = await response.json();
          error(`Error: ${JSON.stringify(errorData, null, 2)}`);
        } catch {
          const text = await response.text();
          error(`Response: ${text}`);
        }

        if (response.status() === 401) {
          error('Invalid credentials - check MAGENTO_ADMIN_USERNAME and MAGENTO_ADMIN_PASSWORD');
        }

        throw new Error('Admin authentication failed');
      }
    } catch (err) {
      error('Failed to authenticate as admin!');
      error(`Error: ${err instanceof Error ? err.message : String(err)}`);
      throw err;
    }

    // Step 5: Test abandoned-carts endpoint
    section('Step 5: Abandoned Carts API Endpoint');

    try {
      const endpoint = '/rest/V1/abandoned-carts';
      const fullUrl = baseUrl + endpoint;

      info(`Making request to: ${fullUrl}`);
      info(`Using admin token for authentication`);

      const context = await request.newContext({
        baseURL: baseUrl,
        extraHTTPHeaders: {
          'Authorization': `Bearer ${adminToken}`,
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        ignoreHTTPSErrors: true,
      });

      const startTime = Date.now();
      const response = await context.get(endpoint);
      const duration = Date.now() - startTime;

      info(`Response Status: ${response.status()} ${response.statusText()}`);
      info(`Response Time: ${duration}ms`);

      await context.dispose();

      if (response.ok()) {
        success('Abandoned Carts API is accessible!');

        try {
          const data = await response.json();

          if (data.items && Array.isArray(data.items)) {
            success(`Found ${data.items.length} abandoned cart(s)`);
            success(`Total Count: ${data.total_count || 0}`);

            if (data.items.length > 0) {
              const cart = data.items[0];
              info('Sample cart data:');
              info(`  Quote ID: ${cart.quote_id || '[not set]'}`);
              info(`  Customer Email: ${cart.customer_email || '[not set]'}`);
              info(`  Grand Total: ${cart.grand_total || 0}`);
              info(`  Created At: ${cart.created_at || '[not set]'}`);
            } else {
              warn('No abandoned carts found (this is OK, it just means there are no test carts)');
            }
          } else {
            warn('Response structure is unexpected');
            info(`Response: ${JSON.stringify(data).substring(0, 200)}`);
          }
        } catch (parseErr) {
          error('Failed to parse response JSON');
          const text = await response.text();
          info(`Raw response: ${text.substring(0, 500)}`);
        }
      } else {
        error(`Abandoned Carts API returned ${response.status()}`);

        try {
          const errorData = await response.json();
          error(`Error: ${JSON.stringify(errorData, null, 2)}`);

          if (response.status() === 404) {
            error('Endpoint not found - the module may not be installed or enabled');
            error('Check: bin/magento module:status Magendoo_AbandonedCart');
          } else if (response.status() === 401) {
            error('Unauthorized - token may be invalid');
          } else if (response.status() === 403) {
            error('Forbidden - admin user may lack permissions');
            error('Check ACL resource: Magendoo_AbandonedCart::view');
          } else if (response.status() === 500) {
            error('Server error - check Magento logs at var/log/');
          }
        } catch {
          const text = await response.text();
          error(`Response: ${text.substring(0, 500)}`);
        }

        throw new Error(`Abandoned Carts API check failed with status ${response.status()}`);
      }
    } catch (err) {
      error('Failed to access Abandoned Carts API!');
      error(`Error: ${err instanceof Error ? err.message : String(err)}`);
      throw err;
    }

    // Success summary
    section('CONNECTIVITY TEST RESULT');
    success('All connectivity checks PASSED!');
    success('Magento is accessible');
    success('REST API is working');
    success('Admin authentication is working');
    success('Abandoned Carts API is accessible');
    info('You can now run the full test suite');
    console.log(`\n${colors.bold}${colors.green}${'='.repeat(60)}${colors.reset}\n`);
  });

  test('should test request interception', async ({ page }) => {
    section('Request Interception Test');

    info('This test verifies that Playwright can intercept HTTP requests');

    const requests: Array<{ method: string; url: string }> = [];
    const responses: Array<{ status: number; url: string }> = [];

    page.on('request', request => {
      requests.push({
        method: request.method(),
        url: request.url()
      });
      console.log(`${colors.cyan}→${colors.reset} ${request.method()} ${request.url()}`);
    });

    page.on('response', response => {
      responses.push({
        status: response.status(),
        url: response.url()
      });
      console.log(`${colors.cyan}←${colors.reset} ${response.status()} ${response.url()}`);
    });

    const baseUrl = process.env.MAGENTO_BASE_URL;
    if (!baseUrl) {
      throw new Error('MAGENTO_BASE_URL not set');
    }

    info(`Navigating to: ${baseUrl}/`);

    try {
      await page.goto(baseUrl + '/', { waitUntil: 'domcontentloaded' });

      success(`Page loaded successfully`);
      success(`Intercepted ${requests.length} request(s)`);
      success(`Received ${responses.length} response(s)`);

      if (requests.length === 0) {
        warn('No requests were intercepted - this may indicate a configuration problem');
      }

      if (responses.length === 0) {
        warn('No responses were received - this may indicate a network problem');
      }
    } catch (err) {
      error('Failed to load page');
      error(`Error: ${err instanceof Error ? err.message : String(err)}`);
      throw err;
    }
  });
});
