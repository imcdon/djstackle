<?php

declare(strict_types=1);

/**
 * Import legacy Ecwid reviews into SQLite (seed/reviews-ecwid-migrated.php).
 *
 * Usage:
 *   php bin/import-ecwid-reviews.php           # skip rows that already exist
 *   php bin/import-ecwid-reviews.php --dry-run
 */

$root = dirname(__DIR__);
$shop_config_path = is_file($root . '/includes/shop-config.php')
    ? $root . '/includes/shop-config.php'
    : $root . '/includes/shop-config.example.php';

$bootstrap = is_file($root . '/shared/shop/bootstrap.php')
    ? $root . '/shared/shop/bootstrap.php'
    : dirname($root) . '/shared/shop/bootstrap.php';

$shopConfig = require $bootstrap;

$dryRun = in_array('--dry-run', $argv, true);
$rows = require $root . '/seed/reviews-ecwid-migrated.php';
if (!is_array($rows)) {
    fwrite(STDERR, "Invalid review seed file.\n");
    exit(1);
}

$db = \Webstar\Shop\Db::pdo();

/** @var array<string, list<string>> */
$catalogSlugs = [
    'walleye-jigs' => ['chip-free-walleye-jigs-2-pack', 'walleye-jigs-2-pack', 'walleye-jigs'],
    'river-ready-box' => ['river-ready-box'],
    'bottom-bouncers' => ['bottom-bouncers'],
    'stinger-hooks' => ['stinger-hooks'],
];

/** @var array<string, list<string>> */
$catalogNameLike = [
    'walleye-jigs' => ['%Chip-Free Walleye%', '%Walleye Jig%'],
    'river-ready-box' => ['%River Ready Box%'],
    'bottom-bouncers' => ['%Bottom Bouncer%'],
    'stinger-hooks' => ['%Stinger Hook%'],
];

/**
 * @param array<string, list<string>> $slugsByKey
 * @param array<string, list<string>> $nameLikeByKey
 */
function resolveProductId(\PDO $db, string $catalogKey, array $slugsByKey, array $nameLikeByKey): ?string
{
    foreach ($slugsByKey[$catalogKey] ?? [] as $slug) {
        $stmt = $db->prepare('SELECT id FROM products WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $id = $stmt->fetchColumn();
        if (is_string($id) && $id !== '') {
            return $id;
        }
    }
    foreach ($nameLikeByKey[$catalogKey] ?? [] as $pattern) {
        $stmt = $db->prepare('SELECT id FROM products WHERE name LIKE ? ORDER BY name LIMIT 1');
        $stmt->execute([$pattern]);
        $id = $stmt->fetchColumn();
        if (is_string($id) && $id !== '') {
            return $id;
        }
    }

    return null;
}

function bodyForRow(array $row): string
{
    $body = trim((string) ($row['body'] ?? ''));
    if ($body !== '') {
        return $body;
    }
    $order = trim((string) ($row['order_id'] ?? ''));

    return $order !== ''
        ? 'Verified purchase (order #' . $order . ').'
        : 'Verified purchase.';
}

$insert = $db->prepare(
    'INSERT INTO reviews (product_id, author_name, rating, body, is_verified, is_approved, created_at)
     VALUES (?,?,?,?,1,1,?)'
);

$exists = $db->prepare(
    'SELECT 1 FROM reviews
     WHERE product_id = ? AND created_at = ? AND body = ? LIMIT 1'
);

$imported = 0;
$skipped = 0;
$failed = 0;

foreach ($rows as $i => $row) {
    $catalogKey = (string) ($row['catalog_key'] ?? '');
    $legacyProduct = (string) ($row['legacy_product'] ?? '');
    $publishedAt = (string) ($row['published_at'] ?? '');
    $orderId = (string) ($row['order_id'] ?? '');
    $rating = max(1, min(5, (int) ($row['rating'] ?? 5)));

    if ($catalogKey === '' || $publishedAt === '') {
        fwrite(STDERR, 'Row ' . ($i + 1) . ": missing catalog_key or published_at\n");
        $failed++;
        continue;
    }

    $productId = resolveProductId($db, $catalogKey, $catalogSlugs, $catalogNameLike);
    if ($productId === null) {
        fwrite(STDERR, "Row " . ($i + 1) . ": no product for catalog key {$catalogKey} ({$legacyProduct})\n");
        $failed++;
        continue;
    }

    $body = bodyForRow($row);
    $authorName = 'Verified buyer';

    $exists->execute([$productId, $publishedAt, $body]);
    if ($exists->fetchColumn()) {
        $skipped++;
        continue;
    }

    if ($dryRun) {
        echo "[dry-run] would import {$legacyProduct} → product {$productId} @ {$publishedAt}\n";
        $imported++;
        continue;
    }

    $insert->execute([$productId, $authorName, $rating, $body, $publishedAt]);
    $imported++;
}

echo ($dryRun ? 'Dry run: ' : '') . "Imported {$imported}, skipped {$skipped}, failed {$failed}\n";
exit($failed > 0 ? 1 : 0);