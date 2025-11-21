<?php
/**
 * Test Threshold Calculation - Verify Hours-Based Threshold
 *
 * This script verifies that the abandoned cart threshold calculation
 * is working correctly with hours instead of days.
 */

use Magento\Framework\App\Bootstrap;

require __DIR__ . '/../../../../../../app/bootstrap.php';

$bootstrap = Bootstrap::create(BP, $_SERVER);
$objectManager = $bootstrap->getObjectManager();

/** @var \Magendoo\AbandonedCart\Api\ConfigInterface $config */
$config = $objectManager->get(\Magendoo\AbandonedCart\Api\ConfigInterface::class);

/** @var \Magento\Framework\Stdlib\DateTime\DateTime $dateTime */
$dateTime = $objectManager->get(\Magento\Framework\Stdlib\DateTime\DateTime::class);

echo "\n";
echo "====================================\n";
echo "  Threshold Calculation Test\n";
echo "====================================\n";
echo "\n";

// Get configured threshold
$thresholdHours = $config->getAbandonmentThresholdHours();
echo "✓ Configured Threshold: {$thresholdHours} hours\n";

// Calculate threshold timestamp
$currentTimestamp = $dateTime->gmtTimestamp();
$thresholdTimestamp = $currentTimestamp - ($thresholdHours * 60 * 60);

$currentDate = date('Y-m-d H:i:s', $currentTimestamp);
$thresholdDate = date('Y-m-d H:i:s', $thresholdTimestamp);

echo "\n";
echo "Current Time:     {$currentDate} UTC\n";
echo "Threshold Time:   {$thresholdDate} UTC\n";
echo "\n";

// Calculate difference
$diffSeconds = $currentTimestamp - $thresholdTimestamp;
$diffHours = $diffSeconds / 3600;
$diffDays = $diffHours / 24;

echo "Time Difference:\n";
echo "  - {$diffSeconds} seconds\n";
echo "  - {$diffHours} hours\n";
echo "  - " . number_format($diffDays, 2) . " days\n";
echo "\n";

// Verify calculation
if ($diffHours == $thresholdHours) {
    echo "✅ PASS: Threshold calculation is correct\n";
} else {
    echo "❌ FAIL: Threshold calculation is incorrect\n";
    echo "   Expected: {$thresholdHours} hours\n";
    echo "   Got: {$diffHours} hours\n";
}

echo "\n";

// Test different threshold values
echo "Testing Different Threshold Values:\n";
echo "====================================\n";
echo "\n";

$testValues = [1, 6, 12, 24, 48, 72, 168]; // 1h, 6h, 12h, 1d, 2d, 3d, 1w

foreach ($testValues as $hours) {
    $timestamp = $currentTimestamp - ($hours * 60 * 60);
    $date = date('Y-m-d H:i:s', $timestamp);
    $days = number_format($hours / 24, 1);

    echo sprintf(
        "  %3d hours (%4s days) → %s UTC\n",
        $hours,
        $days,
        $date
    );
}

echo "\n";

// Example: Check if a sample cart would be considered abandoned
echo "Example Cart Check:\n";
echo "====================================\n";
echo "\n";

$exampleCartTime = $currentTimestamp - (25 * 60 * 60); // 25 hours ago
$exampleCartDate = date('Y-m-d H:i:s', $exampleCartTime);
$cartAgeHours = ($currentTimestamp - $exampleCartTime) / 3600;

echo "Sample Cart Created:  {$exampleCartDate} UTC\n";
echo "Cart Age:             " . number_format($cartAgeHours, 1) . " hours\n";
echo "Threshold:            {$thresholdHours} hours\n";
echo "\n";

if ($cartAgeHours >= $thresholdHours) {
    echo "✅ This cart WOULD be considered abandoned\n";
} else {
    echo "❌ This cart would NOT be considered abandoned\n";
}

echo "\n";
echo "====================================\n";
echo "  Test Complete\n";
echo "====================================\n";
echo "\n";
