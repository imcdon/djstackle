<?php

declare(strict_types=1);

/**
 * Apply seed/catalog.php prices and quantities onto a Square Dashboard export.
 *
 * Square ignores a generic "New Quantity" column — stock must use the same
 * header as your export (e.g. "New Quantity [Main Store]"). This script
 * keeps Token + all columns and updates Price / New Quantity* by SKU.
 *
 *   1. Square → Item library → Export library (.csv or .xlsx saved as csv)
 *   2. php bin/merge-seed-into-square-export.php path/to/export.csv
 *   3. Square → Import library → Modify Item Library → upload *-from-seed.csv
 *
 *   php bin/merge-seed-into-square-export.php export.csv --key=walleye-jigs
 */

$root = dirname(__DIR__);
require $root . '/shared/shop/vendor/autoload.php';

use Webstar\Shop\SeedCatalog;

if ($argc < 2) {
    fwrite(STDERR, "Usage: php merge-seed-into-square-export.php <square-export.csv> [--key=listing-key]\n");
    exit(1);
}

$inPath = $argv[1];
$onlyKey = null;
for ($i = 2; $i < $argc; $i++) {
    if (str_starts_with($argv[$i], '--key=')) {
        $onlyKey = substr($argv[$i], 6);
    }
}

if (!is_readable($inPath)) {
    fwrite(STDERR, "Cannot read: {$inPath}\n");
    exit(1);
}

/** @var array<string, array{price_cents:int, quantity:int}> $bySku */
$bySku = [];
foreach (SeedCatalog::load($root) as $listing) {
    if ($onlyKey !== null && ($listing['key'] ?? '') !== $onlyKey) {
        continue;
    }
    foreach ($listing['variations'] as $v) {
        if (!empty($v['sku'])) {
            $bySku[(string) $v['sku']] = [
                'price_cents' => (int) $v['price_cents'],
                'quantity' => (int) $v['quantity'],
            ];
        }
    }
}

if ($bySku === []) {
    fwrite(STDERR, "No SKUs in seed.\n");
    exit(1);
}

$fh = fopen($inPath, 'rb');
if ($fh === false) {
    exit(1);
}

$header = fgetcsv($fh);
if ($header === false) {
    fwrite(STDERR, "Empty CSV\n");
    exit(1);
}
if (isset($header[0])) {
    $header[0] = (string) preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
}

$skuIdx = null;
$priceIdx = null;
/** @var list<int> */
$newQtyCols = [];
foreach ($header as $i => $h) {
    $norm = strtolower(trim((string) $h));
    if ($norm === 'sku') {
        $skuIdx = $i;
    } elseif ($norm === 'price') {
        $priceIdx = $i;
    } elseif (str_starts_with($norm, 'new quantity')) {
        $newQtyCols[] = $i;
    }
}

if ($skuIdx === null) {
    fwrite(STDERR, "Export must include a SKU column (use Square's Export library file).\n");
    exit(1);
}
if ($newQtyCols === []) {
    fwrite(STDERR, "No 'New Quantity ...' column found — export from Square Dashboard, not seed/products-square-import.csv.\n");
    exit(1);
}

$outPath = preg_replace('/\.csv$/i', '', $inPath) . '-from-seed.csv';
$out = fopen($outPath, 'wb');
if ($out === false) {
    exit(1);
}
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, $header);

$priceChanges = 0;
$qtyChanges = 0;
$rows = 0;
while (($row = fgetcsv($fh)) !== false) {
    $rows++;
    $sku = trim((string) ($row[$skuIdx] ?? ''));
    if ($sku !== '' && isset($bySku[$sku])) {
        $seed = $bySku[$sku];
        if ($priceIdx !== null) {
            $newPrice = number_format($seed['price_cents'] / 100, 2, '.', '');
            if (trim((string) ($row[$priceIdx] ?? '')) !== $newPrice) {
                $row[$priceIdx] = $newPrice;
                $priceChanges++;
            }
        }
        $qtyStr = (string) $seed['quantity'];
        foreach ($newQtyCols as $col) {
            if (trim((string) ($row[$col] ?? '')) !== $qtyStr) {
                $row[$col] = $qtyStr;
                $qtyChanges++;
            }
        }
    }
    fputcsv($out, $row);
}

fclose($fh);
fclose($out);

echo "Read {$rows} rows; updated {$priceChanges} price cell(s), {$qtyChanges} quantity cell(s).\n";
echo "Wrote {$outPath}\n";
echo "Import in Square with Modify Item Library (not Replace).\n";