<?php

declare(strict_types=1);

/**
 * Push variation prices to Square for SKUs defined in seed/catalog.php.
 *
 *   php bin/sync-prices-from-seed.php              # update changed prices only
 *   php bin/sync-prices-from-seed.php --dry-run    # print changes, no API calls
 *   php bin/sync-prices-from-seed.php --key=walleye-jigs
 *
 * Requires bin/sync-catalog.php so local variations have Square IDs.
 */

$root = dirname(__DIR__);
$shop_config_path = is_file($root . '/includes/shop-config.php')
    ? $root . '/includes/shop-config.php'
    : $root . '/includes/shop-config.example.php';

$shopConfig = require $root . '/shared/shop/bootstrap.php';

use Square\Catalog\Requests\BatchGetCatalogObjectsRequest;
use Square\Catalog\Requests\BatchUpsertCatalogObjectsRequest;
use Square\Types\CatalogItemVariation;
use Square\Types\CatalogObject;
use Square\Types\CatalogObjectBatch;
use Square\Types\CatalogObjectItemVariation;
use Square\Types\Currency;
use Square\Types\Money;
use Webstar\Shop\Catalog;
use Webstar\Shop\Db;
use Webstar\Shop\SeedCatalog;
use Webstar\Shop\SquareClientFactory;

if ($shopConfig->demoMode) {
    fwrite(STDERR, "Demo mode — Square credentials required.\n");
    exit(1);
}

$opts = getopt('', ['dry-run', 'key::']);
$dryRun = isset($opts['dry-run']);
$onlyKey = isset($opts['key']) && $opts['key'] !== false ? (string) $opts['key'] : null;

/** @var array<string, int> $skuPrice */
$skuPrice = [];
foreach (SeedCatalog::load($root) as $listing) {
    if ($onlyKey !== null && ($listing['key'] ?? '') !== $onlyKey) {
        continue;
    }
    foreach ($listing['variations'] as $v) {
        if (!empty($v['sku'])) {
            $skuPrice[(string) $v['sku']] = (int) $v['price_cents'];
        }
    }
}

if ($skuPrice === []) {
    fwrite(STDERR, "No SKUs from seed catalog" . ($onlyKey ? " for key={$onlyKey}" : '') . ".\n");
    exit(1);
}

$db = Db::pdo();
$rows = $db->query(
    "SELECT v.square_id, v.sku, v.price_cents, v.name, p.name AS product
     FROM variations v JOIN products p ON p.id = v.product_id
     WHERE v.square_id IS NOT NULL AND v.square_id NOT LIKE 'local_%' AND v.sku IS NOT NULL"
)->fetchAll();

$toUpdate = [];
foreach ($rows as $r) {
    $sku = (string) $r['sku'];
    if (!isset($skuPrice[$sku])) {
        continue;
    }
    $target = $skuPrice[$sku];
    $current = (int) $r['price_cents'];
    if ($target === $current) {
        continue;
    }
    $toUpdate[] = [
        'square_id' => (string) $r['square_id'],
        'sku' => $sku,
        'name' => (string) $r['name'],
        'product' => (string) $r['product'],
        'target' => $target,
        'current' => $current,
    ];
}

if ($toUpdate === []) {
    echo "All seeded SKUs already match local catalog prices.\n";
    exit(0);
}

foreach ($toUpdate as $u) {
    printf(
        "  %-40s %-30s $%0.2f -> $%0.2f\n",
        mb_substr($u['product'], 0, 40),
        mb_substr($u['name'], 0, 30),
        $u['current'] / 100,
        $u['target'] / 100,
    );
}
echo count($toUpdate) . " variation(s) to update.\n";

if ($dryRun) {
    exit(0);
}

$square = SquareClientFactory::make($shopConfig);
$versions = [];

foreach (array_chunk(array_column($toUpdate, 'square_id'), 100) as $chunk) {
    $resp = $square->catalog->batchGet(new BatchGetCatalogObjectsRequest([
        'objectIds' => $chunk,
    ]));
    foreach ($resp->getObjects() ?? [] as $obj) {
        if ($obj->isItemVariation()) {
            $iv = $obj->asItemVariation();
            $versions[$iv->getId()] = [
                'version' => $iv->getVersion(),
                'itemId' => $iv->getItemVariationData()?->getItemId(),
            ];
        }
    }
}

$objects = [];
foreach ($toUpdate as $u) {
    $sid = $u['square_id'];
    $meta = $versions[$sid] ?? null;
    if ($meta === null || $meta['version'] === null || $meta['itemId'] === null) {
        fwrite(STDERR, "Missing Square metadata for {$u['sku']} ({$sid})\n");
        exit(1);
    }
    $objects[] = CatalogObject::itemVariation(new CatalogObjectItemVariation([
        'id' => $sid,
        'version' => $meta['version'],
        'itemVariationData' => new CatalogItemVariation([
            'itemId' => $meta['itemId'],
            'sku' => $u['sku'],
            'pricingType' => 'FIXED_PRICING',
            'priceMoney' => new Money([
                'amount' => $u['target'],
                'currency' => Currency::Usd->value,
            ]),
        ]),
    ]));
}

foreach (array_chunk($objects, 100) as $chunk) {
    $square->catalog->batchUpsert(new BatchUpsertCatalogObjectsRequest([
        'idempotencyKey' => bin2hex(random_bytes(16)),
        'batches' => [new CatalogObjectBatch(['objects' => $chunk])],
    ]));
}

echo 'Pushed ' . count($objects) . " price update(s) to Square.\n";

Catalog::make($shopConfig)->syncFromSquare();
echo "Local catalog re-synced from Square.\n";