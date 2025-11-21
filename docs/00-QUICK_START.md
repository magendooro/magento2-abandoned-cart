# Quick Start Guide

## For Developers: Implementing from Scratch

This guide provides step-by-step instructions for implementing the Abandoned Cart module using the specifications in this documentation.

---

## Prerequisites

- Magento 2.4.x installed
- PHP 8.1+ configured
- Composer available
- Database access
- Understanding of Magento 2 service contracts

---

## Implementation Checklist

### Phase 1: Foundation (Week 1)

#### Day 1-2: Module Setup

- [ ] Create module directory structure
- [ ] Create `registration.php`
- [ ] Create `etc/module.xml`
- [ ] Create `composer.json`
- [ ] Enable module and verify: `bin/magento module:status`

**Reference**: See directory structure in [02-ARCHITECTURE.md](./02-ARCHITECTURE.md)

#### Day 3: Database Schema

- [ ] Create `etc/db_schema.xml`
- [ ] Add composite indexes for quote table
- [ ] Optional: Create metadata cache table
- [ ] Run `setup:upgrade` and verify indexes

**Reference**: [04-DATA_MODEL.md](./04-DATA_MODEL.md#database-schema)

#### Day 4-5: Configuration

- [ ] Create `etc/config.xml` with default values
- [ ] Create `etc/adminhtml/system.xml`
- [ ] Create `etc/acl.xml` for permissions
- [ ] Implement `Api/ConfigInterface.php`
- [ ] Implement `Model/Config.php`
- [ ] Create source models (LogLevel, etc.)

**Reference**: [05-CONFIGURATION.md](./05-CONFIGURATION.md)

---

### Phase 2: Data Layer (Week 2)

#### Day 1-2: Data Transfer Objects

- [ ] Create `Api/Data/AbandonedCartInterface.php`
- [ ] Create `Api/Data/CartItemInterface.php`
- [ ] Create `Api/Data/ProductOptionInterface.php`
- [ ] Create `Api/Data/CustomerActivityInterface.php`
- [ ] Create `Api/Data/OptInStatusInterface.php`
- [ ] Create `Api/Data/AbandonedCartSearchResultsInterface.php`

**Reference**: [04-DATA_MODEL.md](./04-DATA_MODEL.md#core-interfaces)

#### Day 3-4: DTO Implementations

- [ ] Implement `Model/Data/AbandonedCart.php`
- [ ] Implement `Model/Data/CartItem.php`
- [ ] Implement `Model/Data/ProductOption.php`
- [ ] Implement `Model/Data/CustomerActivity.php`
- [ ] Implement `Model/Data/OptInStatus.php`
- [ ] Create `etc/extension_attributes.xml`
- [ ] Configure in `etc/di.xml`

**Reference**: [04-DATA_MODEL.md](./04-DATA_MODEL.md#model-implementations)

#### Day 5: Data Converters

- [ ] Create `Model/Converter/QuoteToAbandonedCart.php`
- [ ] Create `Model/Converter/QuoteItemConverter.php`
- [ ] Write unit tests for converters

**Reference**: [04-DATA_MODEL.md](./04-DATA_MODEL.md#data-mapping-strategy)

---

### Phase 3: Service Layer (Week 3)

#### Day 1-2: Service Providers

- [ ] Create `Service/CustomerActivityProvider.php`
  - Implement batch loading
  - Prevent N+1 queries
  - Add caching
- [ ] Create `Service/OptInStatusProvider.php`
  - Batch load newsletter subscriptions
  - Add caching

**Reference**: [02-ARCHITECTURE.md](./02-ARCHITECTURE.md#service-layer-service)

#### Day 3-4: Data Enrichment

- [ ] Create `Service/CartDataEnricher.php`
  - Orchestrate enrichment
  - Support plugin system
- [ ] Create enricher interface
- [ ] Implement customer activity enrichment
- [ ] Implement opt-in status enrichment
- [ ] Add extension point for custom enrichers

**Reference**: [08-EXTENSION_POINTS.md](./08-EXTENSION_POINTS.md#custom-data-enrichers)

#### Day 5: Core Service

- [ ] Create `Service/AbandonedCartService.php`
  - Coordinate data retrieval
  - Apply business rules
  - Manage caching
  - Dispatch events

**Reference**: [02-ARCHITECTURE.md](./02-ARCHITECTURE.md#service-layer-service)

---

### Phase 4: Repository & API (Week 4)

#### Day 1-2: Repository Implementation

- [ ] Create `Api/AbandonedCartRepositoryInterface.php`
- [ ] Implement `Model/AbandonedCartRepository.php`
  - getList() method
  - getByQuoteId() method
  - Apply configuration filters
  - Handle errors gracefully
- [ ] Create `Model/SearchCriteria/AbandonedCartFilterBuilder.php`

**Reference**: [02-ARCHITECTURE.md](./02-ARCHITECTURE.md#model-layer-model)

#### Day 3: REST API Configuration

- [ ] Create `etc/webapi.xml`
  - GET /V1/abandoned-carts
  - GET /V1/abandoned-carts/:quoteId
  - GET /V1/abandoned-carts/metadata
- [ ] Configure ACL resources
- [ ] Map to repository methods

**Reference**: [03-API_SPECIFICATION.md](./03-API_SPECIFICATION.md#rest-api)

#### Day 4-5: GraphQL API

- [ ] Create `etc/graphql/schema.graphqls`
- [ ] Implement GraphQL resolvers
  - AbandonedCartsResolver
  - AbandonedCartResolver
  - MetadataResolver
- [ ] Configure in `etc/graphql/di.xml`

**Reference**: [03-API_SPECIFICATION.md](./03-API_SPECIFICATION.md#graphql-api)

---

### Phase 5: Caching & Performance (Week 5)

#### Day 1-2: Cache Implementation

- [ ] Create cache type configuration
- [ ] Implement cache key generation
- [ ] Add cache loading in service
- [ ] Add cache storage after queries
- [ ] Create cache invalidation observers
  - Quote save
  - Newsletter subscription change

**Reference**: [02-ARCHITECTURE.md](./02-ARCHITECTURE.md#caching-strategy)

#### Day 3: Performance Optimization

- [ ] Optimize batch loading queries
- [ ] Add query result caching
- [ ] Implement lazy loading where appropriate
- [ ] Add database query hints
- [ ] Profile and optimize slow queries

**Reference**: [02-ARCHITECTURE.md](./02-ARCHITECTURE.md#performance-optimization)

#### Day 4-5: Metadata Service

- [ ] Create `Service/MetadataService.php`
- [ ] Implement aggregate statistics
- [ ] Add metadata caching
- [ ] Create metadata cache table (optional)

---

### Phase 6: Events & Extensibility (Week 6)

#### Day 1-2: Event System

- [ ] Create `etc/events.xml`
- [ ] Dispatch events in service layer:
  - abandoned_cart_search_criteria_build_before
  - abandoned_cart_collection_load_after
  - abandoned_cart_data_enrichment_before
  - abandoned_cart_list_loaded

**Reference**: [08-EXTENSION_POINTS.md](./08-EXTENSION_POINTS.md#events)

#### Day 3: Plugin Points

- [ ] Identify plugin points
- [ ] Document plugin usage
- [ ] Create example plugins
- [ ] Test plugin execution order

**Reference**: [08-EXTENSION_POINTS.md](./08-EXTENSION_POINTS.md#plugins-interceptors)

#### Day 4-5: Extension Attributes

- [ ] Configure extension attributes
- [ ] Document custom extension attributes
- [ ] Create example enrichment plugin

**Reference**: [08-EXTENSION_POINTS.md](./08-EXTENSION_POINTS.md#extension-attributes)

---

### Phase 7: Testing (Week 7)

#### Day 1-2: Unit Tests

- [ ] Test Config model
- [ ] Test Repository
- [ ] Test Service classes
- [ ] Test Data converters
- [ ] Test DTOs
- [ ] Achieve 80%+ coverage

**Reference**: [06-TESTING_STRATEGY.md](./06-TESTING_STRATEGY.md#unit-testing)

#### Day 3: Integration Tests

- [ ] Test database queries
- [ ] Test full service flow
- [ ] Test configuration retrieval
- [ ] Test cache operations
- [ ] Create test fixtures

**Reference**: [06-TESTING_STRATEGY.md](./06-TESTING_STRATEGY.md#integration-testing)

#### Day 4-5: API Tests

- [ ] Test REST endpoints
- [ ] Test GraphQL queries
- [ ] Test authentication/authorization
- [ ] Test error responses
- [ ] Test pagination

**Reference**: [06-TESTING_STRATEGY.md](./06-TESTING_STRATEGY.md#api-testing)

---

### Phase 8: Documentation & Polish (Week 8)

#### Day 1-2: Code Quality

- [ ] Run PHPStan (level 8)
- [ ] Run PHP CodeSniffer (Magento2 standard)
- [ ] Run PHP Mess Detector
- [ ] Fix all issues
- [ ] Add PHPDoc blocks

**Reference**: [06-TESTING_STRATEGY.md](./06-TESTING_STRATEGY.md#static-analysis)

#### Day 3: Documentation

- [ ] Add README.md
- [ ] Document configuration options
- [ ] Create API usage examples
- [ ] Document extension points
- [ ] Add inline code comments

#### Day 4-5: Final Testing

- [ ] Manual testing checklist
- [ ] Performance testing
- [ ] Security review
- [ ] Multi-store testing
- [ ] Edge case testing

---

## Implementation by File

### Critical Path Files (Implement First)

1. **Module Registration**
   ```
   registration.php
   etc/module.xml
   composer.json
   ```

2. **Configuration**
   ```
   etc/config.xml
   etc/adminhtml/system.xml
   etc/acl.xml
   Api/ConfigInterface.php
   Model/Config.php
   ```

3. **Data Structures**
   ```
   Api/Data/AbandonedCartInterface.php
   Api/Data/CartItemInterface.php
   Model/Data/AbandonedCart.php
   Model/Data/CartItem.php
   ```

4. **Core Logic**
   ```
   Api/AbandonedCartRepositoryInterface.php
   Model/AbandonedCartRepository.php
   Service/AbandonedCartService.php
   Model/Converter/QuoteToAbandonedCart.php
   ```

5. **API Endpoints**
   ```
   etc/webapi.xml
   etc/graphql/schema.graphqls
   ```

---

## Code Templates

### registration.php

```php
<?php
\Magento\Framework\Component\ComponentRegistrar::register(
    \Magento\Framework\Component\ComponentRegistrar::MODULE,
    'Vendor_AbandonedCart',
    __DIR__
);
```

### etc/module.xml

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:Module/etc/module.xsd">
    <module name="Vendor_AbandonedCart">
        <sequence>
            <module name="Magento_Quote"/>
            <module name="Magento_Customer"/>
            <module name="Magento_Newsletter"/>
        </sequence>
    </module>
</config>
```

### composer.json

```json
{
  "name": "vendor/module-abandoned-cart",
  "description": "Abandoned Cart API for Magento 2",
  "type": "magento2-module",
  "version": "1.0.0",
  "license": "proprietary",
  "require": {
    "php": "~8.1.0|~8.2.0|~8.3.0",
    "magento/framework": "*",
    "magento/module-quote": "*",
    "magento/module-customer": "*",
    "magento/module-newsletter": "*"
  },
  "require-dev": {
    "phpunit/phpunit": "^9.5",
    "phpstan/phpstan": "^1.10",
    "squizlabs/php_codesniffer": "^3.7"
  },
  "autoload": {
    "files": ["registration.php"],
    "psr-4": {
      "Vendor\\AbandonedCart\\": ""
    }
  }
}
```

---

## Testing Your Implementation

### 1. Enable Module

```bash
bin/magento module:enable Vendor_AbandonedCart
bin/magento setup:upgrade
bin/magento cache:flush
```

### 2. Create Integration Token

Admin Panel → System → Integrations → Add New Integration

### 3. Test REST API

```bash
curl -X GET \
  "https://your-site.test/rest/default/V1/abandoned-carts?searchCriteria[pageSize]=10&searchCriteria[currentPage]=1" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### 4. Verify Response

Expected structure:
```json
{
  "items": [...],
  "search_criteria": {...},
  "total_count": 0
}
```

---

## Common Implementation Pitfalls

### ❌ Avoid

1. **Not using dependency injection** - Don't use ObjectManager
2. **Hardcoding values** - Use configuration
3. **Not implementing interfaces** - Always code to interfaces
4. **Skipping tests** - Tests catch bugs early
5. **Not using DTOs** - Don't return raw arrays
6. **N+1 queries** - Always batch load related data
7. **Missing cache invalidation** - Keep cache fresh
8. **Ignoring performance** - Profile queries early

### ✅ Best Practices

1. **Follow Magento coding standards**
2. **Use type declarations** (PHP 8.1+)
3. **Implement proper error handling**
4. **Add logging for debugging**
5. **Document public APIs with PHPDoc**
6. **Write tests alongside code**
7. **Use events for extensibility**
8. **Cache expensive operations**

---

## Getting Help

### Reference Documents

- [Module Overview](./01-MODULE_OVERVIEW.md) - Business requirements
- [Architecture](./02-ARCHITECTURE.md) - System design
- [API Specification](./03-API_SPECIFICATION.md) - API contracts
- [Data Model](./04-DATA_MODEL.md) - Data structures
- [Configuration](./05-CONFIGURATION.md) - Settings
- [Testing](./06-TESTING_STRATEGY.md) - Test strategy
- [Deployment](./07-DEPLOYMENT.md) - Installation guide
- [Extension Points](./08-EXTENSION_POINTS.md) - Customization

### Debugging Tips

```bash
# Check module status
bin/magento module:status Vendor_AbandonedCart

# View logs
tail -f var/log/system.log
tail -f var/log/exception.log
tail -f var/log/debug.log

# Clear caches
bin/magento cache:flush

# Recompile if DI errors
rm -rf generated/code/*
bin/magento setup:di:compile

# Check database
mysql -u root -p magento_db
> SHOW INDEXES FROM quote;
```

---

## Estimated Timeline

| Phase | Duration | Deliverable |
|-------|----------|-------------|
| Module Setup | 1 week | Working module skeleton |
| Data Layer | 1 week | All DTOs and interfaces |
| Service Layer | 1 week | Business logic implementation |
| API Layer | 1 week | REST and GraphQL endpoints |
| Performance | 1 week | Caching and optimization |
| Extensibility | 1 week | Events and plugins |
| Testing | 1 week | Comprehensive test suite |
| Polish | 1 week | Documentation and cleanup |
| **Total** | **8 weeks** | **Production-ready module** |

*Timeline assumes 1 full-time developer*

---

## Next Steps

After completing the implementation:

1. **Deploy to staging** - Follow [07-DEPLOYMENT.md](./07-DEPLOYMENT.md)
2. **Perform load testing** - See [06-TESTING_STRATEGY.md](./06-TESTING_STRATEGY.md#performance-testing)
3. **Security audit** - Review [07-DEPLOYMENT.md](./07-DEPLOYMENT.md#security-hardening)
4. **Create integration documentation** - For external consumers
5. **Set up monitoring** - Track API usage and performance
6. **Plan v2 features** - Based on initial feedback

Good luck with your implementation!
