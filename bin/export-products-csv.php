<?php

declare(strict_types=1);

/**
 * Export the structured seed catalog (seed/catalog.php) to CSV.
 *
 *   seed/products.csv                          — flat reference sheet
 *   seed/products-square-import.csv              — basic Square format (generic New Quantity)
 *   seed/products-square-import-from-seed.csv    — upload this: prices, qty 500, location columns
 *
 * Location label: seed/square-import.php (edit if Square ignores stock counts).
 */

$root = dirname(__DIR__);
require $root . '/shared/shop/vendor/autoload.php';

use Webstar\Shop\SeedCatalog;

$listings = SeedCatalog::load($root);
$csvPath = $root . '/seed/products.csv';
$squarePath = $root . '/seed/products-square-import.csv';
$fromSeedPath = $root . '/seed/products-square-import-from-seed.csv';

$locationFile = $root . '/seed/square-import.php';
$locationLabel = is_file($locationFile) ? (string) require $locationFile : "DJ's Tackle";
$enabledCol = 'Enabled [' . $locationLabel . ']';
$newQtyCol = 'New Quantity [' . $locationLabel . ']';

function writeCsv(string $path, array $headers, array $rows): void
{
    $fh = fopen($path, 'wb');
    if ($fh === false) {
        throw new RuntimeException("Cannot write $path");
    }
    fwrite($fh, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
    fputcsv($fh, $headers);
    foreach ($rows as $row) {
        fputcsv($fh, $row);
    }
    fclose($fh);
}

$siteUrl = 'https://djstackle.com';
$exportRows = [];
$squareRows = [];
$fromSeedRows = [];

foreach ($listings as $l) {
    $fallbackImage = $l['images'][0] ?? '';
    $colorImages = is_array($l['color_images'] ?? null) ? $l['color_images'] : [];
    $optNames = array_column($l['options'], 'name');

    foreach ($l['variations'] as $v) {
        $price = number_format(((int) $v['price_cents']) / 100, 2, '.', '');
        $qty = (string) $v['quantity'];
        $ov = $v['option_values'];
        $color = (string) ($ov['Color'] ?? '');
        $localColorPath = $color !== '' && isset($colorImages[$color])
            ? (string) $colorImages[$color]
            : '';
        $imageUrl = $fallbackImage;
        $localImage = $l['local_image'] ?? '';
        if ($localColorPath !== '') {
            $localImage = $localColorPath;
            $imageUrl = $siteUrl . '/' . ltrim(str_replace('\\', '/', $localColorPath), '/');
        }

        $exportRows[] = [
            $l['key'],
            $l['name'],
            $v['name'],
            $l['description'],
            $l['category'],
            $v['sku'],
            $price,
            $v['quantity'],
            $optNames[0] ?? '', $ov[$optNames[0] ?? ''] ?? '',
            $optNames[1] ?? '', $ov[$optNames[1] ?? ''] ?? '',
            $imageUrl,
            $localImage,
        ];

        $optionTail = [
            $optNames[0] ?? '', $ov[$optNames[0] ?? ''] ?? '',
            $optNames[1] ?? '', $ov[$optNames[1] ?? ''] ?? '',
        ];

        $squareRows[] = array_merge(
            [
                '', '', $l['name'], $v['name'], $l['description'], $l['category'],
                $v['sku'], $price,
            ],
            $optionTail,
            ['Y', 'Y', $qty, $imageUrl],
        );

        $fromSeedRows[] = array_merge(
            [
                '', '', $l['name'], $v['name'], $l['description'], $l['category'],
                $v['sku'], $price,
            ],
            $optionTail,
            ['Y', 'Y', $qty, $imageUrl, 'Y', $qty],
        );
    }
}

writeCsv($csvPath, [
    'key', 'item_name', 'variation_name', 'description', 'category', 'sku', 'price_usd', 'quantity',
    'option_1', 'option_1_value', 'option_2', 'option_2_value', 'image_url', 'local_image',
], $exportRows);

$basicHeaders = [
    'Token', 'Item Type', 'Item Name', 'Variation Name', 'Description', 'Category', 'SKU', 'Price',
    'Option Name 1', 'Option Value 1', 'Option Name 2', 'Option Value 2',
    'Sellable', 'Stockable', 'New Quantity', 'Image URL',
];
writeCsv($squarePath, $basicHeaders, $squareRows);

$fromSeedHeaders = array_merge($basicHeaders, [$enabledCol, $newQtyCol]);
writeCsv($fromSeedPath, $fromSeedHeaders, $fromSeedRows);

echo 'Wrote ' . count($exportRows) . " variation rows across " . count($listings) . " listings\n";
echo "  $csvPath\n";
echo "  $squarePath\n";
echo "  $fromSeedPath  (location: {$locationLabel})\n";