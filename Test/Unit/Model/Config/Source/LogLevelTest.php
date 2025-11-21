<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Test\Unit\Model\Config\Source;

use Magendoo\AbandonedCart\Model\Config\Source\LogLevel;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Magendoo\AbandonedCart\Model\Config\Source\LogLevel
 */
class LogLevelTest extends TestCase
{
    private LogLevel $logLevel;

    protected function setUp(): void
    {
        $this->logLevel = new LogLevel();
    }

    public function testToOptionArrayReturnsCorrectStructure(): void
    {
        $options = $this->logLevel->toOptionArray();

        $this->assertIsArray($options);
        $this->assertCount(5, $options);

        foreach ($options as $option) {
            $this->assertArrayHasKey('value', $option);
            $this->assertArrayHasKey('label', $option);
        }
    }

    public function testToOptionArrayContainsAllLogLevels(): void
    {
        $options = $this->logLevel->toOptionArray();

        $values = array_column($options, 'value');

        $this->assertContains(LogLevel::DEBUG, $values);
        $this->assertContains(LogLevel::INFO, $values);
        $this->assertContains(LogLevel::WARNING, $values);
        $this->assertContains(LogLevel::ERROR, $values);
        $this->assertContains(LogLevel::CRITICAL, $values);
    }

    public function testToOptionArrayLabelsAreTranslatable(): void
    {
        $options = $this->logLevel->toOptionArray();

        foreach ($options as $option) {
            $this->assertNotEmpty($option['label']);
            // Label can be either string or Phrase object from __() function
            $this->assertTrue(
                is_string($option['label']) || $option['label'] instanceof \Magento\Framework\Phrase,
                'Label should be string or Phrase object'
            );
        }
    }

    public function testDebugConstantValue(): void
    {
        $this->assertSame('debug', LogLevel::DEBUG);
    }

    public function testInfoConstantValue(): void
    {
        $this->assertSame('info', LogLevel::INFO);
    }

    public function testWarningConstantValue(): void
    {
        $this->assertSame('warning', LogLevel::WARNING);
    }

    public function testErrorConstantValue(): void
    {
        $this->assertSame('error', LogLevel::ERROR);
    }

    public function testCriticalConstantValue(): void
    {
        $this->assertSame('critical', LogLevel::CRITICAL);
    }
}
