<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Setup;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\Data\ProductInterfaceFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Newsletter\Model\SubscriberFactory;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Test data generator for abandoned cart testing
 *
 * Creates realistic test data including customers, products, and abandoned carts
 */
class TestDataGenerator
{
    private const TEST_EMAIL_DOMAIN = '@abandonedcart.test';
    private const TEST_CUSTOMER_PREFIX = 'test_customer_';
    private const TEST_PRODUCT_PREFIX = 'TEST-ABANDONED-';

    /**
     * @param CustomerInterfaceFactory $customerFactory
     * @param CustomerRepositoryInterface $customerRepository
     * @param ProductInterfaceFactory $productFactory
     * @param ProductRepositoryInterface $productRepository
     * @param CartManagementInterface $cartManagement
     * @param CartRepositoryInterface $cartRepository
     * @param SubscriberFactory $subscriberFactory
     * @param StoreManagerInterface $storeManager
     * @param ResourceConnection $resourceConnection
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CustomerInterfaceFactory $customerFactory,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly ProductInterfaceFactory $productFactory,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly CartManagementInterface $cartManagement,
        private readonly CartRepositoryInterface $cartRepository,
        private readonly SubscriberFactory $subscriberFactory,
        private readonly StoreManagerInterface $storeManager,
        private readonly ResourceConnection $resourceConnection,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Create a guest cart with products
     *
     * @param string $email Guest email
     * @param array $productSkus Product SKUs to add
     * @param int $daysOld How many days old the cart should be
     * @return CartInterface
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    public function createGuestCart(
        string $email,
        array $productSkus,
        int $daysOld = 2
    ): CartInterface {
        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();

        try {
            // Create empty guest cart
            $storeId = (int) $this->storeManager->getStore()->getId();
            $cartId = $this->cartManagement->createEmptyCart();
            $cart = $this->cartRepository->get($cartId);

            // Configure as guest cart
            $cart->setCustomerIsGuest(true);
            $cart->setCustomerEmail($email);
            $cart->setStoreId($storeId);
            $cart->setIsActive(true);

            // Add products
            foreach ($productSkus as $sku) {
                try {
                    $product = $this->productRepository->get($sku);
                    $cart->addProduct($product, 1);
                } catch (NoSuchEntityException $e) {
                    $this->logger->warning("Product not found: {$sku}");
                }
            }

            // Save cart
            $this->cartRepository->save($cart);

            // Update timestamps
            $this->setQuoteAge((int) $cart->getId(), $daysOld);

            // Reload to get updated timestamps
            $cart = $this->cartRepository->get($cartId);

            $connection->commit();

            $this->logger->info("Created guest cart", [
                'quote_id' => $cart->getId(),
                'email' => $email,
                'items' => count($productSkus),
                'days_old' => $daysOld
            ]);

            return $cart;
        } catch (\Exception $e) {
            $connection->rollBack();
            $this->logger->error("Failed to create guest cart", [
                'email' => $email,
                'error' => $e->getMessage()
            ]);
            throw new LocalizedException(__('Failed to create guest cart: %1', $e->getMessage()));
        }
    }

    /**
     * Create a customer cart with products
     *
     * @param int $customerId Customer ID
     * @param array $productSkus Product SKUs to add
     * @param int $daysOld How many days old
     * @return CartInterface
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    public function createCustomerCart(
        int $customerId,
        array $productSkus,
        int $daysOld = 2
    ): CartInterface {
        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();

        try {
            // Get customer
            $customer = $this->customerRepository->getById($customerId);
            $storeId = (int) $customer->getStoreId();

            // Create cart for customer
            $cartId = $this->cartManagement->createEmptyCartForCustomer($customerId);
            $cart = $this->cartRepository->get($cartId);

            // Configure cart
            $cart->setStoreId($storeId);
            $cart->setIsActive(true);

            // Add products
            foreach ($productSkus as $sku) {
                try {
                    $product = $this->productRepository->get($sku);
                    $cart->addProduct($product, 1);
                } catch (NoSuchEntityException $e) {
                    $this->logger->warning("Product not found: {$sku}");
                }
            }

            // Save cart
            $this->cartRepository->save($cart);

            // Update timestamps
            $this->setQuoteAge((int) $cart->getId(), $daysOld);

            // Reload to get updated timestamps
            $cart = $this->cartRepository->get($cartId);

            $connection->commit();

            $this->logger->info("Created customer cart", [
                'quote_id' => $cart->getId(),
                'customer_id' => $customerId,
                'email' => $customer->getEmail(),
                'items' => count($productSkus),
                'days_old' => $daysOld
            ]);

            return $cart;
        } catch (\Exception $e) {
            $connection->rollBack();
            $this->logger->error("Failed to create customer cart", [
                'customer_id' => $customerId,
                'error' => $e->getMessage()
            ]);
            throw new LocalizedException(__('Failed to create customer cart: %1', $e->getMessage()));
        }
    }

    /**
     * Create test customer
     *
     * @param string $email Email
     * @param bool $withNewsletter Subscribe to newsletter
     * @return CustomerInterface
     * @throws LocalizedException
     */
    public function createTestCustomer(
        string $email,
        bool $withNewsletter = false
    ): CustomerInterface {
        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();

        try {
            // Extract name from email
            $emailParts = explode('@', $email);
            $nameParts = explode('.', $emailParts[0]);
            $firstName = ucfirst($nameParts[0] ?? 'Test');
            $lastName = ucfirst($nameParts[1] ?? 'Customer');

            // Create customer
            $customer = $this->customerFactory->create();
            $customer->setEmail($email);
            $customer->setFirstname($firstName);
            $customer->setLastname($lastName);
            $customer->setStoreId((int) $this->storeManager->getStore()->getId());
            $customer->setWebsiteId((int) $this->storeManager->getWebsite()->getId());

            $savedCustomer = $this->customerRepository->save($customer, 'Test123!@#');

            // Subscribe to newsletter if requested
            if ($withNewsletter) {
                $subscriber = $this->subscriberFactory->create();
                $subscriber->subscribe($email);
            }

            $connection->commit();

            $this->logger->info("Created test customer", [
                'customer_id' => $savedCustomer->getId(),
                'email' => $email,
                'newsletter' => $withNewsletter
            ]);

            return $savedCustomer;
        } catch (\Exception $e) {
            $connection->rollBack();
            $this->logger->error("Failed to create test customer", [
                'email' => $email,
                'error' => $e->getMessage()
            ]);
            throw new LocalizedException(__('Failed to create test customer: %1', $e->getMessage()));
        }
    }

    /**
     * Create simple test product
     *
     * @param string $sku Product SKU
     * @param string $name Product name
     * @param float $price Price
     * @return ProductInterface
     * @throws CouldNotSaveException
     */
    public function createTestProduct(
        string $sku,
        string $name,
        float $price
    ): ProductInterface {
        try {
            // Check if product already exists
            return $this->productRepository->get($sku);
        } catch (NoSuchEntityException $e) {
            // Product doesn't exist, create it
        }

        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();

        try {
            $product = $this->productFactory->create();
            $product->setSku($sku);
            $product->setName($name);
            $product->setPrice($price);
            $product->setAttributeSetId(4); // Default attribute set
            $product->setStatus(Status::STATUS_ENABLED);
            $product->setVisibility(Visibility::VISIBILITY_BOTH);
            $product->setTypeId(Type::TYPE_SIMPLE);
            $product->setWeight(1);
            $product->setStockData([
                'use_config_manage_stock' => 1,
                'is_in_stock' => 1,
                'qty' => 1000
            ]);

            $savedProduct = $this->productRepository->save($product);

            $connection->commit();

            $this->logger->info("Created test product", [
                'sku' => $sku,
                'name' => $name,
                'price' => $price
            ]);

            return $savedProduct;
        } catch (\Exception $e) {
            $connection->rollBack();
            $this->logger->error("Failed to create test product", [
                'sku' => $sku,
                'error' => $e->getMessage()
            ]);
            throw new CouldNotSaveException(__('Failed to create test product: %1', $e->getMessage()));
        }
    }

    /**
     * Modify quote timestamps to simulate age
     *
     * @param int $quoteId Quote ID
     * @param int $daysOld Days to backdate
     * @return void
     */
    public function setQuoteAge(int $quoteId, int $daysOld): void
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $quoteTable = $connection->getTableName('quote');

            $createdAt = date('Y-m-d H:i:s', strtotime("-{$daysOld} days"));
            $updatedAt = date('Y-m-d H:i:s', strtotime("-{$daysOld} days +1 hour"));

            $connection->update(
                $quoteTable,
                [
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt
                ],
                ['entity_id = ?' => $quoteId]
            );

            $this->logger->info("Updated quote timestamps", [
                'quote_id' => $quoteId,
                'days_old' => $daysOld,
                'created_at' => $createdAt
            ]);
        } catch (\Exception $e) {
            $this->logger->error("Failed to update quote timestamps", [
                'quote_id' => $quoteId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Clean all test data created by this generator
     *
     * @return array Statistics about cleaned data
     */
    public function cleanTestData(): array
    {
        $stats = [
            'quotes' => 0,
            'customers' => 0,
            'products' => 0,
            'subscribers' => 0
        ];

        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();

        try {
            // Clean test quotes (by email pattern)
            $quoteTable = $connection->getTableName('quote');
            $stats['quotes'] = $connection->delete(
                $quoteTable,
                ["customer_email LIKE ?" => '%' . self::TEST_EMAIL_DOMAIN]
            );

            // Clean test customers
            $customerTable = $connection->getTableName('customer_entity');
            $stats['customers'] = $connection->delete(
                $customerTable,
                ["email LIKE ?" => '%' . self::TEST_EMAIL_DOMAIN]
            );

            // Clean test products
            $productTable = $connection->getTableName('catalog_product_entity');
            $stats['products'] = $connection->delete(
                $productTable,
                ["sku LIKE ?" => self::TEST_PRODUCT_PREFIX . '%']
            );

            // Clean newsletter subscribers
            $subscriberTable = $connection->getTableName('newsletter_subscriber');
            $stats['subscribers'] = $connection->delete(
                $subscriberTable,
                ["subscriber_email LIKE ?" => '%' . self::TEST_EMAIL_DOMAIN]
            );

            $connection->commit();

            $this->logger->info("Cleaned test data", $stats);

            return $stats;
        } catch (\Exception $e) {
            $connection->rollBack();
            $this->logger->error("Failed to clean test data", [
                'error' => $e->getMessage()
            ]);
            throw new LocalizedException(__('Failed to clean test data: %1', $e->getMessage()));
        }
    }

    /**
     * Generate realistic test email
     *
     * @param string $prefix Email prefix
     * @return string
     */
    public function generateTestEmail(string $prefix = 'test'): string
    {
        return $prefix . '_' . uniqid() . self::TEST_EMAIL_DOMAIN;
    }

    /**
     * Generate realistic test product SKU
     *
     * @return string
     */
    public function generateTestSku(): string
    {
        return self::TEST_PRODUCT_PREFIX . strtoupper(uniqid());
    }
}
