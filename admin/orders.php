<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/config.php';
require dirname(__DIR__) . '/includes/admin-auth.php';

use Webstar\Shop\Helpers;
use Webstar\Shop\Mailer;
use Webstar\Shop\OrderPrint;
use Webstar\Shop\Orders;

adminRequireAuth();

$ordersRepo = Orders::make($shopConfig);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'resend_confirmation') {
    $oid = trim((string) ($_POST['order_id'] ?? ''));
    $order = $oid !== '' ? $ordersRepo->getById($oid) : null;
    if (!$order || ($order['items'] ?? []) === []) {
        $_SESSION['admin_orders_flash'] = ['err', 'Order not found or has no items.'];
    } else {
        $email = strtolower(trim((string) ($order['email'] ?? '')));
        if ($email === '') {
            $_SESSION['admin_orders_flash'] = ['err', 'This order has no customer email.'];
        } else {
            $order = $ordersRepo->withSquareReceipt($order, true);
            try {
                Mailer::make($shopConfig)->orderConfirmation($order);
                $ref = Orders::displayReference($order);
                $_SESSION['admin_orders_flash'] = ['ok', 'Confirmation resent to ' . $email . ' (order ' . $ref . ').'];
            } catch (\Throwable) {
                $_SESSION['admin_orders_flash'] = ['err', 'Could not send email. Check SMTP settings or data/mail.log.'];
            }
        }
    }
    header('Location: ' . url('admin/orders.php'));
    exit;
}

$flash = $_SESSION['admin_orders_flash'] ?? null;
unset($_SESSION['admin_orders_flash']);

$orders = $ordersRepo->recent(100);

$page_title = 'Orders';
$meta_robots = 'noindex, nofollow';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
    <h1>Orders</h1>
    <a href="<?= Helpers::e(url('admin/')) ?>">← Admin</a>
  </div>
</section>
<section class="section" style="padding-top:0">
  <div class="container">
    <?php if ($flash !== null): ?>
      <div class="flash <?= $flash[0] === 'ok' ? 'ok' : 'err' ?>" style="margin-bottom:1rem"><?= Helpers::e($flash[1]) ?></div>
    <?php endif; ?>
    <?php if ($orders === []): ?>
      <p class="muted">No orders yet.</p>
    <?php else: ?>
      <div class="table-scroll">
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
            <?php foreach ($orders as $row): ?>
              <?php
                $ref = Orders::displayReference($row);
                $oid = (string) ($row['id'] ?? '');
              ?>
              <tr>
                <td style="padding:.5rem;vertical-align:top"><strong><?= Helpers::e($ref) ?></strong></td>
                <td style="padding:.5rem;vertical-align:top"><?= Helpers::e((string) ($row['payment_provider'] ?? 'square')) ?></td>
                <td style="padding:.5rem;vertical-align:top"><?= Helpers::e(Orders::customerDisplayName($row)) ?></td>
                <td style="padding:.5rem;vertical-align:top" class="muted"><?= Helpers::e((string) ($row['created_at'] ?? '')) ?></td>
                <td style="padding:.5rem;vertical-align:top">
                  <?php if ($oid !== ''): ?>
                    <a href="<?= Helpers::e(url('admin/print.php?oid=' . rawurlencode($oid) . '&type=packing')) ?>">Packing slip</a>
                    ·
                    <a href="<?= Helpers::e(url('admin/print.php?oid=' . rawurlencode($oid) . '&type=invoice')) ?>">Invoice</a>
                    <?php
                    try {
                        $customerPackUrl = OrderPrint::publicUrl($shopConfig, $oid, OrderPrint::TYPE_PACKING);
                        echo ' · <a href="' . Helpers::e($customerPackUrl) . '" target="_blank" rel="noopener">Customer link</a>';
                    } catch (\Throwable) {
                    }
                    $custEmail = strtolower(trim((string) ($row['email'] ?? '')));
                    if ($custEmail !== ''): ?>
                      ·
                      <form method="post" style="display:inline;margin:0" onsubmit="return confirm(<?= json_encode(
                          'Send order confirmation email to ' . $custEmail . '?',
                          JSON_HEX_TAG | JSON_HEX_AMP
                      ) ?>)">
                        <input type="hidden" name="action" value="resend_confirmation">
                        <input type="hidden" name="order_id" value="<?= Helpers::e($oid) ?>">
                        <button type="submit" class="btn-link" style="font:inherit;color:var(--slate);cursor:pointer;padding:0;border:0;background:none;text-decoration:underline">Resend confirmation</button>
                      </form>
                    <?php endif; ?>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>