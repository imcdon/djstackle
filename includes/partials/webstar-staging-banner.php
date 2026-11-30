<?php

declare(strict_types=1);

/**
 * Optional staging banner when hosted on a preview host.
 * Standalone live deploys on djstackle.com do not show this.
 */

$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
if ($host === '' || str_contains($host, 'djstackle.com') || str_contains($host, 'localhost') || str_contains($host, '127.0.0.1')) {
    return;
}

$webstar_staging_notes = $webstar_staging_notes ?? "Staging preview — use a small test order and refund in Square Dashboard.";
?>
<div class="webstar-staging-banner" role="status" style="background:#1a2332;color:#f4f1ea;padding:.55rem 1rem;font:600 .85rem/1.4 system-ui,sans-serif;text-align:center">
  <?= htmlspecialchars($webstar_staging_notes, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
</div>
