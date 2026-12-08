<?php

declare(strict_types=1);

namespace Webstar\Shop;

/**
 * Builds packing slip / invoice HTML for browser print and PDF.
 */
final class OrderPrintRenderer
{
    /**
     * @param array{
     *   company_name?:string,
     *   address_line?:string,
     *   phone?:string,
     *   email?:string,
     *   css_href?:string,
     *   auto_print?:bool,
     *   show_toolbar?:bool,
     *   for_pdf?:bool
     * } $opts
     */
    public static function html(Config $config, array $order, string $type, array $opts = []): string
    {
        if (!OrderPrint::isValidType($type)) {
            throw new \InvalidArgumentException('Invalid print type');
        }

        $ref = Orders::displayReference($order);
        $isInvoice = $type === OrderPrint::TYPE_INVOICE;
        $docTitle = $isInvoice ? 'Invoice' : 'Packing slip';
        $name = Orders::customerDisplayName($order);
        $method = ((string) ($order['shipping_method'] ?? 'flat')) === 'pickup' ? 'Local pickup' : 'Shipping';

        $company = trim((string) ($opts['company_name'] ?? $config->siteName));
        $addressLine = trim((string) ($opts['address_line'] ?? ''));
        $phone = trim((string) ($opts['phone'] ?? $config->supportPhone));
        $email = trim((string) ($opts['email'] ?? $config->siteEmail));
        $cssHref = trim((string) ($opts['css_href'] ?? ''));
        $autoPrint = !empty($opts['auto_print']) && !$isInvoice;
        $showToolbar = array_key_exists('show_toolbar', $opts) ? (bool) $opts['show_toolbar'] : true;
        $forPdf = !empty($opts['for_pdf']);

        // Always embed stylesheet for PDF (Dompdf). Browser pages may also link the asset.
        $styleBlock = '<style>' . self::stylesheet($forPdf) . '</style>';
        if ($cssHref !== '' && !$forPdf) {
            $styleBlock = '<link rel="stylesheet" href="' . Helpers::e($cssHref) . '">' . $styleBlock;
        }

        $addrHtml = '';
        if ($method !== 'Local pickup' && !empty($order['shipping_address_json'])) {
            $a = json_decode((string) $order['shipping_address_json'], true);
            if (is_array($a) && ($a['line1'] ?? '') !== '') {
                $addrHtml = '<p class="order-print-address">'
                    . Helpers::e((string) ($a['line1'] ?? '')) . '<br>';
                if (!empty($a['line2'])) {
                    $addrHtml .= Helpers::e((string) $a['line2']) . '<br>';
                }
                $addrHtml .= Helpers::e(trim(($a['city'] ?? '') . ', ' . ($a['state'] ?? '') . ' ' . ($a['postal'] ?? '')))
                    . '</p>';
            }
        }

        $rows = '';
        foreach ($order['items'] ?? [] as $item) {
            $vn = trim((string) ($item['variation_name'] ?? ''));
            $vnHtml = ($vn !== '' && !in_array($vn, ['Default', 'Regular'], true))
                ? '<span class="muted"> (' . Helpers::e($vn) . ')</span>'
                : '';
            $note = Orders::formatLineNoteForDisplay((string) ($item['line_note'] ?? ''));
            $noteHtml = $note !== ''
                ? '<div class="order-print-colors"><strong>Color selections</strong><br>'
                    . nl2br(Helpers::e($note)) . '</div>'
                : '';
            $amountCell = $isInvoice
                ? '<td class="num">' . Helpers::e(Helpers::money((int) ($item['line_total_cents'] ?? 0))) . '</td>'
                : '';
            $rows .= '<tr><td>' . Helpers::e((string) ($item['name'] ?? 'Item')) . $vnHtml . $noteHtml
                . '</td><td>' . (int) ($item['quantity'] ?? 0) . '</td>' . $amountCell . '</tr>';
        }

        $totals = '';
        if ($isInvoice) {
            $totals = '<div class="order-print-totals">'
                . '<p>Subtotal: ' . Helpers::e(Helpers::money((int) ($order['subtotal_cents'] ?? 0))) . '</p>'
                . '<p>Shipping: ' . Helpers::e(Helpers::money((int) ($order['shipping_cents'] ?? 0))) . '</p>'
                . '<p>Tax: ' . Helpers::e(Helpers::money((int) ($order['tax_cents'] ?? 0))) . '</p>';
            if ((int) ($order['discount_cents'] ?? 0) > 0) {
                $totals .= '<p>Discount: −' . Helpers::e(Helpers::money((int) $order['discount_cents'])) . '</p>';
            }
            $totals .= '<p class="order-print-total"><strong>Total: '
                . Helpers::e(Helpers::money((int) ($order['total_cents'] ?? 0)))
                . '</strong> (Paid)</p></div>';
        }

        $toolbar = $showToolbar
            ? '<div class="order-print-toolbar no-print"><button type="button" onclick="window.print()">Print</button></div>'
            : '';

        $foot = !$isInvoice
            ? '<p class="order-print-foot muted">Pack each line as listed. Color selections are required for custom box builds.</p>'
            : '';

        $autoPrintScript = $autoPrint
            ? '<script>window.addEventListener("load",function(){setTimeout(function(){window.print();},200);});</script>'
            : '';

        $createdRaw = trim((string) ($order['created_at'] ?? ''));
        $createdDisplay = $createdRaw;
        if ($createdRaw !== '') {
            $ts = strtotime($createdRaw);
            if ($ts !== false) {
                $createdDisplay = date('M j, Y g:i A', $ts);
            }
        }

        $phoneEmail = trim($phone . ($phone !== '' && $email !== '' ? ' · ' : '') . $email);
        $logoSrc = self::logoSrc($config, $forPdf);
        $logoHtml = $logoSrc !== ''
            ? '<img class="order-print-logo" src="' . Helpers::e($logoSrc) . '" alt="' . Helpers::e($company) . '">'
            : '<strong class="order-print-logo-fallback">' . Helpers::e($company) . '</strong>';

        $inner = $toolbar
            . '<table class="order-print-header"><tr>'
            . '<td class="order-print-brand">'
            . $logoHtml
            . '<div class="order-print-contact">'
            . ($addressLine !== '' ? Helpers::e($addressLine) . '<br>' : '')
            . Helpers::e($phoneEmail)
            . '</div></td>'
            . '<td class="order-print-doc-meta">'
            . '<h1>' . Helpers::e($docTitle) . '</h1>'
            . '<p><strong>Order number:</strong> ' . Helpers::e($ref) . '</p>'
            . ($createdDisplay !== '' ? '<p><strong>Date:</strong> ' . Helpers::e($createdDisplay) . '</p>' : '')
            . '</td></tr></table>'
            . '<div class="order-print-ship"><h2>Customer</h2>'
            . '<p><strong>' . Helpers::e($name) . '</strong><br>'
            . Helpers::e((string) ($order['email'] ?? '')) . '<br>'
            . (!empty($order['phone']) ? Helpers::e((string) $order['phone']) . '<br>' : '')
            . '<span class="muted">' . Helpers::e($method) . '</span></p>'
            . $addrHtml
            . '</div>'
            . '<table class="order-print-lines"><thead><tr><th>Item</th><th>Qty</th>'
            . ($isInvoice ? '<th class="num">Amount</th>' : '')
            . '</tr></thead><tbody>' . $rows . '</tbody></table>'
            . $totals
            . $foot;

        // Dompdf ignores @page margins reliably — pad via a full-page table cell.
        if ($forPdf) {
            $body = '<table class="order-print-page" width="100%" cellspacing="0" cellpadding="0"><tr>'
                . '<td class="order-print-page-pad">' . $inner . '</td></tr></table>';
        } else {
            $body = '<div class="order-print-page-pad">' . $inner . '</div>';
        }

        return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<meta name="robots" content="noindex, nofollow">'
            . '<title>' . Helpers::e($docTitle) . ' — ' . Helpers::e($ref) . '</title>'
            . $styleBlock
            . '</head><body class="order-print">'
            . $body
            . $autoPrintScript
            . '</body></html>';
    }

    public static function stylesheet(bool $forPdf = false): string
    {
        $pad = $forPdf
            ? '.order-print-page-pad { padding: 54pt 54pt 54pt 54pt; }' // 0.75in
            : '.order-print-page-pad { padding: 0.65in; box-sizing: border-box; }';

        return <<<CSS
@page { size: letter; margin: 0.65in; }
html, body.order-print {
  margin: 0;
  padding: 0;
  font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
  font-size: 14px;
  line-height: 1.45;
  color: #111;
  background: #fff;
}
.order-print-page { width: 100%; border-collapse: collapse; }
{$pad}
.order-print-toolbar { margin-bottom: 1rem; }
.order-print-toolbar button { padding: 0.5rem 1rem; font-size: 1rem; cursor: pointer; }
.order-print-header {
  width: 100%;
  border-collapse: collapse;
  border-bottom: 2px solid #1a4d2e;
  margin-bottom: 12pt;
}
.order-print-header td {
  vertical-align: top;
  padding: 0 0 10pt 0;
}
.order-print-brand { width: 58%; }
.order-print-doc-meta {
  width: 42%;
  text-align: right;
}
.order-print-logo {
  display: block;
  max-width: 220pt;
  max-height: 64pt;
  width: auto;
  height: auto;
  margin: 0 0 8pt 0;
}
.order-print-logo-fallback {
  display: block;
  font-size: 16pt;
  margin-bottom: 6pt;
}
.order-print-contact {
  font-size: 10pt;
  color: #444;
  line-height: 1.4;
}
.order-print-doc-meta h1 {
  font-size: 18pt;
  margin: 0 0 6pt;
  text-transform: uppercase;
  letter-spacing: 0.02em;
}
.order-print-doc-meta p { margin: 2pt 0; font-size: 11pt; }
.order-print-ship h2 {
  font-size: 11pt;
  margin: 0 0 4pt;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #444;
}
.order-print-lines { width: 100%; border-collapse: collapse; margin: 12pt 0; }
.order-print-lines th,
.order-print-lines td {
  border-bottom: 1px solid #ddd;
  padding: 6pt 4pt;
  vertical-align: top;
  text-align: left;
}
.order-print-lines th.num,
.order-print-lines td.num { text-align: right; white-space: nowrap; }
.order-print-colors {
  margin-top: 4pt;
  padding: 6pt 8pt;
  background: #f6f6f0;
  border-left: 3px solid #1a4d2e;
  font-size: 12pt;
  white-space: pre-wrap;
}
.order-print-totals { margin-left: auto; width: 220pt; text-align: right; }
.order-print-totals p { margin: 2pt 0; }
.order-print-total {
  font-size: 12pt;
  margin-top: 6pt !important;
  padding-top: 6pt;
  border-top: 1px solid #ccc;
}
.muted { color: #555; }
.order-print-foot { margin-top: 16pt; font-size: 11pt; }
@media print {
  .no-print { display: none !important; }
  .order-print-page-pad { padding: 0.5in !important; }
}
CSS;
    }

    private static function logoSrc(Config $config, bool $forPdf): string
    {
        // Browser print can use the transparent PNG.
        if (!$forPdf) {
            return $config->absoluteUrl('assets/img/logo-full.png');
        }

        // Dompdf: prefer committed white-background JPEG (no GD required).
        $candidates = [];
        $sqlite = trim($config->sqlitePath);
        if ($sqlite !== '') {
            $root = dirname($sqlite, 2);
            $candidates[] = $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'logo-print.jpg';
            $candidates[] = $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'logo-full.png';
        }
        foreach ($candidates as $path) {
            $real = realpath($path);
            if ($real === false || !is_file($real)) {
                continue;
            }
            $bytes = @file_get_contents($real);
            if ($bytes === false || $bytes === '') {
                continue;
            }
            $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
            if ($ext === 'jpg' || $ext === 'jpeg') {
                return 'data:image/jpeg;base64,' . base64_encode($bytes);
            }
            // Transparent PNG needs GD in Dompdf — convert when available.
            $jpeg = self::pngFileToJpegDataUri($real);
            if ($jpeg !== '') {
                return $jpeg;
            }
        }

        return $config->absoluteUrl('assets/img/logo-print.jpg');
    }

    private static function pngFileToJpegDataUri(string $path): string
    {
        if (!extension_loaded('gd') || !function_exists('imagecreatefrompng')) {
            return '';
        }
        $src = @imagecreatefrompng($path);
        if ($src === false) {
            return '';
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w < 1 || $h < 1) {
            imagedestroy($src);

            return '';
        }
        $dst = imagecreatetruecolor($w, $h);
        if ($dst === false) {
            imagedestroy($src);

            return '';
        }
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $w, $h, $white);
        imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
        imagedestroy($src);

        ob_start();
        imagejpeg($dst, null, 90);
        $jpeg = ob_get_clean();
        imagedestroy($dst);
        if (!is_string($jpeg) || $jpeg === '') {
            return '';
        }

        return 'data:image/jpeg;base64,' . base64_encode($jpeg);
    }
}
