<?php

declare(strict_types=1);

require_once __DIR__ . '/paths.php';
require_once __DIR__ . '/staging-gate.php';

$site_name = "DJ's Tackle";
$site_domain = 'djstackle.com';
$site_url = 'https://djstackle.com';
$site_tagline = 'Home of the Chip-Free Jig — plus River Ready boxes, Arctic Spinners, hooks, and plastics';
$site_description = "DJ's Tackle is the home of the Chip-Free Jig — hand-painted walleye jig heads from Sterling Heights, MI. River Ready boxes, stinger hooks, bottom bouncers, and Arctic Spinners.";
$company_name = "DJ's Tackle LLC";

$powered_by_label = 'Webstar Business Services';
$powered_by_url = 'https://www.webstarbusinessservices.com/';

/** Flagship product slug after Square rename (legacy: walleye-jigs-2-pack). */
$chip_free_jig_slug = 'chip-free-walleye-jigs-2-pack';
$chip_free_jig_slug_legacy = 'walleye-jigs-2-pack';

$phone = '(810) 627-9974';
$phone_href = 'tel:+18106279974';
$email = 'djstackle20@gmail.com';
$email_href = 'mailto:djstackle20@gmail.com';
$contact_form_to = 'djstackle20@gmail.com';
$mail_from = 'noreply@djstackle.com';

$address = [
    'line1' => '',
    'city' => 'Sterling Heights',
    'region' => 'MI',
    'postal_code' => '48313',
    'country' => 'US',
    'note' => 'Online store · Local pickup available',
];

$hours = [
    ['day' => 'Online', 'hours' => 'Open 24/7'],
    ['day' => 'Pickup', 'hours' => 'By appointment — Sterling Heights, MI'],
];

$social = [
    'facebook' => 'https://www.facebook.com/profile.php?id=100091350194809&sk=reviews',
    'instagram' => '',
];

/** Public review profiles — update URLs from Google Business Profile / Yelp dashboard. */
$review_profiles = [
    'google' => [
        'label' => 'Google reviews',
        'url' => 'https://www.google.com/maps/search/?api=1&query=DJ%27s+Tackle+LLC+Sterling+Heights+MI+48313',
    ],
    'yelp' => [
        'label' => 'Yelp',
        'url' => 'https://www.yelp.com/search?find_desc=DJ%27s+Tackle&find_loc=Sterling+Heights%2C+MI',
    ],
    'facebook' => [
        'label' => 'Facebook',
        'url' => 'https://www.facebook.com/profile.php?id=100091350194809&sk=reviews',
    ],
];

$ga4_measurement_id = '';
$gtm_container_id = 'GTM-P22ZTGTT';

$nav_links = [
    'Shop' => '/shop/',
    'Gift Cards' => '/gift-cards/',
    'About' => '/about/',
    'Dealerships' => '/dealerships/',
    'FAQ' => '/faq/',
    'Contact' => '/contact/',
];

$footer_links = [
    'Shipping & Returns' => '/shipping-returns/',
    'Account' => '/account/',
    'Wishlist' => '/wishlist/',
    'Privacy' => '/privacy/',
    'Terms' => '/terms/',
];

/** Retailers that carry DJ's Tackle — name + address; url opens store site / Maps / show page */
$retail_stores = [
    [
        'name' => "Jay's Marine Hardware",
        'location' => '207 Water St, Port Huron, MI 48060',
        'url' => 'https://www.jaysmarine.com/',
    ],
    [
        'name' => "Moe's Bait Shop",
        'location' => '14712 E Jefferson Ave, Detroit, MI 48215',
        'url' => 'https://www.facebook.com/MoesBaitShop',
    ],
    [
        'name' => 'Lakes Area Bait Shop',
        'location' => '2600 Benstein Rd, Wolverine Lake, MI 48390',
        'url' => 'https://www.lakesareabaitshop.com/',
    ],
    [
        'name' => "Wellman's Party & Bait",
        'location' => '910 S State St, Oscoda, MI 48750',
        'url' => 'https://www.facebook.com/wellmansparty',
    ],
    [
        'name' => 'Mid Ohio Sporting Goods',
        'location' => '8447 Township Rd 652, Millersburg, OH 44654',
        'url' => 'https://www.google.com/maps/search/?api=1&query=Mid+Ohio+Sporting+Goods+8447+Township+Rd+652+Millersburg+OH+44654',
    ],
    [
        'name' => 'Ultimate Fishing Show – Detroit',
        'location' => 'Vibe Credit Union Showplace, 46100 Grand River Ave, Novi, MI 48347',
        'url' => 'https://showspan.com/ufd/',
    ],
];

$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
if (str_contains($host, 'localhost') || str_contains($host, '127.0.0.1')) {
    global $base_path;
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $site_url = $scheme . '://' . $host . ($base_path ?? '');
}

$shop_config_file = __DIR__ . '/shop-config.php';
if (!is_file($shop_config_file)) {
    $shop_config_file = __DIR__ . '/shop-config.example.php';
}
$shop_config_path = $shop_config_file;
$shop_config = require $shop_config_file;
if (is_array($shop_config)) {
    $shop_config['site_url'] = rtrim($site_url, '/');
}

$shopConfig = require dirname(__DIR__) . '/shared/shop/bootstrap.php';

if (!class_exists('Helpers', false)) {
    class_alias(\Webstar\Shop\Helpers::class, 'Helpers');
}

$shopCatalog = \Webstar\Shop\Catalog::make($shopConfig);
$shopCart = \Webstar\Shop\Cart::make($shopConfig);
$shopAccounts = \Webstar\Shop\Accounts::make($shopConfig);
$shopWishlist = \Webstar\Shop\Wishlist::make($shopConfig);
$shopAccount = $shopAccounts->current();
$cart_count = $shopCart->count();

if (!function_exists('product_image_url')) {
    /**
     * @param array<string,mixed> $product
     * @param array<string,mixed>|null $variation
     */
    function product_image_url(array $product, ?array $variation = null): string
    {
        $root = dirname(__DIR__);
        $candidates = [
            $variation['local_image'] ?? null,
            $variation['image_url'] ?? null,
            $product['local_image'] ?? null,
            $product['image_url'] ?? null,
        ];
        foreach ($candidates as $candidate) {
            $path = is_string($candidate) ? trim($candidate) : '';
            if ($path === '') {
                continue;
            }
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }
            if (is_file($root . '/' . ltrim(str_replace('\\', '/', $path), '/'))) {
                return url($path);
            }
        }
        return url('assets/img/placeholder.svg');
    }
}
