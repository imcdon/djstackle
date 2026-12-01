<?php

declare(strict_types=1);

use Webstar\Shop\Helpers;

/** @var string $chip_free_jig_slug */
$heroJigHref = url('product/?slug=' . rawurlencode($chip_free_jig_slug ?? 'chip-free-walleye-jigs-2-pack'));
?>
<section class="hero-brand" aria-label="DJ's Tackle">
  <div class="hero-brand__media" aria-hidden="true">
    <img
      src="<?= Helpers::e(url('assets/img/hero-home.jpg')) ?>"
      alt=""
      width="1024"
      height="682"
      fetchpriority="high"
      decoding="async"
    >
  </div>
  <div class="hero-brand__shade" aria-hidden="true"></div>
  <div class="container hero-brand__inner">
    <img
      class="hero-brand__logo"
      src="<?= Helpers::e(url('assets/img/logo-full.png')) ?>"
      alt="DJ's Tackle — Gettin' Jiggy With It"
      width="220"
      height="224"
    >
    <h1 class="hero-brand__title">Home of the Chip-Free Jig</h1>
    <p class="hero-brand__lead">Hand-painted walleye jigs from our Sterling Heights workshop — chip-resistant paint for the D, St. Clair, and Erie.</p>
    <div class="hero-brand__actions">
      <a class="btn btn-primary" href="<?= Helpers::e($heroJigHref) ?>">Shop Chip-Free Jigs</a>
      <a class="btn btn-secondary" href="<?= Helpers::e(url('contact/')) ?>">Contact form</a>
      <a class="btn btn-secondary" href="<?= Helpers::e($phone_href) ?>">Call us</a>
    </div>
  </div>
</section>
