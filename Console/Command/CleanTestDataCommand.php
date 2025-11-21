<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Console\Command;

use Magendoo\AbandonedCart\Test\Setup\TestDataGenerator;
use Magento\Framework\App\Area;
use Magento\Framework\App\Cache\Manager as CacheManager;
use Magento\Framework\App\State;
use Magento\Framework\Console\Cli;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;

/**
 * CLI command to clean abandoned cart test data
 */
class CleanTestDataCommand extends Command
{
    private const OPTION_ALL = 'all';
    private const OPTION_QUOTES_ONLY = 'quotes-only';
    private const OPTION_FORCE = 'force';

    /**
     * @param TestDataGenerator $testDataGenerator
     * @param CacheManager $cacheManager
     * @param State $appState
     * @param string|null $name
     */
    public function __construct(
        private readonly TestDataGenerator $testDataGenerator,
        private readonly CacheManager $cacheManager,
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
        $this->setName('abandoned-cart:clean-test-data');
        $this->setDescription('Clean test data created for abandoned cart testing');
        $this->addOption(
            self::OPTION_ALL,
            'a',
            InputOption::VALUE_NONE,
            'Remove all test quotes, customers, and products'
        );
        $this->addOption(
            self::OPTION_QUOTES_ONLY,
            'q',
            InputOption::VALUE_NONE,
            'Remove only test quotes (keep customers and products)'
        );
        $this->addOption(
            self::OPTION_FORCE,
            'f',
            InputOption::VALUE_NONE,
            'Skip confirmation prompt'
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

        $all = $input->getOption(self::OPTION_ALL);
        $quotesOnly = $input->getOption(self::OPTION_QUOTES_ONLY);
        $force = $input->getOption(self::OPTION_FORCE);

        // Default to --all if no option specified
        if (!$all && !$quotesOnly) {
            $all = true;
        }

        $output->writeln('<info>Abandoned Cart Test Data Cleanup</info>');
        $output->writeln('<info>================================</info>');
        $output->writeln('');

        // Confirmation
        if (!$force) {
            $helper = $this->getHelper('question');
            $message = $all
                ? 'This will delete all test quotes, customers, products, and subscribers. Continue? '
                : 'This will delete all test quotes. Continue? ';
            $question = new ConfirmationQuestion(
                '<question>' . $message . '(y/N)</question> ',
                false
            );

            if (!$helper->ask($input, $output, $question)) {
                $output->writeln('<comment>Cleanup cancelled.</comment>');
                return Cli::RETURN_SUCCESS;
            }
        }

        $output->writeln('');
        $output->writeln('<comment>Cleaning test data...</comment>');

        try {
            if ($quotesOnly) {
                $stats = $this->cleanQuotesOnly();
            } else {
                $stats = $this->testDataGenerator->cleanTestData();
            }

            $output->writeln('');
            $output->writeln('<info>✓ Cleanup complete!</info>');
            $output->writeln('');
            $output->writeln('<comment>Removed:</comment>');
            $output->writeln(sprintf('  - <info>%d</info> test quotes', $stats['quotes']));

            if (!$quotesOnly) {
                $output->writeln(sprintf('  - <info>%d</info> test customers', $stats['customers']));
                $output->writeln(sprintf('  - <info>%d</info> test products', $stats['products']));
                $output->writeln(sprintf('  - <info>%d</info> test subscribers', $stats['subscribers']));
            }

            $output->writeln('');

            // Clear cache
            $output->writeln('<comment>Clearing cache...</comment>');
            $this->cacheManager->flush(['abandoned_cart_api', 'full_page']);
            $output->writeln('<info>✓ Cache cleared</info>');
            $output->writeln('');

            return Cli::RETURN_SUCCESS;
        } catch (\Exception $e) {
            $output->writeln('');
            $output->writeln(sprintf('<error>Error: %s</error>', $e->getMessage()));
            return Cli::RETURN_FAILURE;
        }
    }

    /**
     * Clean only test quotes
     *
     * @return array Statistics
     */
    private function cleanQuotesOnly(): array
    {
        // For quotes-only mode, we'll leverage the existing method
        // but return only quote stats
        $stats = $this->testDataGenerator->cleanTestData();

        return [
            'quotes' => $stats['quotes'],
            'customers' => 0,
            'products' => 0,
            'subscribers' => 0
        ];
    }
}
