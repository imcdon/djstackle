<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/review-helpers.php';

use Webstar\Shop\Helpers;
use Webstar\Shop\Reviews;
use Webstar\Shop\Seo;
use Webstar\Shop\StockAlerts;

$slug = trim((string) ($_GET['slug'] ?? ''));
$product = $slug !== '' ? $shopCatalog->getBySlug($slug) : null;
if (!$product) {
    http_response_code(404);
    require dirname(__DIR__) . '/404.php';
    exit;
}

$flash = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'review') {
            Reviews::make($shopConfig)->submit(
                $product['id'],
                (string) ($_POST['author_name'] ?? ''),
                (string) ($_POST['body'] ?? ''),
                (int) ($_POST['rating'] ?? 5),
                (string) ($_POST['author_email'] ?? ($shopAccount['email'] ?? '')),
                $shopAccount['id'] ?? null,
            );
            $flash = ['ok', 'Thanks! Your review is pending moderation.'];
        } elseif ($action === 'stock_alert') {
            $varId = (string) ($_POST['variation_id'] ?? '');
            StockAlerts::make($shopConfig)->subscribe($varId, (string) ($_POST['email'] ?? ''));
            $flash = ['ok', 'We will email you when this is back in stock.'];
        }
    } catch (Throwable $e) {
        $flash = ['err', $e->getMessage()];
    }
    // refresh reviews
    $product = $shopCatalog->getBySlug($slug);
}

$catalogKey = review_catalog_key_from_slug((string) ($product['slug'] ?? ''));
$facebookReviewRows = is_file(dirname(__DIR__) . '/seed/reviews-facebook.php')
    ? require dirname(__DIR__) . '/seed/reviews-facebook.php'
    : [];
$facebookForProduct = [];
foreach (reviews_normalize_facebook(is_array($facebookReviewRows) ? $facebookReviewRows : []) as $fbReview) {
    $keys = $fbReview['catalog_keys'] ?? [];
    if ($catalogKey !== null && is_array($keys) && in_array($catalogKey, $keys, true)) {
        $facebookForProduct[] = $fbReview;
    }
}
$productReviews = reviews_sort_by_body_length_desc(array_merge(
    reviews_normalize_sqlite(is_array($product['reviews'] ?? null) ? $product['reviews'] : []),
    $facebookForProduct,
));
$productReviewsVisible = 5;

$variations = $product['variations'];
$selected = $variations[0] ?? null;
foreach ($variations as $v) {
    if ((int) $v['quantity'] > 0 || !(int) $v['track_inventory']) {
        $selected = $v;
        break;
    }
}
$requires_line_note = $shopConfig->requiresLineNote((string) ($product['slug'] ?? ''));
$river_ready_custom_picker = ($product['slug'] ?? '') === 'river-ready-box' && $requires_line_note;
$river_ready_box_sizes = ['Small', 'Large'];
$river_ready_jig_styles = ['Round Ball', 'Walleye', 'Walleye 1.5 oz'];
$river_ready_weights = Helpers::jigWeightChipOptions();
// Force explicit option picks before color note / add-to-cart for note-required products.
if ($requires_line_note) {
    $selected = null;
}
$related = $shopCatalog->related($product['id'], $product['category_id'] ?? null, 4);
$seo = Seo::make($shopConfig);
$badge = $selected
    ? Helpers::stockBadge((int) $selected['quantity'], $shopConfig->lowStockThreshold, (bool) $selected['track_inventory'])
    : ['label' => 'Select options', 'class' => 'in-stock', 'state' => 'available'];

$page_title = $product['name'] . " | DJ's Tackle";
$page_description = $product['description'] !== '' ? $product['description'] : $product['name'];
$og_image = product_image_url($product);
if (!str_starts_with($og_image, 'http')) {
    $og_image = absolute_url(ltrim(str_replace(url(), '', $og_image), '/'));
}
$og_type = 'product';
$canonical_path = '/product/?slug=' . rawurlencode($product['slug']);
$body_class = 'product-page';
$body_attrs = 'data-product-id="' . Helpers::e($product['id']) . '"'
    . ($requires_line_note ? ' data-line-note-required="1"' : '')
    . ($river_ready_custom_picker ? ' data-river-ready-picker="1"' : '');
$json_ld = [
    $seo->productJsonLd($product),
    $seo->breadcrumbJsonLd([
        ['name' => 'Home', 'url' => $shopConfig->absoluteUrl()],
        ['name' => 'Shop', 'url' => $shopConfig->absoluteUrl('shop/')],
        ['name' => $product['name'], 'url' => $shopConfig->absoluteUrl('product/?slug=' . rawurlencode($product['slug']))],
    ]),
];

require dirname(__DIR__) . '/includes/header.php';

$options = $product['options'] ?? [];
$variationMap = [];
foreach ($variations as $v) {
    $vb = Helpers::stockBadge((int) $v['quantity'], $shopConfig->lowStockThreshold, (bool) $v['track_inventory']);
    $variationMap[] = [
        'id' => $v['id'],
        'name' => $v['name'],
        'sku' => $v['sku'],
        'price' => Helpers::money((int) $v['price_cents']),
        'stock' => $vb['label'],
        'stock_class' => $vb['class'],
        'sold_out' => ($vb['state'] ?? '') === 'sold_out',
        'options' => $v['option_values'] ?? [],
        'image' => product_image_url($product, $v),
    ];
}
?>
<section class="section product-detail">
  <?php if ($flash): ?>
    <div class="container">
      <div class="flash <?= Helpers::e($flash[0]) ?>"><?= Helpers::e($flash[1]) ?></div>
    </div>
  <?php endif; ?>

  <div class="product-shell">
    <a class="product-back" href="<?= Helpers::e(url('shop/')) ?>" data-product-back aria-label="Back to shop">
      <span aria-hidden="true">←</span>
      <span class="product-back-label">Shop</span>
    </a>

    <div class="product-hero">
      <div class="product-gallery">
        <img
          src="<?= Helpers::e(product_image_url($product, $selected)) ?>"
          alt="<?= Helpers::e($product['name']) ?>"
          width="800"
          height="800"
          data-product-image
        >
      </div>

      <div class="product-info">
        <h1 class="product-title"><?= Helpers::e($product['name']) ?></h1>

        <div class="product-meta">
          <div class="product-price-stack">
            <p class="product-price" data-product-price>
              <?php if ($selected): ?>
                <?= Helpers::e(Helpers::money((int) $selected['price_cents'])) ?>
              <?php elseif ($requires_line_note && $variations): ?>
                <?php
                  $minCents = min(array_map(static fn ($v) => (int) $v['price_cents'], $variations));
                  $maxCents = max(array_map(static fn ($v) => (int) $v['price_cents'], $variations));
                ?>
                <?= Helpers::e($minCents === $maxCents
                    ? Helpers::money($minCents)
                    : Helpers::money($minCents) . ' – ' . Helpers::money($maxCents)) ?>
              <?php endif; ?>
            </p>
            <span class="badge <?= Helpers::e($badge['class']) ?>" data-stock-badge><?= Helpers::e($badge['label']) ?></span>
            <?php if (!empty($product['avg_rating'])): ?>
              <span class="stars product-stars" aria-label="<?= Helpers::e((string) $product['avg_rating']) ?> stars">
                <?= str_repeat('★', (int) round((float) $product['avg_rating'])) ?>
                <span class="muted">(<?= (int) $product['review_count'] ?>)</span>
              </span>
            <?php endif; ?>
          </div>
        </div>

        <div class="product-options">
          <?php if ($river_ready_custom_picker): ?>
            <div class="river-ready-picker" data-river-ready-picker-root>
              <fieldset class="river-ready-field">
                <legend>Box size</legend>
                <div class="variation-list" role="radiogroup" aria-label="Box size" data-rr-box-size>
                  <?php foreach ($river_ready_box_sizes as $size): ?>
                    <button type="button" role="radio" data-rr-value="<?= Helpers::e($size) ?>" aria-checked="false"><?= Helpers::e($size) ?></button>
                  <?php endforeach; ?>
                </div>
              </fieldset>
              <fieldset class="river-ready-field">
                <legend>Jig style</legend>
                <div class="variation-list" role="radiogroup" aria-label="Jig style" data-rr-jig-style>
                  <?php foreach ($river_ready_jig_styles as $style): ?>
                    <button type="button" role="radio" data-rr-value="<?= Helpers::e($style) ?>" aria-checked="false"><?= Helpers::e($style) ?></button>
                  <?php endforeach; ?>
                </div>
              </fieldset>
              <fieldset class="river-ready-field" data-rr-weight-wrap>
                <legend>Jig weight</legend>
                <div class="variation-list river-ready-weights" role="radiogroup" aria-label="Jig weight" data-rr-weight>
                  <?php foreach ($river_ready_weights as [$weightLabel, $weightNote]): ?>
                    <button type="button" role="radio" data-rr-value="<?= Helpers::e($weightLabel) ?>" data-rr-note="<?= Helpers::e($weightNote) ?>" aria-checked="false"><?= Helpers::e($weightLabel) ?></button>
                  <?php endforeach; ?>
                </div>
              </fieldset>
            </div>
          <?php elseif ($options && count($variations) > 1): ?>
            <div class="option-groups<?= $requires_line_note ? ' option-groups--flat' : '' ?>" data-option-picker>
              <?php foreach ($options as $opt): ?>
                <details class="option-group option-dropdown" data-option-group="<?= Helpers::e($opt['name']) ?>"<?= $requires_line_note ? ' open' : '' ?>>
                  <summary class="option-dropdown-summary">
                    <span class="option-dropdown-label"><strong><?= Helpers::e($opt['name']) ?></strong></span>
                    <span class="muted option-dropdown-value" data-option-current><?= Helpers::e($selected['option_values'][$opt['name']] ?? 'Choose…') ?></span>
                  </summary>
                  <div class="variation-list option-dropdown-panel" role="radiogroup" aria-label="<?= Helpers::e($opt['name']) ?>">
                    <?php foreach (Helpers::sortOptionValues((string) $opt['name'], array_map('strval', $opt['values'])) as $val): ?>
                      <button type="button" role="radio"
                        data-option-name="<?= Helpers::e($opt['name']) ?>"
                        data-option-value="<?= Helpers::e($val) ?>"
                        aria-checked="<?= ($selected['option_values'][$opt['name']] ?? null) === $val ? 'true' : 'false' ?>">
                        <?= Helpers::e($val) ?>
                      </button>
                    <?php endforeach; ?>
                  </div>
                </details>
              <?php endforeach; ?>
            </div>
          <?php elseif (count($variations) > 1): ?>
            <label><strong>Options</strong></label>
            <div class="variation-list" role="list">
              <?php foreach ($variationMap as $vm): ?>
                <button type="button"
                  data-variation="<?= Helpers::e($vm['id']) ?>"
                  data-price="<?= Helpers::e($vm['price']) ?>"
                  data-stock="<?= Helpers::e($vm['stock']) ?>"
                  data-stock-class="<?= Helpers::e($vm['stock_class']) ?>"
                  aria-pressed="<?= $selected && $selected['id'] === $vm['id'] ? 'true' : 'false' ?>">
                  <?= Helpers::e($vm['name']) ?>
                </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <script type="application/json" data-variations-json><?= json_encode($variationMap, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
          <input type="hidden" name="variation_id" value="<?= Helpers::e($selected['id'] ?? '') ?>">

          <?php if ($requires_line_note): ?>
            <div class="product-line-note" data-line-note-wrap hidden>
              <label for="line_note"><strong>Your color selections</strong></label>
              <p class="muted product-line-note-help">
                Small boxes: list <strong>4 colors</strong> (5 jig heads + matching plastics per color); 10 stinger hooks included.
                Large boxes: list <strong>8 colors</strong> (5 per color); 20 stinger hooks included.
                Name each color on its own line. Example: Fire Tiger, Purple Pearl, Chartreuse, Glow White.
              </p>
              <textarea
                id="line_note"
                name="line_note"
                rows="4"
                maxlength="2000"
                data-line-note
                required
                disabled
                aria-disabled="true"
                placeholder="<?= $river_ready_custom_picker ? 'Choose box size, jig style, and weight first…' : 'List your colors here…' ?>"
              ></textarea>
              <p class="flash err product-line-note-error" data-line-note-error hidden></p>
            </div>
            <p class="muted product-line-note-hint" data-line-note-hint><?= $river_ready_custom_picker
                ? 'Choose box size, jig style, and weight above, then list your colors.'
                : 'Select a box size and jig style to enter your colors.' ?></p>
          <?php endif; ?>
        </div>

        <div class="product-actions">
          <div class="qty-row product-qty">
            <label class="visually-hidden" for="qty">Qty</label>
            <input id="qty" name="qty" type="number" min="1" value="1" aria-label="Quantity">
          </div>
          <button class="btn btn-primary" type="button" data-add-to-cart data-variation-id="<?= Helpers::e($selected['id'] ?? '') ?>"<?= (!$selected || ($badge['state'] ?? '') === 'sold_out') ? ' disabled' : '' ?>>Add to cart</button>
          <button class="btn btn-secondary" type="button" data-wishlist-toggle data-product-id="<?= Helpers::e($product['id']) ?>" aria-pressed="<?= $shopWishlist->has($product['id']) ? 'true' : 'false' ?>">
            <?= $shopWishlist->has($product['id']) ? 'Saved' : 'Save' ?>
          </button>
        </div>

        <?php if ($product['description']): ?>
          <div class="product-description">
            <p><?= nl2br(Helpers::e($product['description'])) ?></p>
          </div>
        <?php endif; ?>

        <?php if (($badge['state'] ?? '') === 'sold_out' && $selected): ?>
          <form method="post" class="card product-stock-alert">
            <input type="hidden" name="action" value="stock_alert">
            <input type="hidden" name="variation_id" value="<?= Helpers::e($selected['id']) ?>">
            <strong>Back in stock alert</strong>
            <label>Email
              <input type="email" name="email" required value="<?= Helpers::e($shopAccount['email'] ?? '') ?>">
            </label>
            <button class="btn btn-secondary" type="submit">Notify me</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php
$custom_color_slugs = [
    'chip-free-walleye-jigs-2-pack',
    'walleye-jigs-2-pack',
    'river-ready-box',
    'crawler-harness-colorado-blade',
];
if (in_array((string) ($product['slug'] ?? ''), $custom_color_slugs, true)) {
    require dirname(__DIR__) . '/includes/partials/custom-color-panel.php';
}
?>

<?php if ($related): ?>
<section class="section">
  <div class="container">
    <div class="section-head"><h2>Related products</h2></div>
    <div class="product-grid">
      <?php foreach ($related as $rel): ?>
        <article class="product-card">
          <a href="<?= Helpers::e(url('product/?slug=' . urlencode($rel['slug']))) ?>">
            <img src="<?= Helpers::e(product_image_url($rel)) ?>" alt="<?= Helpers::e($rel['name']) ?>" loading="lazy">
            <div class="body">
              <strong><?= Helpers::e($rel['name']) ?></strong>
              <span class="price"><?= Helpers::e(Helpers::money((int) ($rel['min_price'] ?? 0))) ?></span>
            </div>
          </a>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section product-reviews-section">
  <div class="container product-reviews-layout">
    <div class="product-reviews-col">
      <h2>Reviews</h2>
      <?php if ($productReviews === []): ?>
        <p class="muted">No reviews yet. Be the first.</p>
      <?php else: ?>
        <div class="product-reviews-list" data-product-reviews>
          <?php foreach ($productReviews as $idx => $review): ?>
            <?php
              $show_product = false;
              $isExtra = $idx >= $productReviewsVisible;
            ?>
            <div class="product-review-item<?= $isExtra ? ' is-extra' : '' ?>"<?= $isExtra ? ' hidden' : '' ?>>
              <?php require dirname(__DIR__) . '/includes/partials/review-card.php'; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <?php if (count($productReviews) > $productReviewsVisible): ?>
          <button
            type="button"
            class="btn btn-secondary product-reviews-more"
            data-product-reviews-more
            aria-expanded="false"
          >
            See all <?= (int) count($productReviews) ?> reviews
          </button>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <form method="post" class="card review-form">
      <h3>Write a review</h3>
      <input type="hidden" name="action" value="review">
      <label>Name<input name="author_name" required value="<?= Helpers::e($shopAccount['name'] ?? '') ?>"></label>
      <label>Email<input type="email" name="author_email" value="<?= Helpers::e($shopAccount['email'] ?? '') ?>"></label>
      <label>Rating
        <select name="rating">
          <?php for ($i = 5; $i >= 1; $i--): ?>
            <option value="<?= $i ?>"><?= $i ?> stars</option>
          <?php endfor; ?>
        </select>
      </label>
      <label>Review<textarea name="body" rows="4" required></textarea></label>
      <button class="btn btn-primary" type="submit">Submit review</button>
    </form>
  </div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
