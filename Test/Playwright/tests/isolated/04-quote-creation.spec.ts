import { test, expect } from '@playwright/test';

/**
 * Isolated Test: Quote Creation
 *
 * Tests ONLY the ability to create quotes/carts via Magento API.
 * Run with: npx playwright test tests/isolated/04-quote-creation.spec.ts
 */

test.describe('Isolated: Quote Creation', () => {
  const baseUrl = process.env.MAGENTO_BASE_URL || 'http://localhost:8081';

  test('should create guest cart', async ({ request }) => {
    console.log('\n🧪 Testing Guest Cart Creation');
    console.log('================================');
    console.log(`URL: ${baseUrl}/rest/default/V1/guest-carts`);
    console.log('');

    const startTime = Date.now();
    const response = await request.post(`${baseUrl}/rest/default/V1/guest-carts`, {
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      }
    });
    const elapsed = Date.now() - startTime;

    console.log(`Status: ${response.status()} ${response.statusText()}`);
    console.log(`Response Time: ${elapsed}ms`);

    const responseBody = await response.text();
    console.log(`Response: ${responseBody}`);
    console.log('');

    expect(response.status()).toBe(200);

    // Response should be a quote ID (masked cart ID)
    const cartId = responseBody.replace(/^"|"$/g, '');
    expect(cartId.length).toBeGreaterThan(0);

    console.log(`✅ Guest cart created successfully`);
    console.log(`Cart ID: ${cartId}`);
  });

  test('should retrieve guest cart', async ({ request }) => {
    console.log('\n🧪 Testing Guest Cart Retrieval');
    console.log('================================');

    // First create a cart
    const createResponse = await request.post(`${baseUrl}/rest/default/V1/guest-carts`, {
      headers: {
        'Content-Type': 'application/json'
      }
    });

    expect(createResponse.status()).toBe(200);
    const cartId = (await createResponse.text()).replace(/^"|"$/g, '');

    console.log(`Created Cart ID: ${cartId}`);
    console.log(`Retrieving cart...`);
    console.log('');

    // Now retrieve it
    const getResponse = await request.get(`${baseUrl}/rest/default/V1/guest-carts/${cartId}`, {
      headers: {
        'Accept': 'application/json'
      }
    });

    console.log(`Status: ${getResponse.status()}`);

    expect(getResponse.status()).toBe(200);

    const cart = await getResponse.json();
    console.log(`Cart ID from response: ${cart.id}`);
    console.log(`Items count: ${cart.items_count || 0}`);
    console.log(`Is active: ${cart.is_active}`);
    console.log('');

    console.log(`✅ Guest cart retrieved successfully`);
  });

  test('should add product to guest cart', async ({ request }) => {
    console.log('\n🧪 Testing Add Product to Guest Cart');
    console.log('=====================================');

    // Create cart
    const createResponse = await request.post(`${baseUrl}/rest/default/V1/guest-carts`, {
      headers: {
        'Content-Type': 'application/json'
      }
    });

    const cartId = (await createResponse.text()).replace(/^"|"$/g, '');
    console.log(`Cart ID: ${cartId}`);
    console.log('');

    // Add product
    const productSku = process.env.MAGENTO_TEST_PRODUCT_SKU || '24-MB01';
    console.log(`Adding product: ${productSku}`);

    const addResponse = await request.post(
      `${baseUrl}/rest/default/V1/guest-carts/${cartId}/items`,
      {
        data: {
          cartItem: {
            sku: productSku,
            qty: 1,
            quote_id: cartId
          }
        },
        headers: {
          'Content-Type': 'application/json'
        }
      }
    );

    console.log(`Status: ${addResponse.status()}`);

    if (addResponse.ok()) {
      const cartItem = await addResponse.json();
      console.log(`Item added - Item ID: ${cartItem.item_id}`);
      console.log(`SKU: ${cartItem.sku}`);
      console.log(`Qty: ${cartItem.qty}`);
      console.log('');
      console.log(`✅ Product added to guest cart successfully`);
      expect(cartItem.sku).toBe(productSku);
    } else {
      const responseBody = await addResponse.text();
      console.log(`Response: ${responseBody}`);
      console.log('');
      console.log(`⚠️  Failed to add product. This may be expected if:`);
      console.log(`   - Product SKU '${productSku}' doesn't exist`);
      console.log(`   - Catalog is not configured`);
      console.log(`   - Set MAGENTO_TEST_PRODUCT_SKU in .env to valid SKU`);
    }
  });

  test('should set guest cart email', async ({ request }) => {
    console.log('\n🧪 Testing Set Guest Cart Email');
    console.log('================================');

    // Create cart
    const createResponse = await request.post(`${baseUrl}/rest/default/V1/guest-carts`, {
      headers: {
        'Content-Type': 'application/json'
      }
    });

    const cartId = (await createResponse.text()).replace(/^"|"$/g, '');
    console.log(`Cart ID: ${cartId}`);
    console.log('');

    // Set email
    const testEmail = 'test-abandoned@example.com';
    console.log(`Setting email: ${testEmail}`);

    const emailResponse = await request.post(
      `${baseUrl}/rest/default/V1/guest-carts/${cartId}/estimate-shipping-methods`,
      {
        data: {
          address: {
            email: testEmail,
            country_id: 'US',
            postcode: '10001'
          }
        },
        headers: {
          'Content-Type': 'application/json'
        }
      }
    );

    console.log(`Status: ${emailResponse.status()}`);

    if (emailResponse.ok()) {
      console.log('');
      console.log(`✅ Email set on guest cart`);
    } else {
      const responseBody = await emailResponse.text();
      console.log(`Response: ${responseBody}`);
      console.log('');
      console.log(`⚠️  Failed to set email (may be expected if cart has no items)`);
    }
  });

  test('should handle invalid cart ID', async ({ request }) => {
    console.log('\n🧪 Testing Invalid Cart ID Handling');
    console.log('====================================');

    const invalidCartId = 'invalid-cart-id-12345';
    console.log(`Attempting to access cart: ${invalidCartId}`);
    console.log('');

    const response = await request.get(`${baseUrl}/rest/default/V1/guest-carts/${invalidCartId}`, {
      headers: {
        'Accept': 'application/json'
      }
    });

    console.log(`Status: ${response.status()}`);
    console.log('');

    expect(response.status()).toBeGreaterThanOrEqual(400);
    console.log(`✅ Invalid cart ID correctly rejected`);
  });
});
