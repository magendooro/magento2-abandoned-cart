<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Console\Command;

use Magendoo\AbandonedCart\Test\Setup\TestDataGenerator;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Console\Cli;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * CLI command to setup abandoned cart test data
 */
class SetupTestDataCommand extends Command
{
    private const OPTION_GUEST_CARTS = 'guest-carts';
    private const OPTION_CUSTOMER_CARTS = 'customer-carts';
    private const OPTION_PRODUCTS_PER_CART = 'products-per-cart';
    private const OPTION_DAYS_OLD = 'days-old';
    private const OPTION_WITH_NEWSLETTER = 'with-newsletter';
    private const OPTION_CLEAN = 'clean';

    private const DEFAULT_GUEST_CARTS = 5;
    private const DEFAULT_CUSTOMER_CARTS = 5;
    private const DEFAULT_PRODUCTS_PER_CART = 3;
    private const DEFAULT_DAYS_OLD = 2;

    /**
     * @param TestDataGenerator $testDataGenerator
     * @param State $appState
     * @param string|null $name
     */
    public function __construct(
        private readonly TestDataGenerator $testDataGenerator,
        private readonly State $appState,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('abandoned-cart:setup-test-data');
        $this->setDescription('Create test data for abandoned cart testing');
        $this->addOption(
            self::OPTION_GUEST_CARTS,
            null,
            InputOption::VALUE_REQUIRED,
            'Number of guest carts to create',
            self::DEFAULT_GUEST_CARTS
        );
        $this->addOption(
            self::OPTION_CUSTOMER_CARTS,
            null,
            InputOption::VALUE_REQUIRED,
            'Number of customer carts to create',
            self::DEFAULT_CUSTOMER_CARTS
        );
        $this->addOption(
            self::OPTION_PRODUCTS_PER_CART,
            null,
            InputOption::VALUE_REQUIRED,
            'Number of products per cart',
            self::DEFAULT_PRODUCTS_PER_CART
        );
        $this->addOption(
            self::OPTION_DAYS_OLD,
            null,
            InputOption::VALUE_REQUIRED,
            'How many days old the carts should be',
            self::DEFAULT_DAYS_OLD
        );
        $this->addOption(
            self::OPTION_WITH_NEWSLETTER,
            null,
            InputOption::VALUE_NONE,
            'Subscribe some customers to newsletter'
        );
        $this->addOption(
            self::OPTION_CLEAN,
            null,
            InputOption::VALUE_NONE,
            'Clean existing test data before creating new'
        );

        parent::configure();
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $this->appState->setAreaCode(Area::AREA_ADMINHTML);
        } catch (\Exception $e) {
            // Area code already set
        }

        $output->writeln('<info>Setting up abandoned cart test data...</info>');
        $output->writeln('');

        // Get options
        $guestCartsCount = (int) $input->getOption(self::OPTION_GUEST_CARTS);
        $customerCartsCount = (int) $input->getOption(self::OPTION_CUSTOMER_CARTS);
        $productsPerCart = (int) $input->getOption(self::OPTION_PRODUCTS_PER_CART);
        $daysOld = (int) $input->getOption(self::OPTION_DAYS_OLD);
        $withNewsletter = $input->getOption(self::OPTION_WITH_NEWSLETTER);
        $clean = $input->getOption(self::OPTION_CLEAN);

        // Clean existing data if requested
        if ($clean) {
            $output->writeln('<comment>Cleaning existing test data...</comment>');
            $stats = $this->testDataGenerator->cleanTestData();
            $output->writeln(sprintf(
                '<info>✓ Cleaned %d quotes, %d customers, %d products, %d subscribers</info>',
                $stats['quotes'],
                $stats['customers'],
                $stats['products'],
                $stats['subscribers']
            ));
            $output->writeln('');
        }

        // Create test products
        $output->writeln('<comment>Creating test products...</comment>');
        $products = $this->createTestProducts($productsPerCart * 2, $output);
        $output->writeln(sprintf('<info>✓ Created %d test products</info>', count($products)));
        $output->writeln('');

        // Create guest carts
        $guestCarts = [];
        if ($guestCartsCount > 0) {
            $output->writeln(sprintf('<comment>Creating %d guest carts...</comment>', $guestCartsCount));
            $guestCarts = $this->createGuestCarts(
                $guestCartsCount,
                $products,
                $productsPerCart,
                $daysOld,
                $output
            );
            $output->writeln(sprintf('<info>✓ Created %d guest carts</info>', count($guestCarts)));
            $output->writeln('');
        }

        // Create customer carts
        $customerCarts = [];
        if ($customerCartsCount > 0) {
            $output->writeln(sprintf('<comment>Creating %d customer carts...</comment>', $customerCartsCount));
            $customerCarts = $this->createCustomerCarts(
                $customerCartsCount,
                $products,
                $productsPerCart,
                $daysOld,
                $withNewsletter,
                $output
            );
            $output->writeln(sprintf('<info>✓ Created %d customer carts</info>', count($customerCarts)));
            $output->writeln('');
        }

        // Display summary
        $this->displaySummary($guestCarts, $customerCarts, $output);

        return Cli::RETURN_SUCCESS;
    }

    /**
     * Create test products
     *
     * @param int $count Number of products to create
     * @param OutputInterface $output
     * @return array Array of product SKUs
     */
    private function createTestProducts(int $count, OutputInterface $output): array
    {
        $products = [];
        $progressBar = new ProgressBar($output, $count);
        $progressBar->start();

        $productNames = [
            'Wireless Headphones',
            'Smart Watch',
            'Laptop Backpack',
            'USB-C Cable',
            'Phone Case',
            'Portable Charger',
            'Bluetooth Speaker',
            'Screen Protector',
            'Keyboard',
            'Mouse Pad',
            'Webcam',
            'Microphone',
            'Monitor Stand',
            'Desk Lamp',
            'Cable Organizer'
        ];

        for ($i = 0; $i < $count; $i++) {
            try {
                $sku = $this->testDataGenerator->generateTestSku();
                $name = $productNames[$i % count($productNames)] . ' ' . ($i + 1);
                $price = round(random_int(1000, 50000) / 100, 2);

                $this->testDataGenerator->createTestProduct($sku, $name, $price);
                $products[] = $sku;

                $progressBar->advance();
            } catch (\Exception $e) {
                $output->writeln('');
                $output->writeln(sprintf('<error>Failed to create product: %s</error>', $e->getMessage()));
            }
        }

        $progressBar->finish();
        $output->writeln('');

        return $products;
    }

    /**
     * Create guest carts
     *
     * @param int $count Number of carts
     * @param array $products Available product SKUs
     * @param int $productsPerCart Products per cart
     * @param int $daysOld Days old
     * @param OutputInterface $output
     * @return array Cart data
     */
    private function createGuestCarts(
        int $count,
        array $products,
        int $productsPerCart,
        int $daysOld,
        OutputInterface $output
    ): array {
        $carts = [];
        $progressBar = new ProgressBar($output, $count);
        $progressBar->start();

        for ($i = 0; $i < $count; $i++) {
            try {
                $email = $this->testDataGenerator->generateTestEmail('guest');
                $selectedProducts = $this->getRandomProducts($products, $productsPerCart);

                $cart = $this->testDataGenerator->createGuestCart(
                    $email,
                    $selectedProducts,
                    $daysOld
                );

                $carts[] = [
                    'quote_id' => $cart->getId(),
                    'email' => $cart->getCustomerEmail(),
                    'items' => $cart->getItemsCount(),
                    'total' => $cart->getGrandTotal(),
                    'type' => 'guest'
                ];

                $progressBar->advance();
            } catch (\Exception $e) {
                $output->writeln('');
                $output->writeln(sprintf('<error>Failed to create guest cart: %s</error>', $e->getMessage()));
            }
        }

        $progressBar->finish();
        $output->writeln('');

        return $carts;
    }

    /**
     * Create customer carts
     *
     * @param int $count Number of carts
     * @param array $products Available product SKUs
     * @param int $productsPerCart Products per cart
     * @param int $daysOld Days old
     * @param bool $withNewsletter Subscribe to newsletter
     * @param OutputInterface $output
     * @return array Cart data
     */
    private function createCustomerCarts(
        int $count,
        array $products,
        int $productsPerCart,
        int $daysOld,
        bool $withNewsletter,
        OutputInterface $output
    ): array {
        $carts = [];
        $progressBar = new ProgressBar($output, $count);
        $progressBar->start();

        for ($i = 0; $i < $count; $i++) {
            try {
                // Create customer
                $email = $this->testDataGenerator->generateTestEmail('customer');
                $subscribeNewsletter = $withNewsletter && ($i % 3 === 0); // Subscribe 1/3 of customers

                $customer = $this->testDataGenerator->createTestCustomer(
                    $email,
                    $subscribeNewsletter
                );

                // Create cart
                $selectedProducts = $this->getRandomProducts($products, $productsPerCart);
                $cart = $this->testDataGenerator->createCustomerCart(
                    (int) $customer->getId(),
                    $selectedProducts,
                    $daysOld
                );

                $carts[] = [
                    'quote_id' => $cart->getId(),
                    'customer_id' => $customer->getId(),
                    'email' => $customer->getEmail(),
                    'items' => $cart->getItemsCount(),
                    'total' => $cart->getGrandTotal(),
                    'newsletter' => $subscribeNewsletter,
                    'type' => 'customer'
                ];

                $progressBar->advance();
            } catch (\Exception $e) {
                $output->writeln('');
                $output->writeln(sprintf('<error>Failed to create customer cart: %s</error>', $e->getMessage()));
            }
        }

        $progressBar->finish();
        $output->writeln('');

        return $carts;
    }

    /**
     * Get random products from array
     *
     * @param array $products All products
     * @param int $count Number to select
     * @return array Selected products
     */
    private function getRandomProducts(array $products, int $count): array
    {
        $count = min($count, count($products));
        $keys = array_rand($products, $count);

        if (!is_array($keys)) {
            $keys = [$keys];
        }

        return array_map(fn($key) => $products[$key], $keys);
    }

    /**
     * Display summary table
     *
     * @param array $guestCarts Guest cart data
     * @param array $customerCarts Customer cart data
     * @param OutputInterface $output
     * @return void
     */
    private function displaySummary(array $guestCarts, array $customerCarts, OutputInterface $output): void
    {
        $output->writeln('<info>========================================</info>');
        $output->writeln('<info>         Test Data Summary            </info>');
        $output->writeln('<info>========================================</info>');
        $output->writeln('');

        $totalCarts = count($guestCarts) + count($customerCarts);
        $totalValue = array_sum(array_column($guestCarts, 'total')) +
                      array_sum(array_column($customerCarts, 'total'));

        $output->writeln(sprintf('<info>Total Abandoned Carts: %d</info>', $totalCarts));
        $output->writeln(sprintf('<info>Total Value: $%.2f</info>', $totalValue));
        $output->writeln('');

        // Guest carts table
        if (!empty($guestCarts)) {
            $output->writeln('<comment>Guest Carts:</comment>');
            $table = new Table($output);
            $table->setHeaders(['Quote ID', 'Email', 'Items', 'Total']);

            foreach (array_slice($guestCarts, 0, 5) as $cart) {
                $table->addRow([
                    $cart['quote_id'],
                    $cart['email'],
                    $cart['items'],
                    sprintf('$%.2f', $cart['total'] ?? 0)
                ]);
            }

            if (count($guestCarts) > 5) {
                $table->addRow(['...', '...', '...', '...']);
            }

            $table->render();
            $output->writeln('');
        }

        // Customer carts table
        if (!empty($customerCarts)) {
            $output->writeln('<comment>Customer Carts:</comment>');
            $table = new Table($output);
            $table->setHeaders(['Quote ID', 'Email', 'Items', 'Total', 'Newsletter']);

            foreach (array_slice($customerCarts, 0, 5) as $cart) {
                $table->addRow([
                    $cart['quote_id'],
                    $cart['email'],
                    $cart['items'],
                    sprintf('$%.2f', $cart['total'] ?? 0),
                    $cart['newsletter'] ? 'Yes' : 'No'
                ]);
            }

            if (count($customerCarts) > 5) {
                $table->addRow(['...', '...', '...', '...', '...']);
            }

            $table->render();
            $output->writeln('');
        }

        // API test command
        $output->writeln('<comment>Test the API:</comment>');
        $output->writeln('  <info>curl -H "Authorization: Bearer YOUR_TOKEN" \\</info>');
        $output->writeln('       <info>"http://your-site.test/rest/V1/abandoned-carts?searchCriteria[pageSize]=20"</info>');
        $output->writeln('');
    }
}
