<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/config.php';

use Webstar\Shop\OrderPrint;
use Webstar\Shop\Orders;

$oid = trim((string) ($_GET['oid'] ?? ''));
$type = trim((string) ($_GET['type'] ?? ''));
$token = trim((string) ($_GET['token'] ?? ''));

if ($oid === '' || !OrderPrint::isValidType($type)) {
    http_response_code(400);
    exit('Bad request');
}

try {
    if (!OrderPrint::verify($shopConfig, $oid, $type, $token)) {
        http_response_code(403);
        exit('Invalid or expired link');
    }
} catch (\Throwable) {
    http_response_code(503);
    exit('Print links are not configured');
}

$order = Orders::make($shopConfig)->getById($oid);
if (!$order) {
    http_response_code(404);
    exit('Order not found');
}

$printType = $type;
$address_line = trim(($address['city'] ?? '') . ', ' . ($address['region'] ?? 'MI') . ' ' . ($address['postal_code'] ?? ''));
require dirname(__DIR__) . '/includes/partials/order-print-document.php';