<?php

declare(strict_types=1);

/**
 * Replace legacy DJ… order numbers with Square receipt_number.
 *
 *   php bin/backfill-order-receipts.php
 *   php bin/backfill-order-receipts.php --yes
 *   php bin/backfill-order-receipts.php --ref=DJD441862F --yes
 *   php bin/backfill-order-receipts.php --db=path\to\shop.sqlite --yes
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$root = dirname(__DIR__);
$args = array_slice($argv, 1);
$write = in_array('--yes', $args, true);
$refFilter = null;
$dbPath = null;

foreach ($args as $arg) {
    if (str_starts_with($arg, '--ref=')) {
        $refFilter = substr($arg, 6);
    } elseif (str_starts_with($arg, '--db=')) {
        $dbPath = substr($arg, 5);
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
}

$shopConfig = require $root . '/shared/shop/bootstrap.php';

use Webstar\Shop\Orders;

$orders = Orders::make($shopConfig);
$candidates = [];

if ($refFilter !== null && $refFilter !== '') {
    $one = $orders->getByReference($refFilter);
    if ($one) {
        $candidates[] = $one;
    }
} else {
    foreach ($orders->recent(500) as $row) {
        $ref = Orders::displayReference($row);
        if (Orders::isLegacySiteReference($ref)) {
            $full = $orders->getById((string) $row['id']);
            if ($full) {
                $candidates[] = $full;
            }
        }
    }
}

if ($candidates === []) {
    echo "No legacy DJ… orders to backfill.\n";
    exit(0);
}

echo ($write ? 'WRITE' : 'DRY-RUN') . " — " . count($candidates) . " order(s)\n";
echo 'Database: ' . $shopConfig->sqlitePath . "\n\n";

$updated = 0;
$skipped = 0;

foreach ($candidates as $order) {
    $before = Orders::displayReference($order);
    $paymentId = trim((string) ($order['square_payment_id'] ?? ''));
    echo "id={$order['id']} before={$before} payment=" . ($paymentId !== '' ? substr($paymentId, 0, 12) . '…' : '(none)') . "\n";

    if ($paymentId === '') {
        echo "  SKIP: no square_payment_id\n";
        $skipped++;
        continue;
    }

    $afterOrder = $orders->withSquareReceipt($order, $write);
    $after = Orders::displayReference($afterOrder);

    if ($after === $before) {
        echo "  SKIP: could not resolve Square receipt (demo mode, API error, or empty receipt)\n";
        $skipped++;
        continue;
    }

    echo "  → {$after}" . ($write ? " (saved)\n" : " (would save)\n");
    $updated++;
}

echo "\nDone. updated={$updated} skipped={$skipped}\n";
if (!$write && $updated > 0) {
    echo "Re-run with --yes to write.\n";
}

exit(0);
