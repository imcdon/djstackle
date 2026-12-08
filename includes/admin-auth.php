<?php

declare(strict_types=1);

use RobThree\Auth\Providers\Qr\GoogleChartsQrCodeProvider;
use RobThree\Auth\TwoFactorAuth;

/**
 * Admin session + optional TOTP. Sets $adminAuthed when included after handling POST.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function adminIsAuthed(): bool
{
    return !empty($_SESSION['djt_admin']);
}

function adminRequireAuth(): void
{
    if (!adminIsAuthed()) {
        header('Location: ' . url('admin/'));
        exit;
    }
}

function adminTotpEnabled(): bool
{
    global $shopConfig;

    return trim($shopConfig->adminTotpSecret) !== '';
}

function adminVerifyTotp(string $code): bool
{
    global $shopConfig;
    $secret = trim($shopConfig->adminTotpSecret);
    if ($secret === '') {
        return true;
    }
    try {
        $tfa = adminTwoFactorAuth();

        return $tfa->verifyCode($secret, preg_replace('/\s+/', '', $code) ?? '');
    } catch (\Throwable) {
        return false;
    }
}

/**
 * Handle login POST; returns error string or null.
 *
 * @param array{password?:string,totp_code?:string,action?:string} $post
 */
function adminHandleLoginPost(array $post): ?string
{
    global $shopConfig;

    $action = (string) ($post['action'] ?? '');
    if ($action === 'login') {
        $pass = (string) ($post['password'] ?? '');
        if (!$shopConfig->adminPasswordHash || !password_verify($pass, $shopConfig->adminPasswordHash)) {
            unset($_SESSION['djt_admin'], $_SESSION['djt_admin_pending']);

            return 'Invalid password.';
        }
        if (adminTotpEnabled()) {
            $_SESSION['djt_admin_pending'] = true;
            unset($_SESSION['djt_admin']);

            return null;
        }
        $_SESSION['djt_admin'] = true;
        unset($_SESSION['djt_admin_pending']);

        return null;
    }

    if ($action === 'verify_totp') {
        if (empty($_SESSION['djt_admin_pending'])) {
            return 'Session expired. Sign in again.';
        }
        $code = (string) ($post['totp_code'] ?? '');
        if (!adminVerifyTotp($code)) {
            return 'Invalid authentication code.';
        }
        $_SESSION['djt_admin'] = true;
        unset($_SESSION['djt_admin_pending']);

        return null;
    }

    return null;
}

function adminLogout(): void
{
    unset($_SESSION['djt_admin'], $_SESSION['djt_admin_pending']);
}

function adminTwoFactorAuth(): TwoFactorAuth
{
    global $shopConfig;
    $issuer = parse_url($shopConfig->siteUrl, PHP_URL_HOST) ?: 'djstackle.com';

    return new TwoFactorAuth(new GoogleChartsQrCodeProvider(), $issuer);
}