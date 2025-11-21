#!/usr/bin/env node

/**
 * Configuration Validator
 *
 * Validates the test environment configuration and performs
 * connectivity tests to ensure everything is set up correctly.
 *
 * Usage: node validate-config.ts
 * Or: npm run validate-config
 */

import * as fs from 'fs';
import * as path from 'path';
import * as dotenv from 'dotenv';
import { execSync } from 'child_process';

// Color codes
const colors = {
  reset: '\x1b[0m',
  green: '\x1b[32m',
  red: '\x1b[31m',
  yellow: '\x1b[33m',
  blue: '\x1b[34m',
  cyan: '\x1b[36m',
  bold: '\x1b[1m',
};

function print_header(title: string) {
  console.log(`\n${colors.bold}${colors.cyan}${'='.repeat(70)}${colors.reset}`);
  console.log(`${colors.bold}${colors.cyan}${title}${colors.reset}`);
  console.log(`${colors.bold}${colors.cyan}${'='.repeat(70)}${colors.reset}\n`);
}

function print_section(title: string) {
  console.log(`\n${colors.bold}${colors.blue}--- ${title} ---${colors.reset}\n`);
}

function success(message: string) {
  console.log(`${colors.green}✓${colors.reset} ${message}`);
}

function error(message: string) {
  console.log(`${colors.red}✗${colors.reset} ${message}`);
}

function warn(message: string) {
  console.log(`${colors.yellow}⚠${colors.reset} ${message}`);
}

function info(message: string) {
  console.log(`${colors.blue}ℹ${colors.reset} ${message}`);
}

interface ValidationResult {
  passed: boolean;
  errors: string[];
  warnings: string[];
}

const result: ValidationResult = {
  passed: true,
  errors: [],
  warnings: [],
};

function addError(message: string) {
  result.passed = false;
  result.errors.push(message);
  error(message);
}

function addWarning(message: string) {
  result.warnings.push(message);
  warn(message);
}

async function main() {
  print_header('CONFIGURATION VALIDATOR');

  // Step 1: Check Node.js version
  print_section('Step 1: Node.js Environment');

  const nodeVersion = process.version;
  const majorVersion = parseInt(nodeVersion.split('.')[0].substring(1));

  info(`Node.js version: ${nodeVersion}`);

  if (majorVersion >= 18) {
    success('Node.js version is compatible (>= 18)');
  } else {
    addError(`Node.js version ${nodeVersion} is not supported. Requires >= 18.0.0`);
  }

  // Step 2: Check working directory
  print_section('Step 2: Working Directory');

  const cwd = process.cwd();
  info(`Working directory: ${cwd}`);

  if (fs.existsSync(path.join(cwd, 'package.json'))) {
    success('package.json found');
  } else {
    addError('package.json not found in current directory');
  }

  if (fs.existsSync(path.join(cwd, 'playwright.config.ts'))) {
    success('playwright.config.ts found');
  } else {
    addError('playwright.config.ts not found');
  }

  // Step 3: Check .env file
  print_section('Step 3: Environment File');

  const envPath = path.join(cwd, '.env');

  if (!fs.existsSync(envPath)) {
    addError('.env file not found');
    addError('Create .env file with required variables');
    process.exit(1);
  }

  success('.env file exists');

  // Load environment
  const envConfig = dotenv.config({ path: envPath });

  if (envConfig.error) {
    addError(`Failed to parse .env file: ${envConfig.error.message}`);
    process.exit(1);
  }

  success('.env file parsed successfully');

  // Step 4: Validate required variables
  print_section('Step 4: Required Variables');

  const requiredVars = [
    'MAGENTO_BASE_URL',
    'MAGENTO_ADMIN_USERNAME',
    'MAGENTO_ADMIN_PASSWORD',
  ];

  const optionalVars = [
    'STORE_ID',
    'STORE_CODE',
    'TEST_TIMEOUT',
    'API_TIMEOUT',
  ];

  for (const varName of requiredVars) {
    const value = process.env[varName];

    if (!value || value.trim() === '') {
      addError(`${varName} is not set or is empty`);
    } else {
      if (varName.includes('PASSWORD')) {
        success(`${varName}: [SET - ${value.length} chars]`);
      } else {
        success(`${varName}: ${value}`);
      }
    }
  }

  for (const varName of optionalVars) {
    const value = process.env[varName];
    if (value) {
      info(`${varName}: ${value}`);
    } else {
      info(`${varName}: [not set - using default]`);
    }
  }

  // Step 5: Validate URL format
  print_section('Step 5: URL Validation');

  const baseUrl = process.env.MAGENTO_BASE_URL;

  if (baseUrl) {
    try {
      const url = new URL(baseUrl);

      success(`URL is valid: ${url.protocol}//${url.host}`);

      if (url.protocol === 'http:') {
        warn('Using HTTP (not HTTPS) - this is OK for local development');
      }

      if (url.pathname !== '/' && url.pathname !== '') {
        warn(`URL has path: ${url.pathname}`);
      }
    } catch (err) {
      addError(`Invalid URL format: ${baseUrl}`);
    }
  }

  // Step 6: Check dependencies
  print_section('Step 6: Dependencies');

  if (fs.existsSync(path.join(cwd, 'node_modules'))) {
    success('node_modules directory exists');
  } else {
    addError('node_modules not found - run: npm install');
  }

  const dependencies = [
    '@playwright/test',
    'dotenv',
    'typescript',
  ];

  for (const dep of dependencies) {
    const depPath = path.join(cwd, 'node_modules', dep);
    if (fs.existsSync(depPath)) {
      success(`${dep} is installed`);
    } else {
      addError(`${dep} is not installed`);
    }
  }

  // Step 7: Check test files
  print_section('Step 7: Test Files');

  const testsDir = path.join(cwd, 'tests');

  if (fs.existsSync(testsDir)) {
    success('tests directory exists');

    const apiTestsDir = path.join(testsDir, 'api');
    const e2eTestsDir = path.join(testsDir, 'e2e');
    const diagnosticTestsDir = path.join(testsDir, 'diagnostic');

    if (fs.existsSync(apiTestsDir)) {
      success('tests/api directory exists');
    }

    if (fs.existsSync(e2eTestsDir)) {
      success('tests/e2e directory exists');
    }

    if (fs.existsSync(diagnosticTestsDir)) {
      success('tests/diagnostic directory exists');
    } else {
      warn('tests/diagnostic directory not found');
    }
  } else {
    addError('tests directory not found');
  }

  // Step 8: Network connectivity (if curl available)
  print_section('Step 8: Network Connectivity');

  if (baseUrl) {
    try {
      info(`Testing connection to: ${baseUrl}`);

      const curlCommand = `curl -s -o /dev/null -w "%{http_code}" --max-time 5 --insecure "${baseUrl}/"`;

      try {
        const statusCode = execSync(curlCommand, {
          encoding: 'utf8',
          stdio: ['pipe', 'pipe', 'pipe'],
        }).trim();

        info(`HTTP Status: ${statusCode}`);

        if (statusCode === '200' || statusCode === '301' || statusCode === '302') {
          success('Magento is accessible');
        } else {
          addWarning(`Magento returned HTTP ${statusCode}`);
        }
      } catch (err: any) {
        if (err.status === 7) {
          addError('Connection refused - is Magento running?');
        } else if (err.status === 28) {
          addError('Connection timeout');
        } else {
          addWarning(`Could not connect: ${err.message}`);
        }
      }
    } catch (err) {
      addWarning('curl not available - skipping network test');
    }
  }

  // Step 9: Test admin authentication
  print_section('Step 9: Admin Authentication');

  const username = process.env.MAGENTO_ADMIN_USERNAME;
  const password = process.env.MAGENTO_ADMIN_PASSWORD;

  if (baseUrl && username && password) {
    try {
      info('Attempting admin authentication...');

      const tokenUrl = `${baseUrl}/rest/V1/integration/admin/token`;
      const curlCommand = `curl -s -w "\\n%{http_code}" --max-time 10 --insecure -X POST -H "Content-Type: application/json" -d '{"username":"${username}","password":"${password}"}' "${tokenUrl}"`;

      try {
        const output = execSync(curlCommand, {
          encoding: 'utf8',
          stdio: ['pipe', 'pipe', 'pipe'],
        });

        const lines = output.trim().split('\n');
        const statusCode = lines[lines.length - 1];

        info(`HTTP Status: ${statusCode}`);

        if (statusCode === '200') {
          const token = lines.slice(0, -1).join('\n').replace(/^"|"$/g, '');
          success('Admin authentication successful');
          info(`Token length: ${token.length} characters`);
        } else {
          addError('Admin authentication failed');
          addError('Check MAGENTO_ADMIN_USERNAME and MAGENTO_ADMIN_PASSWORD');
        }
      } catch (err: any) {
        addError(`Authentication request failed: ${err.message}`);
      }
    } catch (err) {
      addWarning('Could not test authentication');
    }
  } else {
    warn('Skipping authentication test - credentials not set');
  }

  // Step 10: Check Magento module status (if possible)
  print_section('Step 10: Magento Module Status (Optional)');

  // Try to find Magento root
  let magentoRoot = cwd;
  let found = false;

  for (let i = 0; i < 10; i++) {
    const binMagento = path.join(magentoRoot, 'bin', 'magento');
    if (fs.existsSync(binMagento)) {
      found = true;
      break;
    }
    magentoRoot = path.dirname(magentoRoot);
  }

  if (found) {
    const binMagento = path.join(magentoRoot, 'bin', 'magento');
    info(`Found Magento CLI: ${binMagento}`);

    try {
      const output = execSync(`php "${binMagento}" module:status Magendoo_AbandonedCart`, {
        encoding: 'utf8',
        stdio: ['pipe', 'pipe', 'pipe'],
      });

      console.log(output);

      if (output.includes('Module is enabled')) {
        success('Magendoo_AbandonedCart module is enabled');
      } else if (output.includes('Module is disabled')) {
        addError('Magendoo_AbandonedCart module is disabled');
        info('Enable with: bin/magento module:enable Magendoo_AbandonedCart');
      }
    } catch (err: any) {
      addWarning('Could not check module status');
    }
  } else {
    info('Magento CLI not found (this is OK if testing remotely)');
  }

  // Final summary
  print_header('VALIDATION SUMMARY');

  console.log('');

  if (result.passed) {
    success('Configuration validation PASSED');
    console.log('');
    success('Your test environment is properly configured!');
    console.log('');
    info('You can now run tests:');
    console.log('  npm test');
    console.log('  npm run test:connectivity');
    console.log('  npm run test:api');
    console.log('');
  } else {
    error(`Configuration validation FAILED with ${result.errors.length} error(s)`);
    console.log('');

    if (result.errors.length > 0) {
      console.log(`${colors.red}Errors:${colors.reset}`);
      result.errors.forEach((err, i) => {
        console.log(`  ${i + 1}. ${err}`);
      });
      console.log('');
    }

    if (result.warnings.length > 0) {
      console.log(`${colors.yellow}Warnings:${colors.reset}`);
      result.warnings.forEach((warn, i) => {
        console.log(`  ${i + 1}. ${warn}`);
      });
      console.log('');
    }

    info('Fix the errors above before running tests');
    console.log('');
    process.exit(1);
  }

  if (result.warnings.length > 0) {
    console.log(`${colors.yellow}${result.warnings.length} warning(s) - tests may still work${colors.reset}`);
    console.log('');
  }
}

// Run validator
main().catch(err => {
  console.error('Validation script error:', err);
  process.exit(1);
});
