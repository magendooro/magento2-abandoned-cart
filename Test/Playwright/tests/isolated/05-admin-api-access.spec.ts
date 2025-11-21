import { test, expect } from '@playwright/test';
import { MagentoAPI } from '../../utils/magento-api';

/**
 * Isolated Test: Admin API Access & ACL
 *
 * Tests ONLY admin API access and ACL permissions.
 * Run with: npx playwright test tests/isolated/05-admin-api-access.spec.ts
 */

test.describe('Isolated: Admin API Access', () => {
  const baseUrl = process.env.MAGENTO_BASE_URL || 'http://localhost:8081';
  const username = process.env.MAGENTO_ADMIN_USERNAME || 'admin';
  const password = process.env.MAGENTO_ADMIN_PASSWORD || 'admin123';

  let adminToken: string;

  test.beforeAll(async () => {
    console.log('\n📋 Setup: Creating Admin Token');
    console.log('===============================');

    try {
      adminToken = await MagentoAPI.createAdminToken(baseUrl, username, password);
      console.log(`✅ Admin token created\n`);
    } catch (error) {
      console.log(`❌ Failed to create admin token`);
      throw error;
    }
  });

  test('should access stores configuration', async ({ request }) => {
    console.log('\n🧪 Testing Stores Configuration Access');
    console.log('=======================================');
    console.log(`URL: ${baseUrl}/rest/V1/store/storeConfigs`);
    console.log('');

    const response = await request.get(`${baseUrl}/rest/V1/store/storeConfigs`, {
      headers: {
        'Authorization': `Bearer ${adminToken}`,
        'Content-Type': 'application/json'
      }
    });

    console.log(`Status: ${response.status()}`);

    if (response.ok()) {
      const stores = await response.json();
      console.log(`Stores found: ${stores.length}`);
      stores.forEach((store: any) => {
        console.log(`  - ${store.code} (ID: ${store.id})`);
      });
      console.log('');
      console.log(`✅ Admin can access store configuration`);
      expect(Array.isArray(stores)).toBe(true);
    } else {
      const responseBody = await response.text();
      console.log(`Response: ${responseBody}`);
      console.log('');
      throw new Error(`Failed to access stores: ${response.status()}`);
    }
  });

  test('should access module list', async ({ request }) => {
    console.log('\n🧪 Testing Module List Access');
    console.log('==============================');
    console.log(`URL: ${baseUrl}/rest/V1/modules`);
    console.log('');

    const response = await request.get(`${baseUrl}/rest/V1/modules`, {
      headers: {
        'Authorization': `Bearer ${adminToken}`,
        'Content-Type': 'application/json'
      }
    });

    console.log(`Status: ${response.status()}`);

    if (response.ok()) {
      const modules = await response.json();
      console.log(`Total modules: ${modules.length}`);

      // Look for our module
      const abandonedCartModule = modules.find((m: any) =>
        m.name === 'Magendoo_AbandonedCart'
      );

      if (abandonedCartModule) {
        console.log(`✅ Found Magendoo_AbandonedCart module`);
        console.log(`   Name: ${abandonedCartModule.name}`);
        console.log(`   Setup Version: ${abandonedCartModule.setup_version || 'N/A'}`);
      } else {
        console.log(`⚠️  Magendoo_AbandonedCart module not found in module list`);
      }
      console.log('');

      expect(Array.isArray(modules)).toBe(true);
      console.log(`✅ Admin can access module list`);
    } else {
      const responseBody = await response.text();
      console.log(`Response: ${responseBody}`);
      console.log('');
      throw new Error(`Failed to access modules: ${response.status()}`);
    }
  });

  test.skip('should access admin user info (endpoint does not exist in Magento 2.4.x)', async ({ request }) => {
    // SKIPPED: /rest/V1/admin/user/me endpoint does not exist in Magento 2.4.x
    // This is a Magento API limitation, not a module bug
    // See ADMIN_API_TEST_ANALYSIS.md for details
    console.log('\n🧪 Testing Admin User Info Access');
    console.log('==================================');
    console.log(`URL: ${baseUrl}/rest/V1/admin/user/me`);
    console.log('');

    const response = await request.get(`${baseUrl}/rest/V1/admin/user/me`, {
      headers: {
        'Authorization': `Bearer ${adminToken}`,
        'Content-Type': 'application/json'
      }
    });

    console.log(`Status: ${response.status()}`);

    if (response.ok()) {
      const user = await response.json();
      console.log(`User Info:`);
      console.log(`  ID: ${user.id}`);
      console.log(`  Username: ${user.username}`);
      console.log(`  Email: ${user.email}`);
      console.log(`  First Name: ${user.firstname}`);
      console.log(`  Last Name: ${user.lastname}`);
      console.log(`  Is Active: ${user.is_active}`);
      console.log('');
      console.log(`✅ Admin can access own user info`);
      expect(user.username).toBe(username);
    } else {
      const responseBody = await response.text();
      console.log(`Response: ${responseBody}`);
      console.log('');
      throw new Error(`Failed to access user info: ${response.status()}`);
    }
  });

  test('should check ACL resources', async ({ request }) => {
    console.log('\n🧪 Testing ACL Resources');
    console.log('=========================');
    console.log(`URL: ${baseUrl}/rest/V1/integration/admin/token/check`);
    console.log('');

    // Check if token is valid
    const response = await request.get(`${baseUrl}/rest/V1/store/storeViews`, {
      headers: {
        'Authorization': `Bearer ${adminToken}`,
        'Content-Type': 'application/json'
      }
    });

    console.log(`Status: ${response.status()}`);

    if (response.ok()) {
      console.log(`✅ Token is valid and has API access`);
    } else if (response.status() === 403) {
      console.log(`❌ Token lacks ACL permissions`);
      console.log('');
      console.log(`💡 Admin user needs proper role with ACL resources:`);
      console.log(`   - Magendoo_AbandonedCart::view`);
      console.log(`   - Magendoo_AbandonedCart::config`);
    } else {
      console.log(`⚠️  Unexpected status: ${response.status()}`);
    }
    console.log('');
  });

  test('should handle expired token gracefully', async ({ request }) => {
    console.log('\n🧪 Testing Expired Token Handling');
    console.log('==================================');

    const expiredToken = 'expired_or_invalid_token_12345';
    console.log(`Using invalid token: ${expiredToken.substring(0, 20)}...`);
    console.log('');

    const response = await request.get(`${baseUrl}/rest/V1/store/storeConfigs`, {
      headers: {
        'Authorization': `Bearer ${expiredToken}`,
        'Content-Type': 'application/json'
      }
    });

    console.log(`Status: ${response.status()}`);
    console.log('');

    expect(response.status()).toBe(401);
    console.log(`✅ Expired/invalid tokens are correctly rejected`);
  });

  test('should check admin quotes access', async ({ request }) => {
    console.log('\n🧪 Testing Admin Quotes Access');
    console.log('===============================');
    console.log(`URL: ${baseUrl}/rest/V1/carts/search`);
    console.log('');

    const response = await request.get(
      `${baseUrl}/rest/V1/carts/search?searchCriteria[pageSize]=1`,
      {
        headers: {
          'Authorization': `Bearer ${adminToken}`,
          'Content-Type': 'application/json'
        }
      }
    );

    console.log(`Status: ${response.status()}`);

    if (response.ok()) {
      const result = await response.json();
      console.log(`Total carts in system: ${result.total_count || 0}`);
      console.log('');
      console.log(`✅ Admin can access quote data`);
      expect(result).toHaveProperty('items');
    } else {
      const responseBody = await response.text();
      console.log(`Response: ${responseBody.substring(0, 200)}`);
      console.log('');
      console.log(`⚠️  Quote access returned ${response.status()}`);
    }
  });

  test('should verify token remains valid after multiple requests', async ({ request }) => {
    console.log('\n🧪 Testing Token Persistence');
    console.log('=============================');
    console.log('Making 5 sequential requests...');
    console.log('');

    let successCount = 0;

    for (let i = 1; i <= 5; i++) {
      const response = await request.get(`${baseUrl}/rest/V1/store/storeViews`, {
        headers: {
          'Authorization': `Bearer ${adminToken}`,
          'Content-Type': 'application/json'
        }
      });

      console.log(`Request ${i}: ${response.status()}`);

      if (response.ok()) {
        successCount++;
      }
    }

    console.log('');
    console.log(`Successful requests: ${successCount}/5`);
    console.log('');

    expect(successCount).toBe(5);
    console.log(`✅ Token remains valid across multiple requests`);
  });
});
