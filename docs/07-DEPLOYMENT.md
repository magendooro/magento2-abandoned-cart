# Deployment Guide

## Installation

### Composer Installation

#### 1. Add Module to Composer

```bash
# Option A: Install from private repository
composer require vendor/module-abandoned-cart:^1.0

# Option B: Install from local path (development)
composer config repositories.abandoned-cart path /path/to/module
composer require vendor/module-abandoned-cart:@dev
```

#### 2. Enable Module

```bash
# Enable the module
bin/magento module:enable Vendor_AbandonedCart

# Verify module is enabled
bin/magento module:status Vendor_AbandonedCart
```

#### 3. Run Setup

```bash
# Run setup upgrade (creates database indexes)
bin/magento setup:upgrade

# Compile DI (production only)
bin/magento setup:di:compile

# Deploy static content (production only)
bin/magento setup:static-content:deploy -f

# Clear cache
bin/magento cache:flush
```

---

## Configuration

### Initial Configuration Steps

1. **Navigate to Admin Panel**
   - Stores → Configuration → Sales → Abandoned Cart

2. **Configure API Settings**
   - Enable API: Yes
   - Default Page Size: 50
   - Maximum Page Size: 500

3. **Configure Abandonment Criteria**
   - Abandonment Threshold: 1 day
   - Include Guest Carts: No (recommended for GDPR)
   - Minimum Cart Value: 0

4. **Configure Performance**
   - Enable Response Caching: Yes
   - Cache Lifetime: 3600 seconds (1 hour)

5. **Configure Privacy**
   - Respect Newsletter Opt-Out: Yes
   - Include Personal Information: Yes

6. **Save Configuration**
   ```bash
   # Clear config cache
   bin/magento cache:clean config
   ```

---

## API Access Setup

### Create Integration (Recommended)

1. **Navigate to Admin Panel**
   - System → Integrations → Add New Integration

2. **Integration Settings**
   - Name: "Abandoned Cart API"
   - Email: your-email@example.com
   - Callback URL: (leave empty for non-OAuth)
   - Identity Link URL: (leave empty)

3. **API Permissions**
   - Resource Access: Custom
   - Select: `Vendor_AbandonedCart::view`
   - Select: `Vendor_AbandonedCart::metadata`

4. **Activate Integration**
   - Click "Activate"
   - Copy Access Token
   - Store securely (appears only once)

### Test API Access

```bash
# Test with curl
curl -X GET \
  "https://your-magento-site.com/rest/V1/abandoned-carts?searchCriteria[pageSize]=10&searchCriteria[currentPage]=1" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -H "Content-Type: application/json"
```

Expected Response:
```json
{
  "items": [...],
  "search_criteria": {...},
  "total_count": 123
}
```

---

## Database Optimization

### Verify Indexes

```sql
-- Check if indexes were created
SHOW INDEXES FROM quote WHERE Key_name LIKE '%ABANDONED%';

-- Expected output:
-- QUOTE_ABANDONED_CART_FILTER (is_active, items_count, customer_id, created_at, store_id)
-- QUOTE_ABANDONED_CART_CUSTOMER_EMAIL (customer_email, is_active)
```

### Optimize Quote Table (Large Databases)

```sql
-- For large quote tables (>1M rows), optimize before creating indexes
OPTIMIZE TABLE quote;

-- Monitor index usage
SELECT
    INDEX_NAME,
    SEQ_IN_INDEX,
    COLUMN_NAME,
    CARDINALITY
FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = 'magento_db'
  AND TABLE_NAME = 'quote'
  AND INDEX_NAME LIKE '%ABANDONED%';
```

---

## Cron Configuration

### Cache Warming Cron (Optional)

Add to `etc/crontab.xml`:

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:module:Magento_Cron:etc/crontab.xsd">
    <group id="default">
        <job name="vendor_abandoned_cart_warm_cache" instance="Vendor\AbandonedCart\Cron\WarmCache" method="execute">
            <schedule>0 * * * *</schedule><!-- Every hour -->
        </job>
        <job name="vendor_abandoned_cart_clean_old_metadata" instance="Vendor\AbandonedCart\Cron\CleanMetadata" method="execute">
            <schedule>0 0 * * *</schedule><!-- Daily at midnight -->
        </job>
    </group>
</config>
```

---

## Production Deployment Checklist

### Pre-Deployment

- [ ] Run all tests (unit, integration, API)
- [ ] Review configuration values for production
- [ ] Backup database
- [ ] Test on staging environment
- [ ] Review ACL permissions
- [ ] Document API token distribution process

### Deployment Steps

```bash
# 1. Enable maintenance mode
bin/magento maintenance:enable

# 2. Pull latest code
git pull origin main

# 3. Update dependencies
composer install --no-dev --optimize-autoloader

# 4. Run database upgrades
bin/magento setup:upgrade

# 5. Compile DI
bin/magento setup:di:compile

# 6. Deploy static content
bin/magento setup:static-content:deploy -f \
  --area adminhtml \
  --area frontend

# 7. Clear all caches
bin/magento cache:flush

# 8. Reindex (if needed)
bin/magento indexer:reindex

# 9. Disable maintenance mode
bin/magento maintenance:disable
```

### Post-Deployment

- [ ] Verify module is enabled: `bin/magento module:status`
- [ ] Test API endpoint with curl
- [ ] Monitor logs: `tail -f var/log/abandoned_cart.log`
- [ ] Check error log: `tail -f var/log/system.log`
- [ ] Verify cache is working (check cache hits in headers)
- [ ] Run performance test with small load
- [ ] Notify API consumers of availability

---

## Multi-Store Deployment

### Store-Specific Configuration

```bash
# Configure for specific store view
bin/magento config:set \
  --scope=stores \
  --scope-code=us_store \
  abandoned_cart/api/enabled 1

bin/magento config:set \
  --scope=stores \
  --scope-code=us_store \
  abandoned_cart/criteria/threshold_days 1

bin/magento config:set \
  --scope=stores \
  --scope-code=eu_store \
  abandoned_cart/criteria/threshold_days 2

# Clear config cache
bin/magento cache:clean config
```

### Test Multi-Store

```bash
# US Store
curl -X GET \
  "https://us.example.com/rest/us/V1/abandoned-carts?searchCriteria[pageSize]=10" \
  -H "Authorization: Bearer TOKEN"

# EU Store
curl -X GET \
  "https://eu.example.com/rest/eu/V1/abandoned-carts?searchCriteria[pageSize]=10" \
  -H "Authorization: Bearer TOKEN"
```

---

## Performance Tuning

### PHP Configuration

**php.ini Recommendations:**

```ini
memory_limit = 2G
max_execution_time = 300
opcache.enable = 1
opcache.memory_consumption = 256
opcache.max_accelerated_files = 20000
```

### MySQL Configuration

**my.cnf Recommendations:**

```ini
[mysqld]
innodb_buffer_pool_size = 4G
innodb_log_file_size = 512M
query_cache_type = 1
query_cache_size = 256M
tmp_table_size = 256M
max_heap_table_size = 256M
```

### Redis Configuration (Recommended)

```bash
# Configure Redis for cache
bin/magento setup:config:set \
  --cache-backend=redis \
  --cache-backend-redis-server=127.0.0.1 \
  --cache-backend-redis-port=6379 \
  --cache-backend-redis-db=0

# Configure Redis for session
bin/magento setup:config:set \
  --session-save=redis \
  --session-save-redis-host=127.0.0.1 \
  --session-save-redis-port=6379 \
  --session-save-redis-db=1
```

### Varnish Configuration (Optional)

Add to VCL:

```vcl
# In sub vcl_recv
if (req.url ~ "^/rest/.*/V1/abandoned-carts") {
    # Don't cache authenticated API requests
    return (pass);
}
```

---

## Monitoring & Logging

### Enable Module Logging

```bash
# Via CLI
bin/magento config:set abandoned_cart/logging/enable_logging 1
bin/magento config:set abandoned_cart/logging/log_level INFO

# Verify log file
tail -f var/log/abandoned_cart.log
```

### Log Rotation

```bash
# Add to logrotate.d
sudo nano /etc/logrotate.d/magento-abandoned-cart

# Content:
/var/www/html/var/log/abandoned_cart.log {
    daily
    rotate 7
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
    sharedscripts
    postrotate
        /usr/sbin/service php8.2-fpm reload > /dev/null
    endscript
}
```

### Application Monitoring

**New Relic Integration:**

```php
// In Service class
if (extension_loaded('newrelic')) {
    newrelic_add_custom_parameter('abandoned_cart_count', $totalCount);
    newrelic_add_custom_parameter('page_size', $pageSize);
    newrelic_add_custom_parameter('store_id', $storeId);
}
```

---

## Troubleshooting

### Common Issues

#### Issue: "Module is not enabled"

**Solution:**
```bash
bin/magento module:enable Vendor_AbandonedCart
bin/magento setup:upgrade
bin/magento cache:flush
```

#### Issue: "API returns 401 Unauthorized"

**Solutions:**
1. Verify token is valid
2. Check token hasn't expired
3. Verify integration is activated
4. Test token with simple API:
   ```bash
   curl -X GET \
     "https://your-site.com/rest/V1/store/storeConfigs" \
     -H "Authorization: Bearer TOKEN"
   ```

#### Issue: "API returns 403 Forbidden"

**Solution:**
1. Check ACL permissions for integration user
2. Verify role has `Vendor_AbandonedCart::view` permission
3. Clear ACL cache: `bin/magento cache:clean config`

#### Issue: "API returns empty results"

**Checklist:**
1. Verify API is enabled in config
2. Check abandoned carts exist: `SELECT COUNT(*) FROM quote WHERE is_active=1`
3. Verify threshold_days configuration
4. Check filters aren't excluding all carts
5. Test without filters: `searchCriteria[pageSize]=10&searchCriteria[currentPage]=1`

#### Issue: "Slow API response"

**Solutions:**
1. Verify indexes exist: `SHOW INDEXES FROM quote`
2. Enable caching in config
3. Check cache is working: Look for `X-Magento-Cache-Debug: HIT` in response headers
4. Reduce page size
5. Optimize database: `OPTIMIZE TABLE quote`
6. Check slow query log

#### Issue: "Database indexes not created"

**Solution:**
```bash
# Manually run declarative schema
bin/magento setup:db-declaration:generate-whitelist --module-name=Vendor_AbandonedCart
bin/magento setup:upgrade

# Verify
bin/magento setup:db:status
```

---

## Rollback Procedure

### Emergency Rollback

```bash
# 1. Enable maintenance mode
bin/magento maintenance:enable

# 2. Disable module
bin/magento module:disable Vendor_AbandonedCart

# 3. Clear caches
bin/magento cache:flush

# 4. Disable maintenance mode
bin/magento maintenance:disable
```

### Full Rollback with Database

```bash
# 1. Restore database backup
mysql -u root -p magento_db < backup_before_module.sql

# 2. Remove module
composer remove vendor/module-abandoned-cart

# 3. Clear generated files
rm -rf generated/code/Vendor/AbandonedCart
rm -rf var/cache/*
rm -rf var/page_cache/*

# 4. Run setup
bin/magento setup:upgrade
bin/magento cache:flush
```

---

## Upgrade Procedure

### Upgrading to New Version

```bash
# 1. Backup database
bin/magento maintenance:enable
mysqldump -u root -p magento_db > backup_before_upgrade.sql

# 2. Update composer
composer require vendor/module-abandoned-cart:^2.0

# 3. Run upgrade
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f

# 4. Clear caches
bin/magento cache:flush

# 5. Test API
# ... run API tests ...

# 6. Disable maintenance
bin/magento maintenance:disable
```

---

## Security Hardening

### API Security Checklist

- [ ] Use HTTPS only (enforce in web server config)
- [ ] Implement rate limiting (infrastructure level)
- [ ] Rotate API tokens regularly (90 days recommended)
- [ ] Use IP whitelisting for integrations
- [ ] Monitor for unusual API usage patterns
- [ ] Disable API when not in use
- [ ] Use separate integration tokens per external system
- [ ] Audit API access logs monthly

### Web Server Configuration

**Nginx Example:**

```nginx
# Rate limiting
limit_req_zone $binary_remote_addr zone=api:10m rate=60r/m;

location ~ ^/rest/.*/V1/abandoned-carts {
    limit_req zone=api burst=10 nodelay;

    # Force HTTPS
    if ($scheme != "https") {
        return 301 https://$server_name$request_uri;
    }

    # Optional: IP whitelist
    allow 10.0.0.0/8;
    deny all;
}
```

---

## Cloud Deployment (Adobe Commerce Cloud)

### Configuration Management

```bash
# Dump configuration
bin/magento app:config:dump

# Commit to repository
git add app/etc/config.php
git commit -m "Add Abandoned Cart module configuration"
git push origin master
```

### Environment-Specific Configuration

**.magento.env.yaml:**

```yaml
stage:
  global:
    ABANDONED_CART_API_ENABLED: true
    ABANDONED_CART_CACHE_ENABLED: true

  deploy:
    CACHE_CONFIGURATION:
      frontend:
        abandoned_cart:
          backend: redis
          backend_options:
            server: redis.internal
            port: 6379
            database: 5
```

---

## Health Checks

### API Health Endpoint

```bash
# Check if API is responding
curl -I "https://your-site.com/rest/V1/abandoned-carts" \
  -H "Authorization: Bearer TOKEN"

# Expected: HTTP/2 200 or HTTP/2 401 (means API is up)
```

### Automated Health Monitoring

```bash
#!/bin/bash
# health_check.sh

ENDPOINT="https://your-site.com/rest/V1/abandoned-carts?searchCriteria[pageSize]=1"
TOKEN="your-api-token"

response=$(curl -s -o /dev/null -w "%{http_code}" \
  -H "Authorization: Bearer $TOKEN" \
  "$ENDPOINT")

if [ $response -eq 200 ]; then
    echo "API is healthy"
    exit 0
else
    echo "API is unhealthy: HTTP $response"
    exit 1
fi
```

Add to monitoring (e.g., Nagios, Zabbix, New Relic Synthetics).
