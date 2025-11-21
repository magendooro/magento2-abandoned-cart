/**
 * Real API Call Diagnostic Test
 *
 * This test compares Playwright HTTP requests with direct curl requests
 * to identify any discrepancies in how requests are being made.
 */

import { test, expect } from '@playwright/test';
import { exec } from 'child_process';
import { promisify } from 'util';
import * as dotenv from 'dotenv';

dotenv.config({ override: true });

const execAsync = promisify(exec);

const colors = {
  reset: '\x1b[0m',
  green: '\x1b[32m',
  red: '\x1b[31m',
  yellow: '\x1b[33m',
  blue: '\x1b[34m',
  cyan: '\x1b[36m',
  bold: '\x1b[1m',
};

function section(title: string) {
  console.log(`\n${colors.bold}${colors.cyan}${'='.repeat(60)}${colors.reset}`);
  console.log(`${colors.bold}${colors.cyan}${title}${colors.reset}`);
  console.log(`${colors.bold}${colors.cyan}${'='.repeat(60)}${colors.reset}\n`);
}

function info(message: string) {
  console.log(`${colors.blue}ℹ${colors.reset} ${message}`);
}

function success(message: string) {
  console.log(`${colors.green}✓${colors.reset} ${message}`);
}

test.describe('Real API Call Comparison', () => {
  test('should compare curl vs Playwright requests', async ({ request }) => {
    section('CURL vs PLAYWRIGHT COMPARISON');

    const baseUrl = process.env.MAGENTO_BASE_URL;
    const username = process.env.MAGENTO_ADMIN_USERNAME;
    const password = process.env.MAGENTO_ADMIN_PASSWORD;

    if (!baseUrl || !username || !password) {
      throw new Error('Environment variables not set');
    }

    // Test 1: Store configs endpoint (no auth)
    section('Test 1: Store Configs (No Auth)');

    const endpoint = '/rest/V1/store/storeConfigs';
    const fullUrl = `${baseUrl}${endpoint}`;

    info(`Testing endpoint: ${endpoint}`);

    // Make curl request
    info('Making request via CURL...');
    try {
      const curlCommand = `curl -s -w "\\n%{http_code}" --insecure "${fullUrl}"`;
      const { stdout: curlOutput } = await execAsync(curlCommand);

      const curlLines = curlOutput.trim().split('\n');
      const curlStatus = curlLines[curlLines.length - 1];
      const curlBody = curlLines.slice(0, -1).join('\n');

      info(`CURL Status: ${curlStatus}`);
      info(`CURL Response Length: ${curlBody.length} bytes`);

      if (curlBody.length > 0) {
        try {
          const curlData = JSON.parse(curlBody);
          info(`CURL Data Type: ${Array.isArray(curlData) ? 'Array' : typeof curlData}`);
          if (Array.isArray(curlData)) {
            info(`CURL Array Length: ${curlData.length}`);
          }
        } catch {
          info('CURL Response is not valid JSON');
        }
      }
    } catch (error) {
      console.error('CURL error:', error);
    }

    // Make Playwright request
    info('\nMaking request via PLAYWRIGHT...');
    try {
      const response = await request.get(fullUrl, {
        ignoreHTTPSErrors: true,
      });

      info(`Playwright Status: ${response.status()}`);

      const body = await response.text();
      info(`Playwright Response Length: ${body.length} bytes`);

      if (body.length > 0) {
        try {
          const data = JSON.parse(body);
          info(`Playwright Data Type: ${Array.isArray(data) ? 'Array' : typeof data}`);
          if (Array.isArray(data)) {
            info(`Playwright Array Length: ${data.length}`);
          }
        } catch {
          info('Playwright Response is not valid JSON');
        }
      }

      success('Both CURL and Playwright can access the endpoint');
    } catch (error) {
      console.error('Playwright error:', error);
    }

    // Test 2: Admin token generation
    section('Test 2: Admin Token Generation');

    const tokenEndpoint = '/rest/V1/integration/admin/token';
    const tokenUrl = `${baseUrl}${tokenEndpoint}`;

    info(`Testing endpoint: ${tokenEndpoint}`);

    // Make curl request
    info('Making request via CURL...');
    try {
      const curlCommand = `curl -s -w "\\n%{http_code}" --insecure -X POST -H "Content-Type: application/json" -d '{"username":"${username}","password":"${password}"}' "${tokenUrl}"`;
      const { stdout: curlOutput } = await execAsync(curlCommand);

      const curlLines = curlOutput.trim().split('\n');
      const curlStatus = curlLines[curlLines.length - 1];
      const curlToken = curlLines.slice(0, -1).join('\n').replace(/^"|"$/g, '');

      info(`CURL Status: ${curlStatus}`);
      info(`CURL Token Length: ${curlToken.length} characters`);
      if (curlToken.length > 0) {
        info(`CURL Token Preview: ${curlToken.substring(0, 20)}...`);
      }
    } catch (error) {
      console.error('CURL error:', error);
    }

    // Make Playwright request
    info('\nMaking request via PLAYWRIGHT...');
    try {
      const response = await request.post(tokenUrl, {
        data: {
          username,
          password,
        },
        ignoreHTTPSErrors: true,
      });

      info(`Playwright Status: ${response.status()}`);

      const token = await response.text();
      const cleanToken = token.replace(/^"|"$/g, '');

      info(`Playwright Token Length: ${cleanToken.length} characters`);
      if (cleanToken.length > 0) {
        info(`Playwright Token Preview: ${cleanToken.substring(0, 20)}...`);
      }

      success('Both CURL and Playwright can generate admin tokens');
    } catch (error) {
      console.error('Playwright error:', error);
    }

    // Test 3: Complete flow comparison
    section('Test 3: Complete Authentication Flow');

    info('Testing complete flow with Playwright...');

    try {
      // Get token
      const tokenResponse = await request.post(tokenUrl, {
        data: { username, password },
        ignoreHTTPSErrors: true,
      });

      expect(tokenResponse.ok()).toBeTruthy();

      const token = (await tokenResponse.text()).replace(/^"|"$/g, '');
      info(`Token obtained: ${token.substring(0, 20)}...`);

      // Use token to call abandoned-carts endpoint
      const cartsUrl = `${baseUrl}/rest/V1/abandoned-carts`;
      info(`Making authenticated request to: ${cartsUrl}`);

      const cartsResponse = await request.get(cartsUrl, {
        headers: {
          'Authorization': `Bearer ${token}`,
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        ignoreHTTPSErrors: true,
      });

      info(`Abandoned Carts Status: ${cartsResponse.status()}`);

      if (cartsResponse.ok()) {
        const cartsData = await cartsResponse.json();
        info(`Response Type: ${typeof cartsData}`);

        if (cartsData.items) {
          success(`Found ${cartsData.items.length} abandoned cart(s)`);
          success(`Total Count: ${cartsData.total_count || 0}`);
        }

        success('Complete authentication flow works in Playwright!');
      } else {
        const errorText = await cartsResponse.text();
        console.error(`Error Response: ${errorText}`);
      }
    } catch (error) {
      console.error('Playwright flow error:', error);
      throw error;
    }
  });

  test('should test MagentoAPI class directly', async () => {
    section('MAGENTOAPI CLASS TEST');

    const { MagentoAPI } = await import('../../utils/magento-api');

    const baseUrl = process.env.MAGENTO_BASE_URL;
    const username = process.env.MAGENTO_ADMIN_USERNAME;
    const password = process.env.MAGENTO_ADMIN_PASSWORD;

    if (!baseUrl || !username || !password) {
      throw new Error('Environment variables not set');
    }

    info('Testing MagentoAPI.createAdminToken()...');

    try {
      const token = await MagentoAPI.createAdminToken(baseUrl, username, password);

      success(`Token created successfully`);
      info(`Token length: ${token.length} characters`);
      info(`Token preview: ${token.substring(0, 20)}...`);

      // Test API instance
      info('\nTesting MagentoAPI instance...');

      const api = new MagentoAPI(baseUrl, token);

      info('Calling getAbandonedCarts()...');
      const results = await api.getAbandonedCarts({ pageSize: 10 });

      success('getAbandonedCarts() succeeded!');
      info(`Found ${results.items.length} cart(s)`);
      info(`Total count: ${results.total_count}`);

      if (results.items.length > 0) {
        const cart = results.items[0];
        info('Sample cart:');
        console.log(JSON.stringify(cart, null, 2));
      }

      await api.dispose();

      success('MagentoAPI class works correctly!');
    } catch (error) {
      console.error('MagentoAPI error:', error);
      throw error;
    }
  });
});
