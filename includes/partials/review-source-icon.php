<?php

declare(strict_types=1);

use Webstar\Shop\Helpers;

/** @var string $source */
$source = (string) ($source ?? 'shop');
/** @var string $external_url */
$external_url = trim((string) ($external_url ?? ''));
/** @var string $product_slug */
$product_slug = trim((string) ($product_slug ?? ''));
/** @var array<string, array{label?: string, url?: string}> $review_profiles */
$facebookPageUrl = trim((string) (($review_profiles['facebook']['url'] ?? '') ?: ''));

$href = '';
$label = 'Store review';
if ($source === 'facebook') {
    $label = 'Facebook review';
    $href = $external_url !== '' ? $external_url : $facebookPageUrl;
} elseif ($source === 'google') {
    $label = 'Google review';
    $href = $external_url !== '' ? $external_url : trim((string) ($review_profiles['google']['url'] ?? ''));
} elseif ($source === 'yelp') {
    $label = 'Yelp review';
    $href = $external_url !== '' ? $external_url : trim((string) ($review_profiles['yelp']['url'] ?? ''));
} elseif ($product_slug !== '') {
    $href = url('product/?slug=' . rawurlencode($product_slug));
    $label = 'DJ\'s Tackle review';
}

$inner = '';
if ($source === 'facebook') {
    $inner = '<svg class="review-source-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M14 8.2h2.4V5H14c-2.2 0-3.6 1.4-3.6 3.7V11H8v3.2h2.4V22h3.3v-7.8H16.4L17 11h-3.3V8.9c0-.5.2-.7.7-.7z"/></svg>';
} elseif ($source === 'google') {
    $inner = '<svg class="review-source-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2C8.1 2 5 5.1 5 9c0 5.2 7 13 7 13s7-7.8 7-13c0-3.9-3.1-7-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>';
} elseif ($source === 'yelp') {
    $inner = '<svg class="review-source-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12.2 11.3 9 3.8c-.3-.7.3-1.4 1-1.1l7.3 3.1c.7.3.7 1.3 0 1.6l-5.1 3.9zm1.2 1.7 5.4-3.5c.6-.4 1.4.1 1.3.9l-1.3 7.8c-.1.7-.9 1-1.4.5l-4-5.7zm-1.9.5-4.6 5.1c-.5.6-1.4.2-1.4-.5l.3-8c0-.7.8-1.1 1.4-.6l4.3 4zm.6 1.7 3.6 5.4c.4.6-.1 1.4-.8 1.3l-7.6-1.5c-.7-.1-1-.9-.5-1.4l5.3-3.8z"/></svg>';
} else {
    $logo = url('assets/img/favicon.png');
    $inner = '<img class="review-source-img" src="' . Helpers::e($logo) . '" alt="" width="18" height="18" loading="lazy" decoding="async">';
}
?>
<span class="review-source-icon" title="<?= Helpers::e($label) ?>">
<?php if ($href !== ''): ?>
  <a href="<?= Helpers::e($href) ?>"<?= str_starts_with($href, 'http') ? ' target="_blank" rel="noopener noreferrer"' : '' ?> aria-label="<?= Helpers::e($label) ?>">
    <?= $inner ?>
  </a>
<?php else: ?>
  <span aria-hidden="true"><?= $inner ?></span>
<?php endif; ?>
</span>
