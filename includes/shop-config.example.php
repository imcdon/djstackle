<?php

declare(strict_types=1);

/**
 * Copy to shop-config.php and fill in Square sandbox (or production) credentials.
 * shop-config.php is gitignored — never commit real tokens.
 *
 * Square Developer Dashboard → Applications → Credentials:
 *   - Application ID → square_application_id (Web Payments SDK)
 *   - Access token → square_token
 *   - Sandbox vs Production → square_environment
 * Locations tab → square_location_id
 * Webhooks → signature key + notification URL
 *
 * With token left as REPLACE_ME, the shop runs in demo mode:
 *   - Catalog loads from seed/catalog.php via bin/seed-local.php
 *   - Checkout creates a local demo order (no Square charge)
 */

$root = dirname(__DIR__);

return [
    'site_name' => "DJ's Tackle",
    // Local dev URL; on djstackle.com set to https://djstackle.com (config.php also aligns this from $site_url).
    'site_url' => 'http://localhost/webstar-business-solutions/clients/djstackle',
    'site_email' => 'djstackle20@gmail.com', // public NAP / customer-facing
    'owner_email' => 'djstackle20@gmail.com', // primary To for owner alerts
    // Extra inboxes CC'd on contact, dealer, and new-order owner notifications
    'owner_email_cc' => [
        'dawn.campbell@team-rehab.com',
        'jcampbell2806@gmail.com',
        'ian@webstarbusinessservices.com',
    ],
    'support_phone' => '(810) 627-9974',

    'sqlite_path' => $root . '/data/shop.sqlite',

    // Square
    // Credentials → Sandbox tab → Application ID (must start with sandbox-sq0idb- while environment=sandbox)
    'square_application_id' => 'REPLACE_ME',
    'square_token' => 'REPLACE_ME',
    'square_environment' => 'sandbox', // sandbox | production
    'square_location_id' => 'REPLACE_ME',
    'square_webhook_signature_key' => 'REPLACE_ME',
    'square_webhook_notification_url' => 'https://djstackle.com/square-webhook.php',
    'square_tax_name' => 'Michigan Sales Tax', // must match Catalog tax name (seed creates this)

    // Square eGift cards hosted purchase page (Dashboard → Gift Cards). Optional.
    'gift_card_purchase_url' => '',

    // Shipping (cents)
    'shipping_flat_cents' => 1100,
    'shipping_free_over_cents' => 0, // 0 = no free-shipping threshold
    'pickup_enabled' => true,
    'pickup_label' => 'Local pickup — Sterling Heights, MI',

    // Mail — leave smtp null to log emails to data/mail.log
    'mail_from' => 'noreply@djstackle.com',
    'mail_from_name' => "DJ's Tackle",
    'smtp' => null,
    // 'smtp' => [
    //     'host' => 'smtp.example.com',
    //     'port' => 587,
    //     'user' => '',
    //     'pass' => '',
    //     'secure' => 'tls',
    // ],

    // Admin password: change-me — generate with: php -r "echo password_hash('yourpass', PASSWORD_DEFAULT);"
    'admin_password_hash' => '$2y$10$CBElXXaApao1HDCAATr6f.kz2qhVezOI3uVg1pewEFN08e/xR7lBq',

    // Signed packing slip / invoice links in order emails (random string; php bin/generate-order-print-secret.php)
    'order_print_hmac_secret' => 'REPLACE_ME',

    // Google Authenticator secret (base32). Empty = 2FA off. php bin/setup-admin-2fa.php
    'admin_totp_secret' => '',

    'low_stock_threshold' => 5,
    'currency' => 'USD',
    'timezone' => 'America/Detroit',

    // Forced demo even with a token (optional)
    'demo_mode' => false,

    // Product slugs that require a freeform line note (e.g. River Ready color selections)
    'line_note_required_slugs' => ['river-ready-box'],
];
