<?php

declare(strict_types=1);

use Webstar\Shop\Helpers;

/** @var string $chip_free_jig_slug */
$chipFreeProductHref = url('product/?slug=' . rawurlencode($chip_free_jig_slug ?? 'chip-free-walleye-jigs-2-pack'));
$chipFreeCategoryHref = url('shop/?category=walleye-jigs');
$chipFreeFaqHref = url('faq/');
?>
<section class="section chip-free-story">
  <div class="container chip-free-story__inner prose">
    <h2>Home of the Chip-Free Jig</h2>
    <p>DJ's Tackle Chip-Free Jigs are hand-painted in our Sterling Heights workshop. Our painting technique is built to resist chipping on the Detroit River, St. Clair, and Erie — so your paint stays on the head where it belongs.</p>
    <p>If a jig chips under normal use, we will replace it. Wear from clear, extreme heavy use is not covered. See our <a href="<?= Helpers::e($chipFreeFaqHref) ?>">Chip-Free Jig FAQ</a> or <a href="<?= Helpers::e(url('shipping-returns/')) ?>">shipping &amp; returns</a> for details.</p>
    <div class="about-block-actions">
      <a class="btn btn-primary" href="<?= Helpers::e($chipFreeProductHref) ?>">Shop Chip-Free Walleye Jigs</a>
      <a class="btn btn-secondary" href="<?= Helpers::e($chipFreeCategoryHref) ?>">Browse walleye jigs</a>
    </div>
  </div>
</section>
