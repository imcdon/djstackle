<?php

declare(strict_types=1);

/**
 * Import store/site reviews into SQLite (seed/reviews-site.php).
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
$seedPath = is_file($root . '/seed/reviews-site.php')
    ? $root . '/seed/reviews-site.php'
    : $root . '/seed/reviews-ecwid-migrated.php';
$rows = require $seedPath;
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

$insert = $db->prepare(
    'INSERT INTO reviews (product_id, author_name, rating, body, is_verified, is_approved, created_at)
     VALUES (?,?,?,?,1,1,?)'
);

$existsByRow = $db->prepare(
    'SELECT 1 FROM reviews
     WHERE product_id = ? AND author_name = ? AND created_at = ? AND body = ? LIMIT 1'
);

$imported = 0;
$skipped = 0;
$failed = 0;

foreach ($rows as $i => $row) {
    $catalogKey = (string) ($row['catalog_key'] ?? '');
    $legacyProduct = (string) ($row['product_label'] ?? $row['legacy_product'] ?? '');
    $publishedAt = (string) ($row['published_at'] ?? '');
    $rating = max(1, min(5, (int) ($row['rating'] ?? 5)));
    $authorName = trim((string) ($row['author_name'] ?? 'Verified buyer'));
    if ($authorName === '') {
        $authorName = 'Verified buyer';
    }
    $body = trim((string) ($row['body'] ?? ''));
    $rowId = trim((string) ($row['row_id'] ?? ''));

    // Allow intentional empty bodies for split star-only cards; store a stable marker for dedupe.
    if ($body === '') {
        $body = $rowId !== ''
            ? '[seed:' . $rowId . ']'
            : '[seed-empty-' . ($i + 1) . ']';
    }

    if ($catalogKey === '' || $publishedAt === '') {
        fwrite(STDERR, 'Row ' . ($i + 1) . ": missing catalog_key or published_at\n");
        $failed++;
        continue;
    }

    $productId = resolveProductId($db, $catalogKey, $catalogSlugs, $catalogNameLike);
    if ($productId === null) {
        fwrite(STDERR, 'Row ' . ($i + 1) . ": no product for catalog key {$catalogKey} ({$legacyProduct})\n");
        $failed++;
        continue;
    }

    $existsByRow->execute([$productId, $authorName, $publishedAt, $body]);
    if ($existsByRow->fetchColumn()) {
        $skipped++;
        continue;
    }

    if ($dryRun) {
        echo '[dry-run] would import ' . ($legacyProduct !== '' ? $legacyProduct : $catalogKey)
            . " by {$authorName} → product {$productId} @ {$publishedAt}\n";
        $imported++;
        continue;
    }

    $insert->execute([$productId, $authorName, $rating, $body, $publishedAt]);
    $imported++;
}

echo ($dryRun ? 'Dry run: ' : '') . "Imported {$imported}, skipped {$skipped}, failed {$failed}\n";
exit($failed > 0 ? 1 : 0);
