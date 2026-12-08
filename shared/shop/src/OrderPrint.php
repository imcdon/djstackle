<?php

declare(strict_types=1);

namespace Webstar\Shop;

final class OrderPrint
{
    public const TYPE_PACKING = 'packing';
    public const TYPE_INVOICE = 'invoice';

    /** @return list<string> */
    public static function validTypes(): array
    {
        return [self::TYPE_PACKING, self::TYPE_INVOICE];
    }

    public static function isValidType(string $type): bool
    {
        return in_array($type, self::validTypes(), true);
    }

    public static function token(Config $config, string $orderId, string $type): string
    {
        return hash_hmac('sha256', $orderId . "\0" . $type, self::secret($config));
    }

    public static function verify(Config $config, string $orderId, string $type, string $token): bool
    {
        if ($token === '') {
            return false;
        }
        $expected = self::token($config, $orderId, $type);

        return hash_equals($expected, $token);
    }

    public static function publicUrl(Config $config, string $orderId, string $type): string
    {
        $query = http_build_query([
            'oid' => $orderId,
            'type' => $type,
            'token' => self::token($config, $orderId, $type),
        ]);

        return $config->absoluteUrl('order/print.php?' . $query);
    }

    public static function adminUrl(Config $config, string $orderId, string $type): string
    {
        $query = http_build_query([
            'oid' => $orderId,
            'type' => $type,
        ]);

        return $config->absoluteUrl('admin/print.php?' . $query);
    }

    private static function secret(Config $config): string
    {
        $secret = trim($config->orderPrintHmacSecret);
        if ($secret === '' || $secret === 'REPLACE_ME') {
            throw new \RuntimeException('order_print_hmac_secret is not configured.');
        }

        return $secret;
    }
}