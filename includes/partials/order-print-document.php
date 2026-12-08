<?php

declare(strict_types=1);

use Webstar\Shop\OrderPrintRenderer;

/**
 * Print layout for packing slip or invoice.
 *
 * @var \Webstar\Shop\Config $shopConfig
 * @var array<string,mixed> $order
 * @var string $printType packing|invoice
 * @var string $company_name
 * @var string $address_line
 * @var string $phone
 * @var string $email
 */

echo OrderPrintRenderer::html($shopConfig, $order, $printType, [
    'company_name' => $company_name ?? ($site_name ?? $shopConfig->siteName),
    'address_line' => $address_line ?? '',
    'phone' => $phone ?? $shopConfig->supportPhone,
    'email' => $email ?? $shopConfig->siteEmail,
    'css_href' => url('assets/css/order-print.css'),
    'auto_print' => $printType === 'packing',
    'show_toolbar' => true,
]);
