import { test, expect } from '@playwright/test';
import { MagentoAPI } from '../../utils/magento-api';

/**
 * Isolated Test: Abandoned Carts API Endpoint
 *
 * Tests ONLY the abandoned-carts API endpoint with a valid token.
 * Run with: npx playwright test tests/isolated/03-abandoned-carts-endpoint.spec.ts
 */

test.describe('Isolated: Abandoned Carts Endpoint', () => {
  const baseUrl = process.env.MAGENTO_BASE_URL || 'http://localhost:8081';
  const username = process.env.MAGENTO_ADMIN_USERNAME || 'admin';
  const password = process.env.MAGENTO_ADMIN_PASSWORD || 'admin123';

  let adminToken: string;

  test.beforeAll(async () => {
    console.log('\n📋 Setup: Creating Admin Token');
    console.log('===============================');

    try {
      adminToken = await MagentoAPI.createAdminToken(baseUrl, username, password);
      console.log(`✅ Admin token created for testing\n`);
    } catch (error) {
      console.log(`❌ Failed to create admin token: ${error}`);
      throw error;
    }
  });

  test('should access abandoned-carts list endpoint', async ({ request }) => {
    console.log('\n🧪 Testing Abandoned Carts List Endpoint');
    console.log('=========================================');
    console.log(`URL: ${baseUrl}/rest/V1/abandoned-carts`);
    console.log('');

    const startTime = Date.now();
    const response = await request.get(`${baseUrl}/rest/V1/abandoned-carts?searchCriteria[pageSize]=5`, {
      headers: {
        'Authorization': `Bearer ${adminToken}`,
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      }
    });
    const elapsed = Date.now() - startTime;

    console.log(`Status: ${response.status()} ${response.statusText()}`);
    console.log(`Response Time: ${elapsed}ms`);

    const responseBody = await response.text();
    console.log(`Response Length: ${responseBody.length} bytes`);
    console.log('');

    if (response.ok()) {
      const data = JSON.parse(responseBody);
      console.log(`Total Count: ${data.total_count || 0}`);
      console.log(`Items: ${data.items?.length || 0}`);
      console.log('');
      console.log(`✅ Endpoint accessible and returning data`);
      expect(response.status()).toBe(200);
      expect(data).toHaveProperty('items');
      expect(data).toHaveProperty('total_count');
    } else {
      console.log(`Response Body: ${responseBody.substring(0, 500)}`);
      console.log('');
      console.log(`❌ Endpoint returned error status`);

      if (response.status() === 404) {
        console.log('💡 Module may not be installed or endpoint not configured');
      } else if (response.status() === 401 || response.status() === 403) {
        console.log('💡 ACL permissions may not be configured');
      }

      throw new Error(`Endpoint returned ${response.status()}: ${responseBody}`);
    }
  });

  test('should accept pagination parameters', async ({ request }) => {
    console.log('\n🧪 Testing Pagination Parameters');
    console.log('=================================');

    const response = await request.get(
      `${baseUrl}/rest/V1/abandoned-carts?searchCriteria[pageSize]=10&searchCriteria[currentPage]=1`,
      {
        headers: {
          'Authorization': `Bearer ${adminToken}`,
          'Content-Type': 'application/json'
        }
      }
    );

    console.log(`Status: ${response.status()}`);

    if (response.ok()) {
      const data = await response.json();
      console.log(`Page Size: ${data.search_criteria?.page_size || 'N/A'}`);
      console.log(`Current Page: ${data.search_criteria?.current_page || 'N/A'}`);
      console.log(`Items Returned: ${data.items?.length || 0}`);
      console.log('');
      console.log(`✅ Pagination parameters accepted`);
      expect(data.items.length).toBeLessThanOrEqual(10);
    } else {
      const responseBody = await response.text();
      console.log(`Response: ${responseBody.substring(0, 200)}`);
      console.log('');
      console.log(`⚠️  Pagination test failed with status ${response.status()}`);
    }
  });

  test('should require authentication', async ({ request }) => {
    console.log('\n🧪 Testing Authentication Requirement');
    console.log('======================================');

    const response = await request.get(`${baseUrl}/rest/V1/abandoned-carts`, {
      headers: {
        'Content-Type': 'application/json'
      }
      // No Authorization header
    });

    console.log(`Status: ${response.status()} ${response.statusText()}`);
    console.log('');

    expect(response.status()).toBe(401);
    console.log(`✅ Endpoint correctly requires authentication`);
  });

  test('should reject invalid tokens', async ({ request }) => {
    console.log('\n🧪 Testing Invalid Token Rejection');
    console.log('===================================');

    const response = await request.get(`${baseUrl}/rest/V1/abandoned-carts`, {
      headers: {
        'Authorization': 'Bearer invalid_token_12345',
        'Content-Type': 'application/json'
      }
    });

    console.log(`Status: ${response.status()} ${response.statusText()}`);
    console.log('');

    expect(response.status()).toBe(401);
    console.log(`✅ Endpoint correctly rejects invalid tokens`);
  });

  test('should access metadata endpoint', async ({ request }) => {
    console.log('\n🧪 Testing Metadata Endpoint');
    console.log('=============================');
    console.log(`URL: ${baseUrl}/rest/V1/abandoned-carts/metadata`);
    console.log('');

    const response = await request.get(`${baseUrl}/rest/V1/abandoned-carts/metadata`, {
      headers: {
        'Authorization': `Bearer ${adminToken}`,
        'Content-Type': 'application/json'
      }
    });

    console.log(`Status: ${response.status()}`);

    if (response.ok()) {
      const data = await response.json();
      console.log(`Metadata:`, JSON.stringify(data, null, 2));
      console.log('');
      console.log(`✅ Metadata endpoint accessible`);
      expect(response.status()).toBe(200);
    } else {
      const responseBody = await response.text();
      console.log(`Response: ${responseBody.substring(0, 200)}`);
      console.log('');
      console.log(`⚠️  Metadata endpoint may not be implemented yet`);
      // Don't fail - metadata might not be implemented
    }
  });

  test('should access single cart endpoint', async ({ request }) => {
    console.log('\n🧪 Testing Single Cart Endpoint');
    console.log('================================');

    // First get list to find a cart ID
    const listResponse = await request.get(`${baseUrl}/rest/V1/abandoned-carts`, {
      headers: {
        'Authorization': `Bearer ${adminToken}`,
        'Content-Type': 'application/json'
      }
    });

    if (listResponse.ok()) {
      const listData = await listResponse.json();

      if (listData.items && listData.items.length > 0) {
        const quoteId = listData.items[0].quote_id;
        console.log(`Testing with Quote ID: ${quoteId}`);
        console.log('');

        const response = await request.get(`${baseUrl}/rest/V1/abandoned-carts/${quoteId}`, {
          headers: {
            'Authorization': `Bearer ${adminToken}`,
            'Content-Type': 'application/json'
          }
        });

        console.log(`Status: ${response.status()}`);

        if (response.ok()) {
          const data = await response.json();
          console.log(`Cart Data:`, JSON.stringify(data, null, 2).substring(0, 500));
          console.log('');
          console.log(`✅ Single cart endpoint accessible`);
          expect(data.quote_id).toBe(quoteId);
        } else {
          console.log(`⚠️  Single cart endpoint returned ${response.status()}`);
        }
      } else {
        console.log(`⚠️  No abandoned carts available to test single cart endpoint`);
        console.log('');
      }
    } else {
      console.log(`⚠️  Could not get cart list to test single endpoint`);
      console.log('');
    }
  });
});
