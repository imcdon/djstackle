<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/review-helpers.php';

/** @var list<array<string, mixed>> $reviews */
$reviews = $reviews ?? [];
if ($reviews === []) {
    return;
}
?>
<div class="home-reviews-marquee" data-home-reviews-marquee tabindex="0" aria-label="Customer reviews">
  <div class="home-reviews-track">
    <div class="home-reviews-set">
      <?php foreach ($reviews as $review): ?>
        <?php
          $show_product = true;
          require __DIR__ . '/review-card.php';
        ?>
      <?php endforeach; ?>
    </div>
    <div class="home-reviews-set" aria-hidden="true">
      <?php foreach ($reviews as $review): ?>
        <?php
          $show_product = true;
          require __DIR__ . '/review-card.php';
        ?>
      <?php endforeach; ?>
    </div>
  </div>
</div>
