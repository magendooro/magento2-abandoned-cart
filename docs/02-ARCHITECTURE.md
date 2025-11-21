# Architecture Specification

## Architectural Principles

### Design Patterns

#### 1. Service Contract Pattern
All business logic exposed through interfaces in `Api/` namespace:
- Clear contract definition
- Backward compatibility support
- Version management capability

#### 2. Repository Pattern
Data access abstraction:
- `AbandonedCartRepositoryInterface` for cart retrieval
- Use Magento's `SearchCriteriaInterface` for filtering
- Support for complex queries without SQL in business logic

#### 3. Data Transfer Objects (DTOs)
Type-safe data structures:
- `Api/Data/AbandonedCartInterface`
- `Api/Data/CartItemInterface`
- `Api/Data/CartMetadataInterface`
- Replace arrays with strongly-typed objects

#### 4. Dependency Injection
All dependencies injected via constructor:
- No use of ObjectManager
- No factories in constructors (use factory pattern when needed)
- Prefer composition over inheritance

#### 5. Plugin System
Extensibility without modification:
- Before/After/Around plugins for data enrichment
- Event dispatching for integration points

## Module Structure

```
Vendor/AbandonedCart/
├── Api/
│   ├── AbandonedCartRepositoryInterface.php
│   ├── Data/
│   │   ├── AbandonedCartInterface.php
│   │   ├── CartItemInterface.php
│   │   ├── CartMetadataInterface.php
│   │   └── SearchResultsInterface.php
│   └── ConfigInterface.php
├── Model/
│   ├── AbandonedCartRepository.php
│   ├── Config.php
│   ├── Data/
│   │   ├── AbandonedCart.php
│   │   ├── CartItem.php
│   │   └── CartMetadata.php
│   ├── SearchCriteria/
│   │   ├── AbandonedCartFilterBuilder.php
│   │   └── CollectionProcessor.php
│   └── ResourceModel/
│       └── AbandonedCart/
│           └── Collection.php
├── Service/
│   ├── AbandonedCartService.php
│   ├── CartDataEnricher.php
│   ├── CustomerActivityProvider.php
│   └── OptInStatusProvider.php
├── Observer/
│   └── InvalidateCacheObserver.php
├── Plugin/
│   └── (extensibility points)
├── Controller/
│   └── (no controllers - API only)
├── etc/
│   ├── module.xml
│   ├── di.xml
│   ├── webapi.xml
│   ├── acl.xml
│   ├── config.xml
│   ├── db_schema.xml
│   ├── events.xml
│   ├── adminhtml/
│   │   └── system.xml
│   └── graphql/
│       └── schema.graphqls
├── Test/
│   ├── Unit/
│   ├── Integration/
│   └── Api/
├── i18n/
│   └── en_US.csv
└── registration.php
```

## Component Responsibilities

### API Layer (`Api/`)

#### AbandonedCartRepositoryInterface
```php
interface AbandonedCartRepositoryInterface
{
    /**
     * Retrieve abandoned carts matching search criteria
     *
     * @param SearchCriteriaInterface $searchCriteria
     * @return AbandonedCartSearchResultsInterface
     * @throws LocalizedException
     */
    public function getList(SearchCriteriaInterface $searchCriteria): AbandonedCartSearchResultsInterface;

    /**
     * Get abandoned cart by quote ID
     *
     * @param int $quoteId
     * @return AbandonedCartInterface
     * @throws NoSuchEntityException
     */
    public function getByQuoteId(int $quoteId): AbandonedCartInterface;
}
```

#### ConfigInterface
```php
interface ConfigInterface
{
    public function isEnabled(int $storeId = null): bool;
    public function getAbandonmentThresholdDays(int $storeId = null): int;
    public function getDefaultPageSize(int $storeId = null): int;
    public function getMaxPageSize(int $storeId = null): int;
    public function includeGuestCarts(int $storeId = null): bool;
    public function getCacheLifetime(int $storeId = null): int;
}
```

### Service Layer (`Service/`)

#### AbandonedCartService
Core business logic orchestrator:
- Coordinates data retrieval
- Applies business rules
- Manages caching
- Dispatches events

```php
class AbandonedCartService
{
    public function __construct(
        private AbandonedCartRepositoryInterface $repository,
        private ConfigInterface $config,
        private CartDataEnricher $dataEnricher,
        private CacheInterface $cache,
        private EventManagerInterface $eventManager
    ) {}

    public function getAbandonedCarts(
        SearchCriteriaInterface $searchCriteria,
        int $storeId = null
    ): AbandonedCartSearchResultsInterface;
}
```

#### CartDataEnricher
Enriches cart data with additional information:
- Customer activity (last login)
- Newsletter opt-in status
- Custom product options
- Extension attributes

**Extensibility**: Plugins can add custom enrichment logic

#### CustomerActivityProvider
Retrieves customer engagement data:
- Last login timestamp
- Last order date
- Customer lifetime value (optional)

**Optimization**: Batch loading to prevent N+1 queries

#### OptInStatusProvider
Retrieves newsletter subscription status:
- Batch loads for all customers
- Caches results
- Handles multi-store scenarios

### Model Layer (`Model/`)

#### AbandonedCartRepository
Implements `AbandonedCartRepositoryInterface`:
- Builds quote queries using SearchCriteria
- Applies default filters (active, has items, etc.)
- Handles pagination
- Returns DTOs instead of raw data

#### SearchCriteria/AbandonedCartFilterBuilder
Helper for building common search criteria:
```php
class AbandonedCartFilterBuilder
{
    public function buildAbandonmentCriteria(
        int $thresholdDays,
        bool $includeGuests = false,
        ?int $storeId = null
    ): SearchCriteriaInterface;

    public function addDateRangeFilter(
        SearchCriteriaBuilderInterface $builder,
        string $from,
        string $to
    ): void;
}
```

#### Data Transfer Objects
All DTOs implement `ExtensibleDataInterface`:
- Support for extension attributes
- Serialization support
- Type safety
- IDE autocomplete

### Database Layer

#### Custom Collection (if needed)
```php
class Collection extends AbstractCollection
{
    // Optimized queries
    // Proper joins
    // Index hints
}
```

#### Indexing Strategy
```xml
<!-- etc/db_schema.xml -->
<index referenceId="ABANDONED_CART_FILTER_INDEX" indexType="btree">
    <column name="is_active"/>
    <column name="items_count"/>
    <column name="customer_id"/>
    <column name="created_at"/>
    <column name="store_id"/>
</index>
```

## Data Flow

### API Request Flow

```
1. REST/GraphQL Request
   ↓
2. WebAPI Framework (authentication/authorization)
   ↓
3. AbandonedCartRepositoryInterface::getList()
   ↓
4. AbandonedCartService::getAbandonedCarts()
   ↓
5. Check cache (cache key: criteria hash + store ID)
   ↓
6. If cache miss:
   a. Build quote search criteria
   b. Execute quote repository query
   c. Batch load customer activity
   d. Batch load opt-in status
   e. Enrich data (plugins executed here)
   f. Convert to DTOs
   g. Store in cache
   ↓
7. Dispatch event: abandoned_cart_list_loaded
   ↓
8. Return AbandonedCartSearchResultsInterface
   ↓
9. WebAPI serializes to JSON/XML
```

### Caching Strategy

#### Cache Keys
```
abandoned_cart_list_{store_id}_{criteria_hash}
abandoned_cart_metadata_{store_id}
customer_activity_batch_{customer_ids_hash}
opt_in_status_batch_{customer_ids_hash}
```

#### Cache Invalidation
- On quote save/update (observer)
- On newsletter subscription change (observer)
- On configuration change (automatic)
- Manual via cache:clean

#### Cache Lifetime
- Configurable per store
- Default: 3600 seconds (1 hour)
- Metadata: 86400 seconds (24 hours)

## Performance Optimization

### Database Optimizations

1. **Composite Indexes**: Cover all filter conditions
2. **Pagination**: Required, enforced at repository level
3. **Lazy Loading**: Don't load quote items until needed
4. **Query Hints**: Use index hints for complex queries
5. **Read Replicas**: Support for read-only database connections

### Batch Loading Pattern

```php
// Bad: N+1 queries
foreach ($quotes as $quote) {
    $lastLogin = $customerLogger->get($quote->getCustomerId());
}

// Good: Batch loading
$customerIds = array_map(fn($q) => $q->getCustomerId(), $quotes);
$lastLogins = $customerActivityProvider->getBatch($customerIds);
```

### Query Result Caching

```php
private function getCachedResult(SearchCriteriaInterface $criteria, int $storeId): ?array
{
    $cacheKey = $this->generateCacheKey($criteria, $storeId);
    return $this->cache->load($cacheKey);
}

private function generateCacheKey(SearchCriteriaInterface $criteria, int $storeId): string
{
    $criteriaData = [
        'filters' => $criteria->getFilterGroups(),
        'sort' => $criteria->getSortOrders(),
        'page' => $criteria->getCurrentPage(),
        'size' => $criteria->getPageSize(),
        'store' => $storeId
    ];
    return 'abandoned_cart_' . hash('sha256', serialize($criteriaData));
}
```

## Security Architecture

### Authentication
- OAuth 1.0a or 2.0 tokens
- Admin tokens for internal systems
- Integration tokens for third-party systems

### Authorization
- ACL resource: `Vendor_AbandonedCart::view`
- ACL resource: `Vendor_AbandonedCart::config`
- Role-based access control

### Input Validation
```php
class SearchCriteriaValidator
{
    public function validate(SearchCriteriaInterface $criteria): void
    {
        // Validate page size doesn't exceed maximum
        if ($criteria->getPageSize() > $this->config->getMaxPageSize()) {
            throw new InputException(__('Page size exceeds maximum allowed'));
        }

        // Validate page number is positive
        if ($criteria->getCurrentPage() < 1) {
            throw new InputException(__('Invalid page number'));
        }

        // Validate filter values
        foreach ($criteria->getFilterGroups() as $filterGroup) {
            $this->validateFilterGroup($filterGroup);
        }
    }
}
```

### Rate Limiting
Configuration support for rate limiting (implementation via infrastructure):
```xml
<config>
    <api>
        <rate_limit>
            <enabled>1</enabled>
            <requests_per_minute>60</requests_per_minute>
            <requests_per_hour>1000</requests_per_hour>
        </rate_limit>
    </api>
</config>
```

## Error Handling

### Exception Hierarchy
```
LocalizedException
├── NoSuchEntityException (404)
├── InputException (400)
├── AuthenticationException (401)
├── AuthorizationException (403)
└── StateException (409)
```

### Error Response Format
```json
{
    "message": "No abandoned carts found matching criteria",
    "errors": [
        {
            "code": "NO_RESULTS",
            "message": "The search criteria returned no results"
        }
    ],
    "trace": null
}
```

## Logging Strategy

```php
$this->logger->info('Abandoned cart API request', [
    'store_id' => $storeId,
    'page' => $searchCriteria->getCurrentPage(),
    'page_size' => $searchCriteria->getPageSize(),
    'execution_time' => $executionTime,
    'result_count' => $results->getTotalCount()
]);

$this->logger->error('Failed to retrieve abandoned carts', [
    'exception' => $e->getMessage(),
    'trace' => $e->getTraceAsString()
]);
```

## Scalability Considerations

1. **Horizontal Scaling**: Stateless design, no session dependencies
2. **Database Sharding**: Support for read replicas
3. **CDN Compatibility**: Cache headers for edge caching
4. **Queue Processing**: Support for async data export (optional)
5. **Microservices Ready**: Clean API boundaries
