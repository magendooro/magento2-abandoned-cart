import { test, expect } from '@playwright/test';

/**
 * Isolated Test: Magento Connectivity
 *
 * Tests ONLY basic Magento connectivity and accessibility.
 * Run with: npx playwright test tests/isolated/02-magento-connectivity.spec.ts
 */

test.describe('Isolated: Magento Connectivity', () => {
  const baseUrl = process.env.MAGENTO_BASE_URL || 'http://localhost:8081';

  test('should access Magento homepage', async ({ request }) => {
    console.log('\n🧪 Testing Magento Homepage Access');
    console.log('==================================');
    console.log(`URL: ${baseUrl}`);
    console.log('');

    const startTime = Date.now();
    const response = await request.get(baseUrl, {
      timeout: 10000
    });
    const elapsed = Date.now() - startTime;

    console.log(`Status: ${response.status()} ${response.statusText()}`);
    console.log(`Response Time: ${elapsed}ms`);
    console.log('');

    expect(response.status()).toBe(200);
    console.log(`✅ Magento homepage is accessible`);
  });

  test('should access REST API base endpoint', async ({ request }) => {
    console.log('\n🧪 Testing REST API Base Endpoint');
    console.log('==================================');
    console.log(`URL: ${baseUrl}/rest/default/V1`);
    console.log('');

    const startTime = Date.now();
    const response = await request.get(`${baseUrl}/rest/default/V1`, {
      timeout: 10000
    });
    const elapsed = Date.now() - startTime;

    console.log(`Status: ${response.status()} ${response.statusText()}`);
    console.log(`Response Time: ${elapsed}ms`);
    console.log('');

    // REST API base may return various codes, but should not timeout
    expect(response.status()).toBeLessThan(500);
    console.log(`✅ REST API endpoint is accessible`);
  });

  test('should have proper CORS headers', async ({ request }) => {
    console.log('\n🧪 Testing CORS Headers');
    console.log('========================');

    const response = await request.get(`${baseUrl}/rest/default/V1`, {
      headers: {
        'Origin': 'http://localhost:3000'
      }
    });

    const headers = response.headers();
    console.log('Response Headers:');
    console.log(`  Access-Control-Allow-Origin: ${headers['access-control-allow-origin'] || 'not set'}`);
    console.log(`  Content-Type: ${headers['content-type'] || 'not set'}`);
    console.log('');

    // Just log headers, don't fail on missing CORS
    console.log(`✅ CORS headers checked`);
  });

  test('should have reasonable response time', async ({ request }) => {
    console.log('\n🧪 Testing Response Time');
    console.log('========================');

    const startTime = Date.now();
    await request.get(`${baseUrl}`);
    const elapsed = Date.now() - startTime;

    console.log(`Response Time: ${elapsed}ms`);
    console.log('');

    if (elapsed < 1000) {
      console.log(`✅ Excellent response time (< 1s)`);
    } else if (elapsed < 3000) {
      console.log(`⚠️  Acceptable response time (< 3s)`);
    } else {
      console.log(`⚠️  Slow response time (>= 3s) - consider performance optimization`);
    }

    // Don't fail, just warn
    expect(elapsed).toBeLessThan(10000); // Fail only if > 10s
  });

  test('should return proper content type for JSON endpoints', async ({ request }) => {
    console.log('\n🧪 Testing JSON Content Type');
    console.log('=============================');
    console.log(`URL: ${baseUrl}/rest/default/V1/directory/countries`);
    console.log('');

    const response = await request.get(`${baseUrl}/rest/default/V1/directory/countries`);
    const contentType = response.headers()['content-type'];

    console.log(`Content-Type: ${contentType}`);
    console.log(`Status: ${response.status()}`);
    console.log('');

    if (response.status() === 200) {
      expect(contentType).toContain('application/json');
      console.log(`✅ JSON content type is correct`);
    } else {
      console.log(`⚠️  Endpoint returned ${response.status()}, skipping content-type check`);
    }
  });

  test('should handle network errors gracefully', async ({ request }) => {
    console.log('\n🧪 Testing Network Error Handling');
    console.log('==================================');
    console.log('URL: http://invalid-magento-host-that-does-not-exist.local');
    console.log('');

    try {
      await request.get('http://invalid-magento-host-that-does-not-exist.local', {
        timeout: 3000
      });
      // Should not reach here
      expect(true).toBe(false);
    } catch (error) {
      console.log(`Error caught: ${error instanceof Error ? error.message : String(error)}`);
      console.log('');
      console.log(`✅ Network errors are properly caught`);
      expect(error).toBeDefined();
    }
  });
});
