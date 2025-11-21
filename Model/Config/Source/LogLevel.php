<?php
declare(strict_types=1);

/**
 * Copyright © Magendoo. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magendoo\AbandonedCart\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Source model for log level configuration dropdown
 */
class LogLevel implements OptionSourceInterface
{
    public const DEBUG = 'debug';
    public const INFO = 'info';
    public const WARNING = 'warning';
    public const ERROR = 'error';
    public const CRITICAL = 'critical';

    /**
     * Return array of log level options for admin configuration dropdown
     *
     * @return array<int, array<string, string>>
     */
    public function toOptionArray(): array
    {
        return [
            [
                'value' => self::DEBUG,
                'label' => __('Debug')
            ],
            [
                'value' => self::INFO,
                'label' => __('Info')
            ],
            [
                'value' => self::WARNING,
                'label' => __('Warning')
            ],
            [
                'value' => self::ERROR,
                'label' => __('Error')
            ],
            [
                'value' => self::CRITICAL,
                'label' => __('Critical')
            ]
        ];
    }
}
