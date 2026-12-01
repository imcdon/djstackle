<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/config.php';

use Webstar\Shop\Helpers;

$faqs = [
    [
        'q' => 'What is a Chip-Free Jig?',
        'a' => "DJ's Tackle Chip-Free Jigs are hand-painted walleye jig heads from our Sterling Heights workshop. Our painting technique is designed so the paint resists chipping on the Detroit River, St. Clair, and Erie.",
    ],
    [
        'q' => 'What if my jig chips?',
        'a' => 'If paint chips under normal use, DJ\'s Tackle will replace the jig. Clear extreme heavy use is not covered. Contact us with your Square receipt and a brief description — photos help.',
    ],
    [
        'q' => 'How are Chip-Free Jigs painted?',
        'a' => 'Each jig is hand-painted in our Sterling Heights shop using a technique built for durability on Great Lakes walleye water. That process is why we call them Chip-Free Jigs.',
    ],
    ['q' => 'Do you offer local pickup?', 'a' => 'Yes. Choose local pickup at checkout (Sterling Heights, MI) and we will confirm arrangements by phone or email.'],
    ['q' => 'How is shipping calculated?', 'a' => 'We ship USPS Ground Advantage at a flat rate. Local pickup in Sterling Heights, MI is available at checkout.'],
    ['q' => 'Can I get custom colors?', 'a' => 'Absolutely. Contact us with what you need and we will work with you.'],
    ['q' => 'Where do your plastics come from?', 'a' => 'Some colors are sourced locally from Rip Dip Fishing.'],
    ['q' => 'What payment methods do you accept?', 'a' => 'Checkout is powered by Square — cards, Apple Pay, Google Pay, and Cash App Pay where available. Coupons apply on the Square checkout page.'],
    ['q' => 'How do I track my order?', 'a' => 'Square emails your receipt after checkout. Shipping and pickup are fulfilled through Square — contact us with that receipt if you need help.'],
    ['q' => 'How do gift cards work?', 'a' => 'Purchase a Square eGift card from our Gift Cards page. Redeem it during Square checkout.'],
];

$page_title = "FAQ | Chip-Free Jigs | DJ's Tackle";
$page_description = "Chip-Free Jig FAQ — painting technique, replacement policy, shipping, pickup, and custom colors from DJ's Tackle in Sterling Heights, MI.";
$canonical_path = '/faq/';
$json_ld = [[
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(fn ($f) => [
        '@type' => 'Question',
        'name' => $f['q'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
    ], $faqs),
]];
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>FAQ</h1></div></section>
<section class="section" style="padding-top:0"><div class="container prose">
  <?php foreach ($faqs as $f): ?>
    <h2><?= Helpers::e($f['q']) ?></h2>
    <p><?= Helpers::e($f['a']) ?></p>
  <?php endforeach; ?>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
