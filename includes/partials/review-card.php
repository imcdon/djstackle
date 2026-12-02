<?php

declare(strict_types=1);

use Webstar\Shop\Helpers;

require_once dirname(__DIR__) . '/review-helpers.php';

/** @var array<string, mixed> $review */
$review = $review ?? [];
$showProduct = !empty($show_product) && !empty($review['show_product']);
$rating = max(1, min(5, (int) ($review['rating'] ?? 5)));
$authorShort = review_author_short((string) ($review['author_name'] ?? 'Customer'));
$body = trim((string) ($review['body'] ?? ''));
$dateLabel = review_format_date((string) ($review['review_date'] ?? ''));
$productName = (string) ($review['product_name'] ?? '');
$productSlug = (string) ($review['product_slug'] ?? '');
$source = (string) ($review['source'] ?? 'shop');
$externalUrl = (string) ($review['external_url'] ?? '');
?>
<article class="review-card<?= $showProduct ? ' review-card--home' : '' ?>">
  <?php
    $product_slug = $productSlug;
    $external_url = $externalUrl;
    require __DIR__ . '/review-source-icon.php';
  ?>
  <p class="review-card-author"><?= Helpers::e($authorShort) ?></p>
  <div class="stars review-stars" aria-label="<?= $rating ?> out of 5 stars"><?= str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) ?></div>
  <?php if ($body !== ''): ?>
    <p class="review-card-body"><?= Helpers::e($body) ?></p>
  <?php endif; ?>
  <p class="muted review-card-footer">
    <?php if ($dateLabel !== ''): ?>
      <span class="review-card-date"><?= Helpers::e($dateLabel) ?></span>
    <?php endif; ?>
    <?php if ($showProduct && $productName !== ''): ?>
      <?php if ($dateLabel !== ''): ?><span class="review-card-sep" aria-hidden="true"> · </span><?php endif; ?>
      <?php if ($productSlug !== ''): ?>
        <a class="review-card-product" href="<?= Helpers::e(url('product/?slug=' . rawurlencode($productSlug))) ?>"><?= Helpers::e($productName) ?></a>
      <?php else: ?>
        <span class="review-card-product"><?= Helpers::e($productName) ?></span>
      <?php endif; ?>
    <?php endif; ?>
  </p>
</article>
