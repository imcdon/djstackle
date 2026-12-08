<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/config.php';
require dirname(__DIR__) . '/includes/admin-auth.php';

use Webstar\Shop\Helpers;
use Webstar\Shop\Reviews;

if (isset($_GET['logout'])) {
    adminLogout();
    header('Location: ' . url('admin/'));
    exit;
}

$loginError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginError = adminHandleLoginPost($_POST);
    if ($loginError === null && adminIsAuthed()) {
        header('Location: ' . url('admin/'));
        exit;
    }
}

$authed = adminIsAuthed();
$totpPending = !empty($_SESSION['djt_admin_pending']);

if ($authed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'approve_review') {
        Reviews::make($shopConfig)->approve((int) ($_POST['id'] ?? 0));
    } elseif ($action === 'reject_review') {
        Reviews::make($shopConfig)->reject((int) ($_POST['id'] ?? 0));
    } elseif ($action === 'sync' && !$shopConfig->demoMode) {
        $shopCatalog->syncFromSquare();
        $syncMsg = 'Catalog synced from Square.';
    } elseif ($action === 'seed_local') {
        $json = dirname(__DIR__) . '/seed/products.json';
        $data = json_decode((string) file_get_contents($json), true) ?: [];
        $n = $shopCatalog->seedFromArray($data);
        $syncMsg = "Seeded {$n} local products.";
    }
}

$page_title = 'Admin';
$meta_robots = 'noindex, nofollow';
require dirname(__DIR__) . '/includes/header.php';

if (!$authed):
?>
<section class="section"><div class="container" style="max-width:420px">
  <?php if ($totpPending): ?>
    <form method="post" class="card account-form">
      <h1>Two-factor authentication</h1>
      <?php if ($loginError): ?><div class="flash err"><?= Helpers::e($loginError) ?></div><?php endif; ?>
      <input type="hidden" name="action" value="verify_totp">
      <label>Authentication code<input type="text" name="totp_code" inputmode="numeric" autocomplete="one-time-code" required autofocus></label>
      <button class="btn btn-primary" type="submit">Verify</button>
    </form>
  <?php else: ?>
    <form method="post" class="card account-form">
      <h1>Admin</h1>
      <?php if ($loginError): ?><div class="flash err"><?= Helpers::e($loginError) ?></div><?php endif; ?>
      <input type="hidden" name="action" value="login">
      <label>Password<input type="password" name="password" required></label>
      <button class="btn btn-primary" type="submit">Sign in</button>
    </form>
  <?php endif; ?>
</div></section>
<?php
require dirname(__DIR__) . '/includes/footer.php';
exit;
endif;

$pending = Reviews::make($shopConfig)->pending();
$productCount = (int) \Webstar\Shop\Db::pdo()->query('SELECT COUNT(*) FROM products')->fetchColumn();
$openCarts = (int) \Webstar\Shop\Db::pdo()->query("SELECT COUNT(*) FROM carts WHERE status='open' AND email IS NOT NULL")->fetchColumn();
$alerts = (int) \Webstar\Shop\Db::pdo()->query('SELECT COUNT(*) FROM stock_alerts WHERE notified_at IS NULL')->fetchColumn();
$orderCount = (int) \Webstar\Shop\Db::pdo()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
?>
<section class="page-hero"><div class="container" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
  <h1>Shop admin</h1>
  <a href="<?= Helpers::e(url('admin/?logout=1')) ?>">Sign out</a>
</div></section>
<section class="section" style="padding-top:0"><div class="container stack">
  <?php if (!empty($syncMsg)): ?><div class="flash ok"><?= Helpers::e($syncMsg) ?></div><?php endif; ?>
  <div class="flash info">Print packing slips and invoices under <strong>Orders</strong>. Payments and shipping labels stay in Square.
    <?php
      $h = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
      if (str_contains($h, 'localhost') || str_contains($h, '127.0.0.1')):
    ?>
      <a href="<?= Helpers::e(url('admin/preview-fulfillment.php')) ?>">Preview emails &amp; print layouts</a>
    <?php endif; ?>
  </div>
  <div class="product-grid">
    <div class="card"><strong><?= $orderCount ?></strong><div class="muted">Orders</div><p><a href="<?= Helpers::e(url('admin/orders.php')) ?>">View orders →</a></p></div>
    <div class="card"><strong><?= $productCount ?></strong><div class="muted">Products (cached)</div></div>
    <div class="card"><strong><?= $openCarts ?></strong><div class="muted">Open carts w/ email</div></div>
    <div class="card"><strong><?= $alerts ?></strong><div class="muted">Stock alerts</div></div>
    <div class="card"><strong><?= count($pending) ?></strong><div class="muted">Pending reviews</div></div>
  </div>

  <div class="card">
    <h2>Catalog</h2>
    <form method="post" style="display:flex;gap:.5rem;flex-wrap:wrap">
      <button class="btn btn-secondary" name="action" value="seed_local" type="submit">Seed from products.json</button>
      <?php if (!$shopConfig->demoMode): ?>
        <button class="btn btn-primary" name="action" value="sync" type="submit">Sync from Square</button>
      <?php else: ?>
        <span class="demo-pill">Demo mode — add Square token to enable sync</span>
      <?php endif; ?>
    </form>
  </div>

  <div class="card">
    <h2>Pending reviews</h2>
    <?php if (!$pending): ?><p class="muted">None</p><?php endif; ?>
    <?php foreach ($pending as $r): ?>
      <div class="review">
        <strong><?= Helpers::e($r['product_name']) ?></strong> — <?= (int) $r['rating'] ?>★ by <?= Helpers::e($r['author_name']) ?>
        <p><?= Helpers::e($r['body']) ?></p>
        <form method="post" style="display:inline">
          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <button class="btn btn-primary" name="action" value="approve_review">Approve</button>
          <button class="btn btn-secondary" name="action" value="reject_review">Reject</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>