<?php

declare(strict_types=1);

/**
 * Export seed/catalog.php for Square Item library import.
 *
 *   seed/products.csv                    — flat reference
 *   seed/products-square-import.csv      — matches square-item-import-template.xlsx headers
 *   seed/products-square-import.xlsx     — template filled (if Python + openpyxl)
 *
 * Template columns: seed/square-item-import-template.xlsx (download from Square → replace file).
 */

$root = dirname(__DIR__);
require $root . '/shared/shop/vendor/autoload.php';

use Webstar\Shop\SeedCatalog;

$listings = SeedCatalog::load($root);
$locationFile = $root . '/seed/square-import.php';
$locationSuffix = is_file($locationFile) ? (string) require $locationFile : 'DJS Tackle LLC';

$currentQtyCol = 'Current Quantity ' . $locationSuffix;
$newQtyCol = 'New Quantity ' . $locationSuffix;
$alertEnabledCol = 'Stock Alert Enabled ' . $locationSuffix;
$alertCountCol = 'Stock Alert Count ' . $locationSuffix;

/** Column order matches Square Item import template (row 6 of square-item-import-template.xlsx). */
$squareHeaders = [
    'Reference Handle',
    'Token',
    'Item Name',
    'Customer-facing Name',
    'Variation Name',
    'SKU',
    'Description',
    'Categories',
    'Reporting Category',
    'SEO Title',
    'SEO Description',
    'Permalink',
    'GTIN',
    'Square Online Item Visibility',
    'Item Type',
    'Weight (lb)',
    'Social Media Link Title',
    'Social Media Link Description',
    'Shipping Enabled',
    'Self-serve Ordering Enabled',
    'Delivery Enabled',
    'Pickup Enabled',
    'Price',
    'Online Sale Price',
    'Archived',
    'Sellable',
    'Contains Alcohol',
    'Stockable',
    'Skip Detail Screen in POS',
    'Preselect First Variation',
    'Option Name 1',
    'Option Value 1',
    'Option Name 2',
    'Option Value 2',
    $currentQtyCol,
    $newQtyCol,
    $alertEnabledCol,
    $alertCountCol,
];

function writeCsv(string $path, array $headers, array $rows): void
{
    $fh = fopen($path, 'wb');
    if ($fh === false) {
        throw new RuntimeException("Cannot write $path");
    }
    fwrite($fh, "\xEF\xBB\xBF");
    fputcsv($fh, $headers);
    foreach ($rows as $row) {
        fputcsv($fh, $row);
    }
    fclose($fh);
}

$siteUrl = 'https://djstackle.com';
$exportRows = [];
$squareRows = [];

foreach ($listings as $l) {
    $fallbackImage = $l['images'][0] ?? '';
    $colorImages = is_array($l['color_images'] ?? null) ? $l['color_images'] : [];
    $optNames = array_column($l['options'], 'name');
    $category = (string) $l['category'];
    $desc = (string) $l['description'];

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
            $l['key'], $l['name'], $v['name'], $desc, $category, $v['sku'], $price, $v['quantity'],
            $optNames[0] ?? '', $ov[$optNames[0] ?? ''] ?? '',
            $optNames[1] ?? '', $ov[$optNames[1] ?? ''] ?? '',
            $imageUrl, $localImage,
        ];

        $squareRows[] = [
            '',                              // Reference Handle
            '',                              // Token
            $l['name'],                      // Item Name
            $l['name'],                      // Customer-facing Name
            $v['name'],                      // Variation Name
            $v['sku'],                       // SKU
            $desc,                           // Description
            $category,                       // Categories
            $category,                       // Reporting Category
            '', '', '', '',                  // SEO, Permalink, GTIN
            'Visible',                       // Square Online Item Visibility
            'Physical',                      // Item Type
            '', '', '',                      // Weight, social
            'N', 'Y', 'N', 'Y',              // Shipping, self-serve, delivery, pickup
            $price,                          // Price
            '',                              // Online Sale Price
            'N',                             // Archived
            'Y',                             // Sellable
            'N',                             // Contains Alcohol
            'Y',                             // Stockable
            '', '',                          // POS skip, preselect
            $optNames[0] ?? '', $ov[$optNames[0] ?? ''] ?? '',
            $optNames[1] ?? '', $ov[$optNames[1] ?? ''] ?? '',
            '',                              // Current Quantity (ignored on import)
            $qty,                            // New Quantity
            'Y',                             // Stock alert enabled
            '5',                             // Stock alert count
        ];
    }
}

$csvPath = $root . '/seed/products.csv';
$squarePath = $root . '/seed/products-square-import.csv';
$templatePath = $root . '/seed/square-item-import-template.xlsx';
$uploadXlsxPath = $root . '/seed/products-square-import.xlsx';

writeCsv($csvPath, [
    'key', 'item_name', 'variation_name', 'description', 'category', 'sku', 'price_usd', 'quantity',
    'option_1', 'option_1_value', 'option_2', 'option_2_value', 'image_url', 'local_image',
], $exportRows);

writeCsv($squarePath, $squareHeaders, $squareRows);

echo 'Wrote ' . count($squareRows) . " variation rows across " . count($listings) . " listings\n";
echo "  $csvPath\n";
echo "  $squarePath\n";
echo "  Location columns: {$newQtyCol}\n";

if (is_file($templatePath)) {
    $py = escapeshellarg(PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3');
    $cmd = "{$py} " . escapeshellarg($root . '/bin/fill-square-template.py') . ' '
        . escapeshellarg($templatePath) . ' '
        . escapeshellarg($squarePath) . ' '
        . escapeshellarg($uploadXlsxPath) . ' 2>&1';
    $out = shell_exec($cmd);
    if ($out !== null && $out !== '') {
        echo $out;
    }
} else {
    echo "  (Skip .xlsx: add seed/square-item-import-template.xlsx from Square export template)\n";
}