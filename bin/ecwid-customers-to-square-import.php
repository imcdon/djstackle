<?php

declare(strict_types=1);

/**
 * Convert an Ecwid customer export CSV to Square Customer Directory import CSV.
 *
 * Usage:
 *   php bin/ecwid-customers-to-square-import.php "C:\path\customers_export.csv" ["C:\path\output.csv"]
 */

$inPath = $argv[1] ?? '';
$outPath = $argv[2] ?? '';

if ($inPath === '' || !is_file($inPath)) {
    fwrite(STDERR, "Usage: php ecwid-customers-to-square-import.php <ecwid-customers.csv> [output.csv]\n");
    exit(1);
}

if ($outPath === '') {
    $outPath = preg_replace('/\.csv$/i', '', $inPath) . '-square-import.csv';
}

$headerOut = [
    'First Name',
    'Last Name',
    'Company Name',
    'Email Address',
    'Phone Number',
    'Street Address 1',
    'Street Address 2',
    'City',
    'State',
    'Postal Code',
    'Reference ID',
    'Birthday',
    'Email Subscription Status',
];

function cell(array $row, array $idx, string $key): string
{
    if (!isset($idx[$key])) {
        return '';
    }
    $i = $idx[$key];
    if (!isset($row[$i])) {
        return '';
    }

    return trim((string) $row[$i]);
}

function normalizeSpaces(string $s): string
{
    return trim(preg_replace('/\s+/u', ' ', $s) ?? '');
}

/**
 * @return array{0: string, 1: string}
 */
function splitName(string $full): array
{
    $full = normalizeSpaces($full);
    if ($full === '') {
        return ['', ''];
    }
    $pos = strpos($full, ' ');
    if ($pos === false) {
        return [$full, ''];
    }

    return [substr($full, 0, $pos), trim(substr($full, $pos + 1))];
}

function normalizePhone(string $phone): string
{
    $phone = trim($phone);
    if ($phone === '') {
        return '';
    }
    if ($phone[0] === ' ') {
        $phone = ltrim($phone);
    }
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) === 10) {
        return '+1' . $digits;
    }
    if (strlen($digits) === 11 && $digits[0] === '1') {
        return '+' . $digits;
    }
    if (str_starts_with($phone, '+')) {
        return '+' . $digits;
    }

    return $phone;
}

function emailSubscriptionStatus(string $raw): string
{
    $raw = strtolower(trim($raw));
    if ($raw === 'true') {
        return 'Subscribed';
    }
    if ($raw === 'false') {
        return 'Unsubscribed';
    }

    return 'Unknown';
}

$fh = fopen($inPath, 'rb');
if ($fh === false) {
    fwrite(STDERR, "Could not read: {$inPath}\n");
    exit(1);
}

$headerIn = fgetcsv($fh);
if ($headerIn === false) {
    fwrite(STDERR, "Empty or invalid CSV.\n");
    exit(1);
}

$idx = [];
foreach ($headerIn as $i => $col) {
    $idx[$col] = $i;
}

$out = fopen($outPath, 'wb');
if ($out === false) {
    fwrite(STDERR, "Could not write: {$outPath}\n");
    exit(1);
}

fputcsv($out, $headerOut);

$count = 0;
while (($row = fgetcsv($fh)) !== false) {
    if ($row === [null] || $row === [] || (count($row) === 1 && trim((string) ($row[0] ?? '')) === '')) {
        continue;
    }

    $email = cell($row, $idx, 'customer_primary_email');
    if ($email === '') {
        continue;
    }

    $fullName = cell($row, $idx, 'customer_full_name');
    if ($fullName === '') {
        $fullName = cell($row, $idx, 'customer_shipping_address_recipient_full_name_1');
    }
    if ($fullName === '') {
        $fullName = cell($row, $idx, 'customer_billing_person_full_name');
    }
    [$first, $last] = splitName($fullName);

    $phone = cell($row, $idx, 'customer_primary_phone_number');
    if ($phone === '') {
        $phone = cell($row, $idx, 'customer_billing_person_phone');
    }
    $phone = normalizePhone($phone);

    $street1 = cell($row, $idx, 'customer_shipping_address_street_1');
    $city = cell($row, $idx, 'customer_shipping_address_city_1');
    $state = cell($row, $idx, 'customer_shipping_address_state_or_province_code_1');
    $postal = cell($row, $idx, 'customer_shipping_address_postal_code_1');

    if ($street1 === '' && $city === '') {
        $street1 = cell($row, $idx, 'customer_billing_person_street');
        $city = cell($row, $idx, 'customer_billing_person_city');
        $state = cell($row, $idx, 'customer_billing_person_state_or_province_code');
        $postal = cell($row, $idx, 'customer_billing_person_postal_code');
        if ($phone === '') {
            $phone = normalizePhone(cell($row, $idx, 'customer_billing_person_phone'));
        }
    }

    $marketing = emailSubscriptionStatus(cell($row, $idx, 'customer_is_accepted_marketing_communication'));
    $refId = cell($row, $idx, 'customer_internal_id');

    fputcsv($out, [
        $first,
        $last,
        '',
        $email,
        $phone,
        $street1,
        '',
        $city,
        $state,
        $postal,
        $refId,
        '',
        $marketing,
    ]);
    $count++;
}

fclose($fh);
fclose($out);

fwrite(STDOUT, "Wrote {$count} customers to {$outPath}\n");