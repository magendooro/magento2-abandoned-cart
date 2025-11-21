/**
 * Setup Request Logging Fixture
 *
 * This provides a Playwright test fixture that automatically logs
 * all network requests and responses during tests.
 *
 * Usage in tests:
 *   import { test } from '../utils/setup-request-logging';
 *
 *   test('my test', async ({ page }) => {
 *     // All requests will be automatically logged
 *     await page.goto('...');
 *   });
 */

import { test as base } from '@playwright/test';
import { RequestLogger } from './request-logger';

interface RequestLoggingFixtures {
  page: any;
  requestLogger: RequestLogger;
}

/**
 * Extended test with automatic request logging
 */
export const test = base.extend<RequestLoggingFixtures>({
  requestLogger: async ({}, use) => {
    const logger = new RequestLogger({
      enabled: process.env.DEBUG === 'true' || process.env.LOG_REQUESTS === 'true',
      logToConsole: true,
      logToFile: true,
      includeHeaders: process.env.LOG_HEADERS === 'true',
      includeBody: process.env.LOG_BODY === 'true',
    });

    await use(logger);

    // Print summary after test
    if (logger.getLogs().length > 0) {
      logger.printSummary();
    }
  },

  page: async ({ page, requestLogger }, use) => {
    // Attach logger to page
    requestLogger.attachToPage(page);

    // Log page navigation
    page.on('framenavigated', frame => {
      if (frame === page.mainFrame()) {
        console.log(`📄 Navigated to: ${frame.url()}`);
      }
    });

    // Log console messages from page
    page.on('console', msg => {
      const type = msg.type();
      if (type === 'error') {
        console.log(`🔴 Browser Console Error: ${msg.text()}`);
      } else if (type === 'warning') {
        console.log(`🟡 Browser Console Warning: ${msg.text()}`);
      }
    });

    // Log page errors
    page.on('pageerror', error => {
      console.log(`🔴 Page Error: ${error.message}`);
    });

    await use(page);
  },
});

export { expect } from '@playwright/test';
