<?php

declare(strict_types=1);

/**
 * One-off / support: resend customer + owner order emails from SQLite.
 *
 *   php bin/resend-order-emails.php --db=path\to\shop.sqlite --ref=DJD441862F
 *   php bin/resend-order-emails.php --db=... --ref=... --receipt=EtQL --to=you@example.com --yes
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$root = dirname(__DIR__);
$args = array_slice($argv, 1);
$send = in_array('--yes', $args, true);
$allowLog = in_array('--allow-log', $args, true);
$ref = null;
$dbPath = null;
$toOverride = null;
$receiptOverride = null;

foreach ($args as $arg) {
    if (str_starts_with($arg, '--ref=')) {
        $ref = substr($arg, 6);
    } elseif (str_starts_with($arg, '--db=')) {
        $dbPath = substr($arg, 5);
    } elseif (str_starts_with($arg, '--to=')) {
        $toOverride = trim(substr($arg, 5));
    } elseif (str_starts_with($arg, '--receipt=')) {
        $receiptOverride = trim(substr($arg, 10));
    }
}

$shop_config_path = is_file($root . '/includes/shop-config.php')
    ? $root . '/includes/shop-config.php'
    : $root . '/includes/shop-config.example.php';
$shop_config = require $shop_config_path;

if ($dbPath !== null && $dbPath !== '') {
    $resolved = $dbPath;
    if (!preg_match('#^[A-Za-z]:[/\\\\]#', $dbPath) && !str_starts_with($dbPath, '/')) {
        $resolved = $root . '/' . ltrim(str_replace('\\', '/', $dbPath), '/');
    }
    if (!is_file($resolved)) {
        fwrite(STDERR, "SQLite file not found: {$resolved}\n");
        exit(1);
    }
    $shop_config['sqlite_path'] = $resolved;
    $configuredUrl = (string) ($shop_config['site_url'] ?? '');
    if (!str_contains($configuredUrl, 'djstackle.com')) {
        $shop_config['site_url'] = 'https://djstackle.com';
    }
}

$shopConfig = require $root . '/shared/shop/bootstrap.php';

use Webstar\Shop\Helpers;
use Webstar\Shop\Mailer;
use Webstar\Shop\Orders;

$orders = Orders::make($shopConfig);
if ($ref !== null && $ref !== '') {
    $order = $orders->getByReference($ref);
} else {
    $recent = $orders->recent(1);
    if ($recent === []) {
        fwrite(STDERR, "No orders in database.\n");
        exit(1);
    }
    $order = $orders->getById((string) $recent[0]['id']);
}

if (!$order || ($order['items'] ?? []) === []) {
    fwrite(STDERR, "Order not found or has no line items.\n");
    exit(1);
}

if ($receiptOverride !== null && $receiptOverride !== '') {
    $order['customer_reference'] = $receiptOverride;
    $order['order_number'] = $receiptOverride;
} else {
    $order = $orders->withSquareReceipt($order, true);
}

$smtpOn = !empty($shopConfig->smtp['host'] ?? null);
$ownerTo = trim($shopConfig->ownerEmail !== '' ? $shopConfig->ownerEmail : $shopConfig->siteEmail);
$cc = $shopConfig->ownerEmailCc;
$customerTo = strtolower(trim((string) ($order['email'] ?? '')));

echo "=== Resend order emails ===\n";
echo 'Database: ' . $shopConfig->sqlitePath . "\n";
echo 'Reference: ' . Orders::displayReference($order) . "\n";
if ($receiptOverride !== null && $receiptOverride !== '') {
    echo "(Using temporary --receipt= override for email subject/body; DB unchanged.)\n";
}
echo 'Order id: ' . ($order['id'] ?? '') . "\n";
echo 'Customer: ' . Orders::customerDisplayName($order) . "\n";
echo 'Customer To: ' . $customerTo . "\n";
if ($toOverride !== null && $toOverride !== '') {
    echo 'Customer To (override for send): ' . strtolower($toOverride) . "\n";
}
echo 'Owner To: ' . $ownerTo . "\n";
echo 'Owner CC: ' . ($cc === [] ? '(none)' : implode(', ', $cc)) . "\n";
echo 'Total: ' . Helpers::money((int) ($order['total_cents'] ?? 0)) . "\n";
echo 'Created: ' . ($order['created_at'] ?? '') . "\n";
echo 'Lines: ' . count($order['items']) . "\n";
echo 'Site URL (print links): ' . $shopConfig->siteUrl . "\n";
echo 'Delivery: ' . ($smtpOn ? 'SMTP' : 'mail.log only') . "\n";

if ($customerTo === '' && ($toOverride === null || $toOverride === '')) {
    fwrite(STDERR, "\nCustomer email is empty.\n");
    exit(1);
}

if (!$smtpOn && !$allowLog) {
    fwrite(STDERR, "\nSMTP not configured. Set smtp in shop-config.php or pass --allow-log.\n");
    exit(1);
}

if (!$send) {
    echo "\nDry run. Add --yes to send.\n";
    exit(0);
}

if ($toOverride !== null && $toOverride !== '') {
    $order['email'] = $toOverride;
}

$mailer = Mailer::make($shopConfig);
$mailer->orderConfirmation($order);
$mailer->ownerNewOrder($order);

echo "\nSent customer confirmation and owner notification.\n";
exit(0);