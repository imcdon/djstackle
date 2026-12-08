<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/config.php';

require dirname(__DIR__) . '/includes/admin-auth.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$tfa = adminTwoFactorAuth();
$secret = $tfa->createSecret();
$label = $shopConfig->siteName . ' Admin';
$issuer = parse_url($shopConfig->siteUrl, PHP_URL_HOST) ?: 'djstackle.com';

echo "Add to includes/shop-config.php:\n\n";
echo "    'admin_totp_secret' => " . var_export($secret, true) . ",\n\n";
$otpauth = sprintf(
    'otpauth://totp/%s:%s?secret=%s&issuer=%s',
    rawurlencode($issuer),
    rawurlencode($label),
    $secret,
    rawurlencode($issuer),
);
echo "Scan in Google Authenticator / 1Password (paste as setup URL if needed):\n";
echo $otpauth . "\n\n";
echo "Secret (base32): {$secret}\n";