<?php

declare(strict_types=1);

use Webstar\Shop\Helpers;

/** @var array<string, array{label?: string, url?: string}> $review_profiles */
$review_profiles = $review_profiles ?? [];

$icons = [
    'google' => [
        'label' => (string) ($review_profiles['google']['label'] ?? 'Google reviews'),
        'url' => trim((string) ($review_profiles['google']['url'] ?? '')),
        'svg' => '<svg class="review-profile-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09A6.97 6.97 0 0 1 5.5 12c0-.72.12-1.41.34-2.09V7.07H2.18A11.96 11.96 0 0 0 1 12c0 1.94.46 3.77 1.18 5.45l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>',
    ],
    'yelp' => [
        'label' => (string) ($review_profiles['yelp']['label'] ?? 'Yelp'),
        'url' => trim((string) ($review_profiles['yelp']['url'] ?? '')),
        'svg' => '<svg class="review-profile-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="#D32323" d="M12.2 11.3 9 3.8c-.3-.7.3-1.4 1-1.1l7.3 3.1c.7.3.7 1.3 0 1.6l-5.1 3.9zm1.2 1.7 5.4-3.5c.6-.4 1.4.1 1.3.9l-1.3 7.8c-.1.7-.9 1-1.4.5l-4-5.7zm-1.9.5-4.6 5.1c-.5.6-1.4.2-1.4-.5l.3-8c0-.7.8-1.1 1.4-.6l4.3 4zm.6 1.7 3.6 5.4c.4.6-.1 1.4-.8 1.3l-7.6-1.5c-.7-.1-1-.9-.5-1.4l5.3-3.8z"/></svg>',
    ],
    'facebook' => [
        'label' => (string) ($review_profiles['facebook']['label'] ?? 'Facebook'),
        'url' => trim((string) ($review_profiles['facebook']['url'] ?? '')),
        'svg' => '<svg class="review-profile-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="#1877F2" d="M14 8.2h2.4V5H14c-2.2 0-3.6 1.4-3.6 3.7V11H8v3.2h2.4V22h3.3v-7.8H16.4L17 11h-3.3V8.9c0-.5.2-.7.7-.7z"/></svg>',
    ],
];

$hasAny = false;
foreach ($icons as $icon) {
    if ($icon['url'] !== '') {
        $hasAny = true;
        break;
    }
}
if (!$hasAny) {
    return;
}
?>
<div class="review-profile-links" role="group" aria-label="Leave a review">
  <?php foreach ($icons as $key => $icon): ?>
    <?php if ($icon['url'] === '') {
        continue;
    } ?>
    <a
      class="review-profile-link review-profile-link--<?= Helpers::e($key) ?>"
      href="<?= Helpers::e($icon['url']) ?>"
      target="_blank"
      rel="noopener noreferrer"
      aria-label="<?= Helpers::e($icon['label']) ?>"
      title="<?= Helpers::e($icon['label']) ?>"
    >
      <?= $icon['svg'] ?>
    </a>
  <?php endforeach; ?>
</div>
