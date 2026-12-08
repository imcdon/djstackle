<?php

declare(strict_types=1);

namespace Webstar\Shop;

/**
 * Builds transactional order email HTML and plain text.
 */
final class OrderEmail
{
    /**
     * @param array<string,mixed> $order
     * @return array{html:string,text:string}
     */
    public static function build(Config $config, array $order, bool $forOwner): array
    {
        $ref = Orders::displayReference($order);
        $name = Orders::customerDisplayName($order);
        $email = trim((string) ($order['email'] ?? ''));
        $phone = trim((string) ($order['phone'] ?? ''));
        $method = ((string) ($order['shipping_method'] ?? 'flat')) === 'pickup' ? 'Local pickup' : 'Shipping';

        $addrBlock = self::formatAddressBlock($order);
        $itemsHtml = self::itemsHtml($order, true);
        $itemsText = self::itemsText($order);

        $printLinksHtml = '';
        $printLinksText = '';
        $orderId = (string) ($order['id'] ?? '');
        if ($orderId !== '') {
            try {
                $pack = OrderPrint::publicUrl($config, $orderId, OrderPrint::TYPE_PACKING);
                $inv = OrderPrint::publicUrl($config, $orderId, OrderPrint::TYPE_INVOICE);
                $printLinksHtml = '<p style="margin:1.25rem 0">'
                    . '<a href="' . Helpers::e($pack) . '" style="display:inline-block;margin:.25rem .5rem .25rem 0;padding:.6rem 1rem;background:#1a4d2e;color:#fff;text-decoration:none;border-radius:4px">Print packing slip</a>'
                    . '<a href="' . Helpers::e($inv) . '" style="display:inline-block;margin:.25rem 0;padding:.6rem 1rem;background:#333;color:#fff;text-decoration:none;border-radius:4px">Print invoice</a>'
                    . '</p>';
                $printLinksText = "Print packing slip: {$pack}\nPrint invoice: {$inv}\n";
            } catch (\Throwable) {
                // HMAC secret not configured
            }
        }

        $logo = $config->absoluteUrl('assets/img/logo-full.png');
        $totalsHtml = self::totalsHtml($order);

        $h1 = $forOwner ? 'New order' : 'Thank you for your order';

        $contactHtml = '<table style="width:100%;max-width:520px;border-collapse:collapse;margin:1rem 0;font-size:.95rem">'
            . self::row('Name', Helpers::e($name))
            . self::row('Email', Helpers::e($email))
            . ($phone !== '' ? self::row('Phone', Helpers::e($phone)) : '')
            . self::row('Fulfillment', Helpers::e($method))
            . '</table>'
            . $addrBlock;

        $html = '<!DOCTYPE html><html><body style="font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;line-height:1.5;color:#222;max-width:640px;margin:0 auto;padding:1rem">'
            . '<p style="text-align:center"><img src="' . Helpers::e($logo) . '" alt="" width="200" style="max-width:200px;height:auto"></p>'
            . '<h1 style="font-size:1.5rem;margin:1rem 0">' . Helpers::e($h1) . '</h1>'
            . '<p><strong>Order number:</strong> ' . Helpers::e($ref) . '</p>'
            . ($forOwner ? '<p>New paid order on ' . Helpers::e($config->siteName) . '.</p>' : '')
            . '<h2 style="font-size:1.1rem;margin:1.25rem 0 .5rem">Contact &amp; fulfillment</h2>'
            . $contactHtml
            . '<h2 style="font-size:1.1rem;margin:1.25rem 0 .5rem">Items</h2>'
            . '<table style="width:100%;border-collapse:collapse">' . $itemsHtml . '</table>'
            . $totalsHtml
            . $printLinksHtml
            . '<p style="margin-top:1.5rem;font-size:.9rem;color:#555">Questions? Call '
            . Helpers::e($config->supportPhone) . ' or email '
            . Helpers::e($config->siteEmail) . '.</p>'
            . '<p style="font-size:.85rem;color:#777">' . Helpers::e($config->siteName) . '</p>'
            . '</body></html>';

        $text = $h1 . "\n\n"
            . "Order number: {$ref}\n\n"
            . "Contact & fulfillment\n"
            . "Name: {$name}\n"
            . "Email: {$email}\n"
            . ($phone !== '' ? "Phone: {$phone}\n" : '')
            . "Fulfillment: {$method}\n"
            . self::formatAddressText($order)
            . "\nItems\n"
            . $itemsText
            . "\n"
            . self::totalsText($order)
            . "\n"
            . $printLinksText
            . "\nQuestions? {$config->supportPhone} / {$config->siteEmail}\n";

        return ['html' => $html, 'text' => $text];
    }

    private static function row(string $label, string $value): string
    {
        return '<tr><td style="padding:.35rem .5rem .35rem 0;vertical-align:top;color:#555;width:110px">' . Helpers::e($label)
            . '</td><td style="padding:.35rem 0;vertical-align:top">' . $value . '</td></tr>';
    }

    /** @param array<string,mixed> $order */
    private static function formatAddressBlock(array $order): string
    {
        $text = self::formatAddressText($order);
        if ($text === '') {
            return '';
        }

        return '<p style="white-space:pre-wrap;margin:.5rem 0 0">' . Helpers::e(trim($text)) . '</p>';
    }

    /** @param array<string,mixed> $order */
    private static function formatAddressText(array $order): string
    {
        if (((string) ($order['shipping_method'] ?? 'flat')) === 'pickup') {
            return '';
        }
        $rawAddr = $order['shipping_address_json'] ?? null;
        if (!is_string($rawAddr) || $rawAddr === '') {
            return '';
        }
        $a = json_decode($rawAddr, true);
        if (!is_array($a) || ($a['line1'] ?? '') === '') {
            return '';
        }
        $parts = array_filter([
            $a['line1'] ?? '',
            $a['line2'] ?? '',
            trim(($a['city'] ?? '') . ', ' . ($a['state'] ?? '') . ' ' . ($a['postal'] ?? '')),
        ]);

        return implode("\n", $parts) . "\n";
    }

    /** @param array<string,mixed> $order */
    private static function itemsHtml(array $order, bool $showMoney): string
    {
        $rows = '';
        foreach ($order['items'] ?? [] as $item) {
            $label = Helpers::e((string) ($item['name'] ?? 'Item'));
            $vname = trim((string) ($item['variation_name'] ?? ''));
            if ($vname !== '' && !in_array($vname, ['Default', 'Regular'], true)) {
                $label .= ' <span style="color:#666">(' . Helpers::e($vname) . ')</span>';
            }
            $note = Orders::formatLineNoteForDisplay((string) ($item['line_note'] ?? ''));
            if ($note !== '') {
                $label .= '<div style="color:#444;font-size:.9em;margin-top:.35rem;padding:.5rem;background:#f5f5f0;border-left:3px solid #1a4d2e;white-space:pre-wrap"><strong>Color selections</strong><br>'
                    . Helpers::e($note) . '</div>';
            }
            $money = $showMoney
                ? '<td style="padding:.5rem 0;text-align:right;vertical-align:top">'
                    . Helpers::e(Helpers::money((int) ($item['line_total_cents'] ?? 0))) . '</td>'
                : '';
            $rows .= '<tr><td style="padding:.5rem 0;vertical-align:top">' . $label
                . ' x ' . (int) ($item['quantity'] ?? 0) . '</td>' . $money . '</tr>';
        }

        return $rows;
    }

    /** @param array<string,mixed> $order */
    private static function itemsText(array $order): string
    {
        $lines = [];
        foreach ($order['items'] ?? [] as $item) {
            $line = (string) ($item['name'] ?? 'Item');
            $vname = trim((string) ($item['variation_name'] ?? ''));
            if ($vname !== '' && !in_array($vname, ['Default', 'Regular'], true)) {
                $line .= ' (' . $vname . ')';
            }
            $line .= ' x ' . (int) ($item['quantity'] ?? 0);
            $note = Orders::formatLineNoteForDisplay((string) ($item['line_note'] ?? ''));
            if ($note !== '') {
                $line .= "\n  Colors: " . str_replace("\n", "\n  ", $note);
            }
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    /** @param array<string,mixed> $order */
    private static function totalsHtml(array $order): string
    {
        return '<p style="margin:1rem 0">'
            . 'Subtotal: ' . Helpers::e(Helpers::money((int) ($order['subtotal_cents'] ?? 0))) . '<br>'
            . 'Shipping: ' . Helpers::e(Helpers::money((int) ($order['shipping_cents'] ?? 0))) . '<br>'
            . 'Tax: ' . Helpers::e(Helpers::money((int) ($order['tax_cents'] ?? 0))) . '<br>'
            . ((int) ($order['discount_cents'] ?? 0) > 0
                ? 'Discount: −' . Helpers::e(Helpers::money((int) $order['discount_cents'])) . '<br>'
                : '')
            . '<strong>Total: ' . Helpers::e(Helpers::money((int) ($order['total_cents'] ?? 0))) . '</strong>'
            . ' <span style="color:#1a4d2e">(Paid)</span></p>';
    }

    /** @param array<string,mixed> $order */
    private static function totalsText(array $order): string
    {
        $t = 'Subtotal: ' . Helpers::money((int) ($order['subtotal_cents'] ?? 0)) . "\n"
            . 'Shipping: ' . Helpers::money((int) ($order['shipping_cents'] ?? 0)) . "\n"
            . 'Tax: ' . Helpers::money((int) ($order['tax_cents'] ?? 0)) . "\n";
        if ((int) ($order['discount_cents'] ?? 0) > 0) {
            $t .= 'Discount: -' . Helpers::money((int) $order['discount_cents']) . "\n";
        }
        $t .= 'Total: ' . Helpers::money((int) ($order['total_cents'] ?? 0)) . ' (Paid)';

        return $t;
    }
}