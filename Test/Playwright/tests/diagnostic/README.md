# Diagnostic Tests

These tests help diagnose connectivity and configuration issues.

## Quick Start

```bash
# Run connectivity diagnostic
npm run test:connectivity

# Or run directly
npx playwright test tests/diagnostic/connectivity-check.spec.ts --reporter=list
```

## Available Tests

### 1. connectivity-check.spec.ts

**Purpose:** Comprehensive connectivity verification

**What it tests:**
- Environment configuration loading
- Basic HTTP connectivity to Magento
- REST API availability (no auth)
- Admin token generation
- Abandoned Carts API endpoint
- Request interception

**Run:**
```bash
npm run test:connectivity
```

**Expected output:**
```
================================================================
CONNECTIVITY DIAGNOSTIC TEST
================================================================

--- Step 1: Configuration Check ---
✓ Configuration loaded successfully

--- Step 2: Basic HTTP Connectivity ---
✓ Magento is accessible at http://localhost:8081

--- Step 3: REST API Availability (No Auth) ---
✓ REST API is accessible

--- Step 4: Admin Authentication ---
✓ Admin authentication successful

--- Step 5: Abandoned Carts API Endpoint ---
✓ Abandoned Carts API is accessible!

================================================================
CONNECTIVITY TEST RESULT
================================================================

✓ All connectivity checks PASSED!
```

---

### 2. real-api-call.spec.ts

**Purpose:** Compare curl with Playwright requests

**What it tests:**
- Curl vs Playwright comparison
- Store configs endpoint
- Admin token generation
- Complete authentication flow
- MagentoAPI class

**Run:**
```bash
npx playwright test tests/diagnostic/real-api-call.spec.ts --reporter=list
```

**Use when:**
- You suspect Playwright is behaving differently than curl
- You want to verify the MagentoAPI class works
- You need to see exactly what's being sent over the wire

---

## Troubleshooting

### If connectivity-check.spec.ts fails:

1. **Check configuration:**
   ```bash
   npm run validate:config
   ```

2. **Test with curl:**
   ```bash
   npm run check:connectivity
   ```

3. **Review logs:**
   The test outputs detailed information about each step that fails.

### Common failures:

**"MAGENTO_BASE_URL is not set"**
- Fix: Create/update .env file with correct URL

**"Cannot connect to Magento"**
- Fix: Ensure Magento is running: `curl http://localhost:8081/`

**"Admin authentication failed"**
- Fix: Verify credentials in .env file

**"Abandoned Carts API not found"**
- Fix: Enable module and run setup:upgrade

---

## Debug Mode

Run with DEBUG=true for verbose output:

```bash
DEBUG=true npx playwright test tests/diagnostic/connectivity-check.spec.ts --reporter=list
```

---

## Log Files

Diagnostic tests create logs in:
- `test-logs/http-requests.log` - HTTP request log
- `test-results/` - Playwright results
- `playwright-report/` - HTML report

---

## What to do when tests pass

If diagnostic tests pass but your actual tests fail:

1. The connectivity is working
2. The issue is in your test code
3. Compare your tests to the diagnostic tests
4. Check if you're using MagentoAPI class correctly
5. Enable request logging in your tests

---

## Further Help

See:
- `../../DIAGNOSTIC_TOOLS.md` - Complete diagnostic tools guide
- `../../CONNECTIVITY_TROUBLESHOOTING.md` - Troubleshooting guide
- `../../README.md` - Main test documentation
