import { test, expect } from '@playwright/test';

/**
 * Isolated Test: Admin Token Creation
 *
 * Tests ONLY the admin token generation without any other dependencies.
 * Run with: npx playwright test tests/isolated/01-token-creation.spec.ts
 */

test.describe('Isolated: Admin Token Creation', () => {
  test('should create admin token with valid credentials', async ({ request }) => {
    const baseUrl = process.env.MAGENTO_BASE_URL || 'http://localhost:8081';
    const username = process.env.MAGENTO_ADMIN_USERNAME || 'admin';
    const password = process.env.MAGENTO_ADMIN_PASSWORD || 'admin123';

    console.log('\n🧪 Testing Admin Token Creation');
    console.log('================================');
    console.log(`Base URL: ${baseUrl}`);
    console.log(`Username: ${username}`);
    console.log(`Password: ${'*'.repeat(password.length)}`);
    console.log('');

    // Make the request
    const response = await request.post(`${baseUrl}/rest/V1/integration/admin/token`, {
      data: {
        username: username,
        password: password
      },
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      }
    });

    console.log(`Status: ${response.status()} ${response.statusText()}`);

    const responseBody = await response.text();
    console.log(`Response: ${responseBody.substring(0, 100)}...`);
    console.log('');

    // Assertions
    expect(response.status()).toBe(200);
    expect(responseBody).toBeTruthy();

    // Token should be a non-empty string
    const token = responseBody.replace(/^"|"$/g, '');
    expect(token.length).toBeGreaterThan(20);

    console.log(`✅ Token created successfully`);
    console.log(`Token length: ${token.length} characters`);
    console.log(`Token preview: ${token.substring(0, 30)}...`);
  });

  test('should fail with invalid credentials', async ({ request }) => {
    const baseUrl = process.env.MAGENTO_BASE_URL || 'http://localhost:8081';

    console.log('\n🧪 Testing Invalid Credentials');
    console.log('================================');

    const response = await request.post(`${baseUrl}/rest/V1/integration/admin/token`, {
      data: {
        username: 'invalid_user',
        password: 'wrong_password'
      },
      headers: {
        'Content-Type': 'application/json'
      }
    });

    console.log(`Status: ${response.status()} ${response.statusText()}`);

    const responseBody = await response.text();
    console.log(`Response: ${responseBody}`);
    console.log('');

    expect(response.status()).toBe(401);
    console.log(`✅ Correctly rejected invalid credentials`);
  });

  test('should handle missing credentials', async ({ request }) => {
    const baseUrl = process.env.MAGENTO_BASE_URL || 'http://localhost:8081';

    console.log('\n🧪 Testing Missing Credentials');
    console.log('================================');

    const response = await request.post(`${baseUrl}/rest/V1/integration/admin/token`, {
      data: {},
      headers: {
        'Content-Type': 'application/json'
      }
    });

    console.log(`Status: ${response.status()} ${response.statusText()}`);

    const responseBody = await response.text();
    console.log(`Response: ${responseBody}`);
    console.log('');

    // Should return 400 Bad Request or similar
    expect(response.status()).toBeGreaterThanOrEqual(400);
    console.log(`✅ Correctly rejected missing credentials`);
  });
});
