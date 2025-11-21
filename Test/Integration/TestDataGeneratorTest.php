<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Integration;

use Magendoo\AbandonedCart\Test\Setup\TestDataGenerator;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Newsletter\Model\ResourceModel\Subscriber\Collection as SubscriberCollection;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Integration test for TestDataGenerator
 *
 * Tests the creation of test data for abandoned cart testing
 */
class TestDataGeneratorTest extends TestCase
{
    private TestDataGenerator $testDataGenerator;
    private CartRepositoryInterface $cartRepository;
    private CustomerRepositoryInterface $customerRepository;
    private ProductRepositoryInterface $productRepository;
    private SearchCriteriaBuilder $searchCriteriaBuilder;
    private SubscriberCollection $subscriberCollection;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();

        $this->testDataGenerator = $objectManager->get(TestDataGenerator::class);
        $this->cartRepository = $objectManager->get(CartRepositoryInterface::class);
        $this->customerRepository = $objectManager->get(CustomerRepositoryInterface::class);
        $this->productRepository = $objectManager->get(ProductRepositoryInterface::class);
        $this->searchCriteriaBuilder = $objectManager->get(SearchCriteriaBuilder::class);
        $this->subscriberCollection = $objectManager->create(SubscriberCollection::class);
    }

    /**
     * @inheritdoc
     */
    protected function tearDown(): void
    {
        // Clean up test data after each test
        try {
            $this->testDataGenerator->cleanTestData();
        } catch (\Exception $e) {
            // Ignore cleanup errors
        }
    }

    /**
     * Test creating a simple test product
     *
     * @return void
     */
    public function testCreateTestProduct(): void
    {
        $sku = $this->testDataGenerator->generateTestSku();
        $name = 'Test Product for Abandoned Cart';
        $price = 29.99;

        $product = $this->testDataGenerator->createTestProduct($sku, $name, $price);

        $this->assertNotNull($product->getId());
        $this->assertEquals($sku, $product->getSku());
        $this->assertEquals($name, $product->getName());
        $this->assertEquals($price, $product->getPrice());
    }

    /**
     * Test creating multiple products
     *
     * @return void
     */
    public function testCreateMultipleProducts(): void
    {
        $products = [];
        for ($i = 0; $i < 3; $i++) {
            $products[] = $this->testDataGenerator->createTestProduct(
                $this->testDataGenerator->generateTestSku(),
                "Test Product {$i}",
                19.99 + $i
            );
        }

        $this->assertCount(3, $products);
        foreach ($products as $product) {
            $this->assertNotNull($product->getId());
        }
    }

    /**
     * Test creating a test customer
     *
     * @return void
     */
    public function testCreateTestCustomer(): void
    {
        $email = $this->testDataGenerator->generateTestEmail('john.doe');

        $customer = $this->testDataGenerator->createTestCustomer($email, false);

        $this->assertNotNull($customer->getId());
        $this->assertEquals($email, $customer->getEmail());
        $this->assertNotEmpty($customer->getFirstname());
        $this->assertNotEmpty($customer->getLastname());
    }

    /**
     * Test creating a customer with newsletter subscription
     *
     * @return void
     */
    public function testCreateTestCustomerWithNewsletter(): void
    {
        $email = $this->testDataGenerator->generateTestEmail('jane.smith');

        $customer = $this->testDataGenerator->createTestCustomer($email, true);

        $this->assertNotNull($customer->getId());
        $this->assertEquals($email, $customer->getEmail());

        // Verify newsletter subscription
        $this->subscriberCollection->addFieldToFilter('subscriber_email', $email);
        $this->assertGreaterThan(0, $this->subscriberCollection->getSize());
    }

    /**
     * Test creating a guest cart
     *
     * @return void
     */
    public function testCreateGuestCart(): void
    {
        // Create test product
        $product = $this->testDataGenerator->createTestProduct(
            $this->testDataGenerator->generateTestSku(),
            'Test Product',
            49.99
        );

        $email = $this->testDataGenerator->generateTestEmail('guest');
        $daysOld = 2;

        $cart = $this->testDataGenerator->createGuestCart(
            $email,
            [$product->getSku()],
            $daysOld
        );

        $this->assertNotNull($cart->getId());
        $this->assertEquals($email, $cart->getCustomerEmail());
        $this->assertTrue((bool) $cart->getCustomerIsGuest());
        $this->assertTrue((bool) $cart->getIsActive());
        $this->assertGreaterThan(0, $cart->getItemsCount());

        // Verify timestamp
        $createdAt = new \DateTime($cart->getCreatedAt());
        $now = new \DateTime();
        $diff = $now->diff($createdAt);
        $this->assertGreaterThanOrEqual($daysOld - 1, $diff->days);
        $this->assertLessThanOrEqual($daysOld + 1, $diff->days);
    }

    /**
     * Test creating a customer cart
     *
     * @return void
     */
    public function testCreateCustomerCart(): void
    {
        // Create customer
        $customer = $this->testDataGenerator->createTestCustomer(
            $this->testDataGenerator->generateTestEmail('customer'),
            false
        );

        // Create product
        $product = $this->testDataGenerator->createTestProduct(
            $this->testDataGenerator->generateTestSku(),
            'Test Product',
            39.99
        );

        $daysOld = 3;

        $cart = $this->testDataGenerator->createCustomerCart(
            (int) $customer->getId(),
            [$product->getSku()],
            $daysOld
        );

        $this->assertNotNull($cart->getId());
        $this->assertEquals($customer->getId(), $cart->getCustomerId());
        $this->assertEquals($customer->getEmail(), $cart->getCustomerEmail());
        $this->assertFalse((bool) $cart->getCustomerIsGuest());
        $this->assertTrue((bool) $cart->getIsActive());
        $this->assertGreaterThan(0, $cart->getItemsCount());
    }

    /**
     * Test creating cart with multiple products
     *
     * @return void
     */
    public function testCreateCartWithMultipleProducts(): void
    {
        // Create multiple products
        $productSkus = [];
        for ($i = 0; $i < 3; $i++) {
            $product = $this->testDataGenerator->createTestProduct(
                $this->testDataGenerator->generateTestSku(),
                "Product {$i}",
                20.00 + ($i * 10)
            );
            $productSkus[] = $product->getSku();
        }

        $email = $this->testDataGenerator->generateTestEmail('multiproduct');

        $cart = $this->testDataGenerator->createGuestCart(
            $email,
            $productSkus,
            2
        );

        $this->assertEquals(3, $cart->getItemsCount());
        $this->assertGreaterThan(0, $cart->getGrandTotal());
    }

    /**
     * Test setting quote age
     *
     * @return void
     */
    public function testSetQuoteAge(): void
    {
        // Create cart
        $product = $this->testDataGenerator->createTestProduct(
            $this->testDataGenerator->generateTestSku(),
            'Test Product',
            29.99
        );

        $cart = $this->testDataGenerator->createGuestCart(
            $this->testDataGenerator->generateTestEmail('agetest'),
            [$product->getSku()],
            1
        );

        $originalCreatedAt = $cart->getCreatedAt();

        // Change age to 5 days
        $newDaysOld = 5;
        $this->testDataGenerator->setQuoteAge((int) $cart->getId(), $newDaysOld);

        // Reload cart
        $updatedCart = $this->cartRepository->get((int) $cart->getId());

        $this->assertNotEquals($originalCreatedAt, $updatedCart->getCreatedAt());

        $createdAt = new \DateTime($updatedCart->getCreatedAt());
        $now = new \DateTime();
        $diff = $now->diff($createdAt);
        $this->assertGreaterThanOrEqual($newDaysOld - 1, $diff->days);
        $this->assertLessThanOrEqual($newDaysOld + 1, $diff->days);
    }

    /**
     * Test cleaning test data
     *
     * @return void
     */
    public function testCleanTestData(): void
    {
        // Create test data
        $customer = $this->testDataGenerator->createTestCustomer(
            $this->testDataGenerator->generateTestEmail('cleanup'),
            true
        );

        $product = $this->testDataGenerator->createTestProduct(
            $this->testDataGenerator->generateTestSku(),
            'Cleanup Test',
            19.99
        );

        $cart = $this->testDataGenerator->createCustomerCart(
            (int) $customer->getId(),
            [$product->getSku()],
            2
        );

        // Verify data exists
        $this->assertNotNull($cart->getId());
        $this->assertNotNull($customer->getId());
        $this->assertNotNull($product->getId());

        // Clean data
        $stats = $this->testDataGenerator->cleanTestData();

        $this->assertGreaterThan(0, $stats['quotes']);
        $this->assertGreaterThan(0, $stats['customers']);
        $this->assertGreaterThan(0, $stats['products']);

        // Verify data is removed
        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter('customer_email', '%@abandonedcart.test', 'like')
            ->create();

        $searchResults = $this->cartRepository->getList($searchCriteria);
        $this->assertEquals(0, $searchResults->getTotalCount());
    }

    /**
     * Test generating unique test emails
     *
     * @return void
     */
    public function testGenerateUniqueEmails(): void
    {
        $email1 = $this->testDataGenerator->generateTestEmail('test');
        $email2 = $this->testDataGenerator->generateTestEmail('test');

        $this->assertNotEquals($email1, $email2);
        $this->assertStringContainsString('@abandonedcart.test', $email1);
        $this->assertStringContainsString('@abandonedcart.test', $email2);
    }

    /**
     * Test generating unique SKUs
     *
     * @return void
     */
    public function testGenerateUniqueSkus(): void
    {
        $sku1 = $this->testDataGenerator->generateTestSku();
        $sku2 = $this->testDataGenerator->generateTestSku();

        $this->assertNotEquals($sku1, $sku2);
        $this->assertStringContainsString('TEST-ABANDONED-', $sku1);
        $this->assertStringContainsString('TEST-ABANDONED-', $sku2);
    }

    /**
     * Test complete abandoned cart scenario
     *
     * @return void
     */
    public function testCompleteAbandonedCartScenario(): void
    {
        // Create products
        $products = [];
        for ($i = 0; $i < 5; $i++) {
            $products[] = $this->testDataGenerator->createTestProduct(
                $this->testDataGenerator->generateTestSku(),
                "Product {$i}",
                25.00 + ($i * 5)
            );
        }

        // Create guest carts
        $guestCarts = [];
        for ($i = 0; $i < 3; $i++) {
            $guestCarts[] = $this->testDataGenerator->createGuestCart(
                $this->testDataGenerator->generateTestEmail("guest{$i}"),
                [
                    $products[array_rand($products)]->getSku(),
                    $products[array_rand($products)]->getSku()
                ],
                2 + $i
            );
        }

        // Create customer carts
        $customerCarts = [];
        for ($i = 0; $i < 2; $i++) {
            $customer = $this->testDataGenerator->createTestCustomer(
                $this->testDataGenerator->generateTestEmail("customer{$i}"),
                $i === 0 // First customer subscribed to newsletter
            );

            $customerCarts[] = $this->testDataGenerator->createCustomerCart(
                (int) $customer->getId(),
                [
                    $products[array_rand($products)]->getSku(),
                    $products[array_rand($products)]->getSku()
                ],
                3
            );
        }

        // Verify all carts were created
        $this->assertCount(3, $guestCarts);
        $this->assertCount(2, $customerCarts);

        foreach ($guestCarts as $cart) {
            $this->assertTrue((bool) $cart->getIsActive());
            $this->assertGreaterThan(0, $cart->getItemsCount());
        }

        foreach ($customerCarts as $cart) {
            $this->assertTrue((bool) $cart->getIsActive());
            $this->assertGreaterThan(0, $cart->getItemsCount());
        }

        // Clean up
        $stats = $this->testDataGenerator->cleanTestData();
        $this->assertGreaterThanOrEqual(5, $stats['quotes']); // 3 guest + 2 customer
        $this->assertGreaterThanOrEqual(2, $stats['customers']);
        $this->assertGreaterThanOrEqual(5, $stats['products']);
    }
}
