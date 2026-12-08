<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/config.php';
require dirname(__DIR__) . '/includes/admin-auth.php';

use Webstar\Shop\OrderPrint;
use Webstar\Shop\Orders;

adminRequireAuth();

$oid = trim((string) ($_GET['oid'] ?? ''));
$type = trim((string) ($_GET['type'] ?? ''));

if ($oid === '' || !OrderPrint::isValidType($type)) {
    http_response_code(400);
    exit('Bad request');
}

$order = Orders::make($shopConfig)->getById($oid);
if (!$order) {
    http_response_code(404);
    exit('Order not found');
}

$printType = $type;
$address_line = trim(($address['city'] ?? '') . ', ' . ($address['region'] ?? 'MI') . ' ' . ($address['postal_code'] ?? ''));
require dirname(__DIR__) . '/includes/partials/order-print-document.php';