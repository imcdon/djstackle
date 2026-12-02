<?php

declare(strict_types=1);

/**
 * Home / product review display helpers (site seed + Facebook seed).
 */

/**
 * @return array<string, list<string>>
 */
function review_catalog_slugs(): array
{
    return [
        'walleye-jigs' => ['chip-free-walleye-jigs-2-pack', 'walleye-jigs-2-pack', 'walleye-jigs'],
        'river-ready-box' => ['river-ready-box'],
        'bottom-bouncers' => ['bottom-bouncers'],
        'stinger-hooks' => ['stinger-hooks'],
        'arctic-spinners' => ['arctic-spinners'],
        'crawler-harness' => ['crawler-harness-colorado-blade', 'crawler-harness'],
    ];
}

function review_catalog_key_from_slug(string $slug): ?string
{
    $slug = strtolower(trim($slug));
    if ($slug === '') {
        return null;
    }
    foreach (review_catalog_slugs() as $key => $slugs) {
        if (in_array($slug, $slugs, true)) {
            return $key;
        }
    }
    if (str_contains($slug, 'walleye-jig') || str_contains($slug, 'chip-free')) {
        return 'walleye-jigs';
    }
    if (str_contains($slug, 'river-ready')) {
        return 'river-ready-box';
    }
    if (str_contains($slug, 'bottom-bouncer')) {
        return 'bottom-bouncers';
    }
    if (str_contains($slug, 'stinger')) {
        return 'stinger-hooks';
    }

    return null;
}

function review_author_short(string $name): string
{
    $name = trim(preg_replace('/\s+/', ' ', $name) ?? $name);
    if ($name === '') {
        return 'Customer';
    }
    $parts = explode(' ', $name);
    if (count($parts) === 1) {
        return $parts[0];
    }
    $first = $parts[0];
    $last = $parts[count($parts) - 1];
    $initial = mb_strtoupper(mb_substr($last, 0, 1));
    if ($initial === '') {
        return $first;
    }

    return $first . ' ' . $initial . '.';
}

function review_format_date(string $datetime): string
{
    $datetime = trim($datetime);
    if ($datetime === '') {
        return '';
    }
    try {
        $dt = new DateTimeImmutable($datetime);
    } catch (Throwable) {
        return $datetime;
    }

    return $dt->format('F j, Y');
}

/**
 * @param list<array<string, mixed>> $siteRows
 * @param array<string, array{slug?: string, name?: string}> $productMetaByKey
 * @return list<array<string, mixed>>
 */
function reviews_normalize_site(array $siteRows, array $productMetaByKey = []): array
{
    $out = [];
    foreach ($siteRows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $catalogKey = (string) ($row['catalog_key'] ?? '');
        $meta = $productMetaByKey[$catalogKey] ?? [];
        $productLabel = (string) ($row['product_label'] ?? ($meta['name'] ?? ''));
        $productSlug = (string) ($meta['slug'] ?? '');
        $published = (string) ($row['published_at'] ?? '');
        $out[] = [
            'row_id' => (string) ($row['row_id'] ?? ''),
            'source' => 'shop',
            'author_name' => (string) ($row['author_name'] ?? 'Customer'),
            'body' => trim((string) ($row['body'] ?? '')),
            'rating' => max(1, min(5, (int) ($row['rating'] ?? 5))),
            'review_date' => $published,
            'sort_at' => $published,
            'catalog_key' => $catalogKey,
            'product_name' => $productLabel,
            'product_slug' => $productSlug,
            'external_url' => '',
            'show_product' => true,
        ];
    }

    return $out;
}

/**
 * @param list<array<string, mixed>> $fbRows
 * @return list<array<string, mixed>>
 */
function reviews_normalize_facebook(array $fbRows): array
{
    $out = [];
    foreach ($fbRows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $published = (string) ($row['published_at'] ?? '');
        $keys = $row['catalog_keys'] ?? [];
        if (!is_array($keys)) {
            $keys = [];
        }
        $out[] = [
            'row_id' => (string) ($row['row_id'] ?? ''),
            'source' => 'facebook',
            'author_name' => (string) ($row['author_name'] ?? 'Customer'),
            'body' => trim((string) ($row['body'] ?? '')),
            'rating' => max(1, min(5, (int) ($row['rating'] ?? 5))),
            'review_date' => $published,
            'sort_at' => $published,
            'catalog_key' => '',
            'catalog_keys' => array_values(array_filter(array_map('strval', $keys))),
            'product_name' => '',
            'product_slug' => '',
            'external_url' => trim((string) ($row['post_url'] ?? '')),
            'show_product' => false,
        ];
    }

    return $out;
}

/**
 * @param list<array<string, mixed>> $sqliteRows
 * @return list<array<string, mixed>>
 */
function reviews_normalize_sqlite(array $sqliteRows): array
{
    $out = [];
    foreach ($sqliteRows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $created = (string) ($row['created_at'] ?? '');
        $body = trim((string) ($row['body'] ?? ''));
        if (preg_match('/^\[seed:[^\]]+\]$/', $body) || preg_match('/^\[seed-empty-\d+\]$/', $body)) {
            $body = '';
        }
        $out[] = [
            'row_id' => 'sqlite-' . (string) ($row['id'] ?? uniqid('', true)),
            'source' => 'shop',
            'author_name' => (string) ($row['author_name'] ?? 'Customer'),
            'body' => $body,
            'rating' => max(1, min(5, (int) ($row['rating'] ?? 5))),
            'review_date' => $created,
            'sort_at' => $created,
            'catalog_key' => '',
            'product_name' => '',
            'product_slug' => '',
            'external_url' => '',
            'show_product' => false,
        ];
    }

    return $out;
}

/**
 * Round-robin shop/facebook then de-cluster same author adjacency.
 *
 * @param list<array<string, mixed>> $shop
 * @param list<array<string, mixed>> $facebook
 * @return list<array<string, mixed>>
 */
function reviews_merge_mixed(array $shop, array $facebook, string $seed = 'djstackle-home-reviews-v1'): array
{
    $shop = reviews_stable_shuffle($shop, $seed . '-shop');
    $facebook = reviews_stable_shuffle($facebook, $seed . '-facebook');

    $merged = [];
    $i = 0;
    $j = 0;
    $preferShop = true;
    while ($i < count($shop) || $j < count($facebook)) {
        if ($preferShop && $i < count($shop)) {
            $merged[] = $shop[$i++];
        } elseif ($j < count($facebook)) {
            $merged[] = $facebook[$j++];
        } elseif ($i < count($shop)) {
            $merged[] = $shop[$i++];
        }
        $preferShop = !$preferShop;
    }

    return reviews_decluster_authors($merged);
}

/**
 * @param list<array<string, mixed>> $items
 * @return list<array<string, mixed>>
 */
function reviews_stable_shuffle(array $items, string $seed): array
{
    if (count($items) < 2) {
        return $items;
    }
    $indexed = [];
    foreach ($items as $idx => $item) {
        $key = hash('sha256', $seed . '|' . (string) ($item['row_id'] ?? $idx));
        $indexed[] = [$key, $item];
    }
    usort($indexed, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

    return array_map(static fn (array $pair) => $pair[1], $indexed);
}

/**
 * @param list<array<string, mixed>> $items
 * @return list<array<string, mixed>>
 */
function reviews_decluster_authors(array $items): array
{
    $n = count($items);
    if ($n < 3) {
        return $items;
    }
    for ($pass = 0; $pass < $n; $pass++) {
        $swapped = false;
        for ($i = 0; $i < $n - 1; $i++) {
            $a = (string) ($items[$i]['author_name'] ?? '');
            $b = (string) ($items[$i + 1]['author_name'] ?? '');
            if ($a === '' || strcasecmp($a, $b) !== 0) {
                continue;
            }
            for ($k = $i + 2; $k < $n; $k++) {
                $c = (string) ($items[$k]['author_name'] ?? '');
                if (strcasecmp($a, $c) !== 0) {
                    $tmp = $items[$i + 1];
                    $items[$i + 1] = $items[$k];
                    $items[$k] = $tmp;
                    $swapped = true;
                    break;
                }
            }
        }
        if (!$swapped) {
            break;
        }
    }

    return $items;
}

/**
 * @param list<array<string, mixed>> $items
 * @return list<array<string, mixed>>
 */
function reviews_sort_by_date_desc(array $items): array
{
    usort($items, static function (array $a, array $b): int {
        return strcmp((string) ($b['sort_at'] ?? ''), (string) ($a['sort_at'] ?? ''));
    });

    return $items;
}

/**
 * Longest review text first; empty bodies last. Date desc as tie-break.
 *
 * @param list<array<string, mixed>> $items
 * @return list<array<string, mixed>>
 */
function reviews_sort_by_body_length_desc(array $items): array
{
    usort($items, static function (array $a, array $b): int {
        $lenA = mb_strlen(trim((string) ($a['body'] ?? '')));
        $lenB = mb_strlen(trim((string) ($b['body'] ?? '')));
        if ($lenA !== $lenB) {
            return $lenB <=> $lenA;
        }

        return strcmp((string) ($b['sort_at'] ?? ''), (string) ($a['sort_at'] ?? ''));
    });

    return $items;
}

/**
 * @param PDO $db
 * @return array<string, array{slug: string, name: string, id: string}>
 */
function review_product_meta_by_catalog_key(PDO $db): array
{
    $meta = [];
    foreach (review_catalog_slugs() as $key => $slugs) {
        foreach ($slugs as $slug) {
            $stmt = $db->prepare('SELECT id, slug, name FROM products WHERE slug = ? LIMIT 1');
            $stmt->execute([$slug]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($row)) {
                $meta[$key] = [
                    'id' => (string) $row['id'],
                    'slug' => (string) $row['slug'],
                    'name' => (string) $row['name'],
                ];
                break;
            }
        }
        if (!isset($meta[$key])) {
            foreach ($slugs as $slug) {
                // leave empty; seed product_label still used
            }
        }
    }

    return $meta;
}
