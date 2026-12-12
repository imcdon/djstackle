<?php

declare(strict_types=1);

namespace Webstar\Shop;

/**
 * Shop configuration bag. Built from the client shop-config.php array.
 */
final class Config
{
    /**
     * @param list<string> $ownerEmailCc
     * @param list<string> $lineNoteRequiredSlugs Product slugs that require a per-line note at add-to-cart.
     */
    public function __construct(
        public readonly string $siteName,
        public readonly string $siteUrl,
        public readonly string $siteEmail,
        public readonly string $ownerEmail,
        public readonly array $ownerEmailCc,
        public readonly string $supportPhone,
        public readonly string $sqlitePath,
        public readonly string $squareToken,
        public readonly string $squareApplicationId,
        public readonly string $squareEnvironment,
        public readonly string $squareLocationId,
        public readonly string $squareWebhookSignatureKey,
        public readonly string $squareWebhookNotificationUrl,
        public readonly string $squareTaxName,
        public readonly string $giftCardPurchaseUrl,
        public readonly int $shippingFlatCents,
        public readonly int $shippingFreeOverCents,
        public readonly bool $pickupEnabled,
        public readonly string $pickupLabel,
        public readonly string $mailFrom,
        public readonly string $mailFromName,
        public readonly ?array $smtp,
        public readonly string $adminPasswordHash,
        public readonly int $lowStockThreshold,
        public readonly string $currency,
        public readonly string $timezone,
        public readonly bool $demoMode,
        public readonly array $lineNoteRequiredSlugs = [],
        public readonly string $orderPrintHmacSecret = '',
        public readonly string $adminTotpSecret = '',
    ) {
    }

    public function requiresLineNote(string $productSlug): bool
    {
        return in_array($productSlug, $this->lineNoteRequiredSlugs, true);
    }

    /**
     * @param array<string, mixed> $cfg
     */
    public static function fromArray(array $cfg): self
    {
        $smtp = $cfg['smtp'] ?? null;
        if ($smtp !== null && !is_array($smtp)) {
            $smtp = null;
        }

        $token = (string) ($cfg['square_token'] ?? '');
        $demo = (bool) ($cfg['demo_mode'] ?? false);
        if ($token === '' || $token === 'REPLACE_ME') {
            $demo = true;
        }

        $ownerEmail = (string) ($cfg['owner_email'] ?? '');
        $siteEmail = (string) ($cfg['site_email'] ?? '');
        $primaryOwner = strtolower(trim($ownerEmail !== '' ? $ownerEmail : $siteEmail));
        $ownerEmailCc = [];
        $rawCc = $cfg['owner_email_cc'] ?? [];
        if (is_array($rawCc)) {
            $seen = [];
            foreach ($rawCc as $addr) {
                if (!is_string($addr)) {
                    continue;
                }
                $normalized = strtolower(trim($addr));
                if ($normalized === '' || $normalized === $primaryOwner || isset($seen[$normalized])) {
                    continue;
                }
                $seen[$normalized] = true;
                $ownerEmailCc[] = $normalized;
            }
        }

        $lineNoteSlugs = [];
        $rawSlugs = $cfg['line_note_required_slugs'] ?? [];
        if (is_array($rawSlugs)) {
            foreach ($rawSlugs as $slug) {
                if (!is_string($slug)) {
                    continue;
                }
                $slug = trim($slug);
                if ($slug !== '') {
                    $lineNoteSlugs[] = $slug;
                }
            }
        }

        return new self(
            siteName: (string) ($cfg['site_name'] ?? 'Shop'),
            siteUrl: self::resolveSiteUrl($cfg),
            siteEmail: $siteEmail,
            ownerEmail: $ownerEmail,
            ownerEmailCc: $ownerEmailCc,
            supportPhone: (string) ($cfg['support_phone'] ?? ''),
            sqlitePath: (string) ($cfg['sqlite_path'] ?? ''),
            squareToken: $token,
            squareApplicationId: (string) ($cfg['square_application_id'] ?? ''),
            squareEnvironment: (string) ($cfg['square_environment'] ?? 'sandbox'),
            squareLocationId: (string) ($cfg['square_location_id'] ?? ''),
            squareWebhookSignatureKey: (string) ($cfg['square_webhook_signature_key'] ?? ''),
            squareWebhookNotificationUrl: (string) ($cfg['square_webhook_notification_url'] ?? ''),
            squareTaxName: (string) ($cfg['square_tax_name'] ?? 'Michigan Sales Tax'),
            giftCardPurchaseUrl: (string) ($cfg['gift_card_purchase_url'] ?? ''),
            shippingFlatCents: (int) ($cfg['shipping_flat_cents'] ?? 599),
            shippingFreeOverCents: (int) ($cfg['shipping_free_over_cents'] ?? 7500),
            pickupEnabled: (bool) ($cfg['pickup_enabled'] ?? true),
            pickupLabel: (string) ($cfg['pickup_label'] ?? 'Local pickup'),
            mailFrom: (string) ($cfg['mail_from'] ?? 'noreply@example.com'),
            mailFromName: (string) ($cfg['mail_from_name'] ?? ($cfg['site_name'] ?? 'Shop')),
            smtp: $smtp,
            adminPasswordHash: (string) ($cfg['admin_password_hash'] ?? ''),
            lowStockThreshold: (int) ($cfg['low_stock_threshold'] ?? 5),
            currency: (string) ($cfg['currency'] ?? 'USD'),
            timezone: (string) ($cfg['timezone'] ?? 'America/Detroit'),
            demoMode: $demo,
            lineNoteRequiredSlugs: array_values(array_unique($lineNoteSlugs)),
            orderPrintHmacSecret: (string) ($cfg['order_print_hmac_secret'] ?? ''),
            adminTotpSecret: (string) ($cfg['admin_totp_secret'] ?? ''),
        );
    }

    /**
     * Prefer the live request origin when shop-config still points at localhost
     * (common when the server copy was never edited after deploy).
     *
     * @param array<string, mixed> $cfg
     */
    private static function resolveSiteUrl(array $cfg): string
    {
        $configured = rtrim((string) ($cfg['site_url'] ?? ''), '/');
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $isLocalHost = $host === ''
            || str_contains($host, 'localhost')
            || str_starts_with($host, '127.');

        if (!$isLocalHost) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $requestOrigin = $scheme . '://' . $host;
            if ($configured === ''
                || str_contains($configured, 'localhost')
                || str_contains($configured, '127.0.0.1')) {
                return rtrim($requestOrigin, '/');
            }
        }

        return $configured;
    }

    public function isSandbox(): bool
    {
        return $this->squareEnvironment !== 'production';
    }

    public function webPaymentsSdkUrl(): string
    {
        return $this->isSandbox()
            ? 'https://sandbox.web.squarecdn.com/v1/square.js'
            : 'https://web.squarecdn.com/v1/square.js';
    }

    public function absoluteUrl(string $path = ''): string
    {
        $path = ltrim($path, '/');
        if ($path === '') {
            return $this->siteUrl . '/';
        }
        if (str_contains($path, '?') || str_contains($path, '.php') || str_contains($path, '.')) {
            return $this->siteUrl . '/' . $path;
        }
        return $this->siteUrl . '/' . rtrim($path, '/') . '/';
    }
}
