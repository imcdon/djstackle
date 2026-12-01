<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/config.php';

use Webstar\Shop\Helpers;

$page_title = "Shipping & Returns | DJ's Tackle";
$page_description = "USPS shipping, local pickup, and free refunds or replacements for defective or non-performing DJ's Tackle products.";
$canonical_path = '/shipping-returns/';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Shipping &amp; returns</h1></div></section>
<section class="section" style="padding-top:0"><div class="container prose">
  <h2>Shipping</h2>
  <ul>
    <li>USPS Ground Advantage — flat rate <?= Helpers::e(Helpers::money($shopConfig->shippingFlatCents)) ?></li>
    <li>Local pickup in Sterling Heights, MI (select at checkout)</li>
  </ul>
  <p>After you pay, Square emails your receipt. We fulfill orders (pack, ship, or schedule pickup) in the <strong>Square Dashboard</strong>.</p>
  <h2>Returns</h2>
  <p>If an item has a defect or does not perform as intended, DJ's Tackle will <strong>refund</strong>, <strong>replace</strong>, or accept a return at <strong>no charge</strong>.</p>
  <ul>
    <li>Refund through Square (same payment method used at checkout)</li>
    <li>Replacement shipped after we confirm the issue</li>
    <li>Return shipping covered by us when we ask you to send the item back</li>
  </ul>
  <p>Contact us at <?= Helpers::e($email) ?> or <?= Helpers::e($phone) ?> with your Square receipt (or order details) and a brief description of the problem. Photos help when you have them. We process refunds in Square and fulfill replacements from the <strong>Square Dashboard</strong>.</p>
  <h2>Chip-Free Jig replacement</h2>
  <p>DJ's Tackle is the home of the Chip-Free Jig. Our hand-painting technique is built to resist chipping. If paint <strong>chips under normal use</strong>, we will <strong>replace</strong> the jig at no charge. Wear from <strong>clear, extreme heavy use</strong> is not covered. Reach out with your receipt and photos when you can.</p>
  <h2>Sales tax</h2>
  <p>Michigan sales tax (6%) is applied by Square on eligible orders.</p>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
