<?php

declare(strict_types=1);

/**
 * Sample paid order for email / print previews (not persisted).
 *
 * @return array<string,mixed>
 */
function preview_order_fixture(): array
{
    return [
        'id' => 'ord_preview_fixture',
        'order_number' => '8K2P9Y7Q6WZ4',
        'customer_reference' => '8K2P9Y7Q6WZ4',
        'payment_provider' => 'square',
        'email' => 'angler@example.com',
        'phone' => '+18105550100',
        'shipping_name' => 'Jamie Walters',
        'shipping_method' => 'flat',
        'shipping_address_json' => json_encode([
            'line1' => '123 Lake Shore Dr',
            'line2' => '',
            'city' => 'Sterling Heights',
            'state' => 'MI',
            'postal' => '48313',
            'country' => 'US',
        ]),
        'status' => 'completed',
        'subtotal_cents' => 9500,
        'shipping_cents' => 1100,
        'tax_cents' => 570,
        'discount_cents' => 0,
        'total_cents' => 11170,
        'created_at' => date('Y-m-d H:i:s'),
        'buyer_json' => json_encode([
            'email' => 'angler@example.com',
            'name' => 'Jamie Walters',
            'phone' => '+18105550100',
        ]),
        'items' => [
            [
                'name' => 'River Ready Box',
                'variation_name' => 'Large / Walleye',
                'quantity' => 1,
                'unit_price_cents' => 9500,
                'line_total_cents' => 9500,
                'line_note' => "Fire Tiger\nPurple Pearl\nChartreuse\nGlow White\nMotor Oil\nCraw Orange\nBluegill\nBlack",
            ],
            [
                'name' => 'Chip-Free Walleye Jigs (2 pack)',
                'variation_name' => '3/8 oz / Red & Black',
                'quantity' => 2,
                'unit_price_cents' => 0,
                'line_total_cents' => 0,
            ],
        ],
    ];
}