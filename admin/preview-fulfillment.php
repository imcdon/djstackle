<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/config.php';
require dirname(__DIR__) . '/includes/preview-order-fixture.php';

use Webstar\Shop\Helpers;
use Webstar\Shop\OrderEmail;
use Webstar\Shop\OrderPrint;
use Webstar\Shop\Orders;

$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$isLocal = str_contains($host, 'localhost') || str_contains($host, '127.0.0.1');
if (!$isLocal) {
    require dirname(__DIR__) . '/includes/admin-auth.php';
    adminRequireAuth();
}

$forceFixture = !empty($_GET['fixture']);
$ordersApi = Orders::make($shopConfig);
$order = null;
$usingFixture = false;
if (!$forceFixture) {
    $recent = $ordersApi->recent(1);
    $order = $recent !== [] ? $ordersApi->getById((string) $recent[0]['id']) : null;
}
if ($forceFixture || !$order || empty($order['items'])) {
    $order = preview_order_fixture();
    $usingFixture = true;
}

$oid = (string) ($order['id'] ?? '');
$ref = Orders::displayReference($order);
$customerMail = OrderEmail::build($shopConfig, $order, false);
$ownerMail = OrderEmail::build($shopConfig, $order, true);

if ($usingFixture) {
    $packAdmin = url('admin/preview-print.php?type=packing');
    $invAdmin = url('admin/preview-print.php?type=invoice');
} else {
    $packAdmin = $oid !== '' ? url('admin/print.php?oid=' . rawurlencode($oid) . '&type=packing') : '';
    $invAdmin = $oid !== '' ? url('admin/print.php?oid=' . rawurlencode($oid) . '&type=invoice') : '';
}
$packPublic = '';
$invPublic = '';
if (!$usingFixture && $oid !== '') {
    try {
        $packPublic = OrderPrint::publicUrl($shopConfig, $oid, OrderPrint::TYPE_PACKING);
        $invPublic = OrderPrint::publicUrl($shopConfig, $oid, OrderPrint::TYPE_INVOICE);
    } catch (\Throwable) {
    }
}

$page_title = 'Fulfillment preview';
$meta_robots = 'noindex, nofollow';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
    <h1>Fulfillment preview</h1>
    <a href="<?= Helpers::e(url('admin/')) ?>">← Admin</a>
  </div>
</section>
<section class="section" style="padding-top:0">
  <div class="container stack">
    <div class="flash info">
      <?php if ($usingFixture): ?>
        Showing <strong>sample order</strong> (no recent orders in SQLite, or empty lines). Receipt # <code><?= Helpers::e($ref) ?></code> is illustrative.
      <?php else: ?>
        Using latest real order <strong><?= Helpers::e($ref) ?></strong> from <code>data/shop.sqlite</code>.
      <?php endif; ?>
      <?php if ($isLocal): ?> Localhost preview — production requires admin login.<?php endif; ?>
      <p style="margin:.5rem 0 0">
        <a href="<?= Helpers::e(url('admin/preview-fulfillment.php')) ?>">Latest SQLite order</a>
        ·
        <a href="<?= Helpers::e(url('admin/preview-fulfillment.php?fixture=1')) ?>">Sample River Ready order</a>
      </p>
    </div>

    <div class="card">
      <h2>Admin orders list (live)</h2>
      <p class="muted">Same table Jeff uses in production.</p>
      <p><a class="btn btn-primary" href="<?= Helpers::e(url('admin/orders.php')) ?>" target="_blank" rel="noopener">Open admin/orders.php</a></p>
      <div class="table-scroll" style="margin-top:1rem">
        <table class="data-table" style="width:100%;border-collapse:collapse">
          <thead>
            <tr>
              <th style="text-align:left;padding:.5rem">Receipt / order #</th>
              <th style="text-align:left;padding:.5rem">Provider</th>
              <th style="text-align:left;padding:.5rem">Customer</th>
              <th style="text-align:left;padding:.5rem">Date</th>
              <th style="text-align:left;padding:.5rem">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td style="padding:.5rem"><strong><?= Helpers::e($ref) ?></strong></td>
              <td style="padding:.5rem"><?= Helpers::e((string) ($order['payment_provider'] ?? 'square')) ?></td>
              <td style="padding:.5rem"><?= Helpers::e(Orders::customerDisplayName($order)) ?></td>
              <td style="padding:.5rem" class="muted"><?= Helpers::e((string) ($order['created_at'] ?? '')) ?></td>
              <td style="padding:.5rem">
                <?php if ($packAdmin !== ''): ?>
                  <a href="<?= Helpers::e($packAdmin) ?>" target="_blank" rel="noopener">Packing slip</a>
                  · <a href="<?= Helpers::e($invAdmin) ?>" target="_blank" rel="noopener">Invoice</a>
                <?php endif; ?>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h2>Print documents</h2>
      <p style="display:flex;gap:.5rem;flex-wrap:wrap">
        <?php if ($packAdmin !== ''): ?>
          <a class="btn btn-secondary" href="<?= Helpers::e($packAdmin) ?>" target="_blank" rel="noopener">Packing slip (admin)</a>
          <a class="btn btn-secondary" href="<?= Helpers::e($invAdmin) ?>" target="_blank" rel="noopener">Invoice (admin)</a>
        <?php endif; ?>
        <?php if ($packPublic !== ''): ?>
          <a class="btn btn-secondary" href="<?= Helpers::e($packPublic) ?>" target="_blank" rel="noopener">Packing slip (email link)</a>
          <a class="btn btn-secondary" href="<?= Helpers::e($invPublic) ?>" target="_blank" rel="noopener">Invoice (email link)</a>
        <?php else: ?>
          <span class="muted">Set <code>order_print_hmac_secret</code> in shop-config for signed email links.</span>
        <?php endif; ?>
      </p>
    </div>

    <div class="card">
      <h2>Customer email</h2>
      <p class="muted">Subject: <code>Order Confirmation: Order number <?= Helpers::e($ref) ?></code></p>
      <iframe title="Customer email preview" id="preview-customer-email" style="width:100%;min-height:520px;border:1px solid #ccc;border-radius:6px;background:#fff"></iframe>
      <script type="application/json" id="preview-customer-email-json"><?= json_encode($customerMail['html'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    </div>

    <div class="card">
      <h2>Owner email (DJ's + CC)</h2>
      <p class="muted">Subject: <code>New Order (<?= Helpers::e($ref) ?>)</code></p>
      <iframe title="Owner email preview" id="preview-owner-email" style="width:100%;min-height:520px;border:1px solid #ccc;border-radius:6px;background:#fff"></iframe>
      <script type="application/json" id="preview-owner-email-json"><?= json_encode($ownerMail['html'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    </div>
  </div>
</section>
<script>
(function () {
  function fill(id, jsonId) {
    var el = document.getElementById(id);
    var raw = document.getElementById(jsonId);
    if (!el || !raw) return;
    try {
      el.srcdoc = JSON.parse(raw.textContent || '""');
    } catch (e) {}
  }
  fill('preview-customer-email', 'preview-customer-email-json');
  fill('preview-owner-email', 'preview-owner-email-json');
})();
</script>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>