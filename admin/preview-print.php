<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/config.php';
require dirname(__DIR__) . '/includes/preview-order-fixture.php';

use Webstar\Shop\OrderPrint;

$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$isLocal = str_contains($host, 'localhost') || str_contains($host, '127.0.0.1');
if (!$isLocal) {
    require dirname(__DIR__) . '/includes/admin-auth.php';
    adminRequireAuth();
}

$type = trim((string) ($_GET['type'] ?? ''));
if (!OrderPrint::isValidType($type)) {
    http_response_code(400);
    exit('Bad request');
}

$order = preview_order_fixture();
$printType = $type;
$address_line = trim(($address['city'] ?? '') . ', ' . ($address['region'] ?? 'MI') . ' ' . ($address['postal_code'] ?? ''));
require dirname(__DIR__) . '/includes/partials/order-print-document.php';