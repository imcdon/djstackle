<?php

declare(strict_types=1);

namespace Webstar\Shop;

use PHPMailer\PHPMailer\PHPMailer;

final class Mailer
{
    public function __construct(private readonly Config $config)
    {
    }

    public static function make(Config $config): self
    {
        return new self($config);
    }

    /**
     * @param list<string> $cc
     * @param list<array{filename:string,bytes:string,mime?:string}> $attachments
     */
    public function send(
        string $to,
        string $subject,
        string $htmlBody,
        ?string $textBody = null,
        array $cc = [],
        array $attachments = [],
    ): bool {
        if ($to === '') {
            return false;
        }

        $ccAddrs = [];
        $toLower = strtolower(trim($to));
        $seen = [$toLower => true];
        foreach ($cc as $addr) {
            if (!is_string($addr)) {
                continue;
            }
            $normalized = strtolower(trim($addr));
            if ($normalized === '' || isset($seen[$normalized]) || !filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $seen[$normalized] = true;
            $ccAddrs[] = $normalized;
        }

        // Demo / local: write to data/mail.log when SMTP is not configured
        if (empty($this->config->smtp['host'] ?? null)) {
            $logDir = dirname($this->config->sqlitePath);
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0775, true);
            }
            $ccPart = $ccAddrs !== [] ? ' CC:' . implode(',', $ccAddrs) : '';
            $attPart = $attachments !== []
                ? ' ATTACH:' . implode(',', array_map(static fn (array $a): string => $a['filename'], $attachments))
                : '';
            $entry = sprintf(
                "[%s] TO:%s%s%s SUBJECT:%s\n%s\n\n",
                date('c'),
                $to,
                $ccPart,
                $attPart,
                $subject,
                $textBody ?? strip_tags($htmlBody)
            );
            file_put_contents($logDir . '/mail.log', $entry, FILE_APPEND);
            return true;
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = (string) $this->config->smtp['host'];
            $mail->Port = (int) ($this->config->smtp['port'] ?? 587);
            $mail->SMTPAuth = true;
            $mail->Username = (string) ($this->config->smtp['user'] ?? '');
            $mail->Password = (string) ($this->config->smtp['pass'] ?? '');
            $mail->SMTPSecure = (string) ($this->config->smtp['secure'] ?? PHPMailer::ENCRYPTION_STARTTLS);
            $mail->setFrom($this->config->mailFrom, $this->config->mailFromName);
            $replyTo = trim($this->config->ownerEmail !== '' ? $this->config->ownerEmail : $this->config->siteEmail);
            if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($replyTo, $this->config->siteName);
            }
            $mail->addAddress($to);
            foreach ($ccAddrs as $ccAddr) {
                $mail->addCC($ccAddr);
            }
            foreach ($attachments as $attachment) {
                $filename = (string) ($attachment['filename'] ?? 'attachment.bin');
                $bytes = (string) ($attachment['bytes'] ?? '');
                if ($bytes === '') {
                    continue;
                }
                $mime = (string) ($attachment['mime'] ?? 'application/octet-stream');
                $mail->addStringAttachment($bytes, $filename, PHPMailer::ENCODING_BASE64, $mime);
            }
            $mail->Subject = $subject;
            $mail->isHTML(true);
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody ?? strip_tags($htmlBody);
            $mail->send();
            return true;
        } catch (\Throwable $e) {
            $logDir = dirname($this->config->sqlitePath);
            file_put_contents(
                $logDir . '/mail.log',
                '[' . date('c') . '] ERROR ' . $e->getMessage() . "\n",
                FILE_APPEND
            );
            return false;
        }
    }

    public function sendOwnerNotification(string $subject, string $htmlBody, ?string $textBody = null): bool
    {
        $to = trim($this->config->ownerEmail !== '' ? $this->config->ownerEmail : $this->config->siteEmail);
        if ($to === '') {
            return false;
        }
        return $this->send($to, $subject, $htmlBody, $textBody, $this->config->ownerEmailCc);
    }

    public function magicLink(string $email, string $url): void
    {
        $html = '<p>Sign in to ' . Helpers::e($this->config->siteName) . ':</p>'
            . '<p><a href="' . Helpers::e($url) . '">Click to sign in</a></p>'
            . '<p>This link expires in 15 minutes. If you did not request it, ignore this email.</p>';
        $this->send($email, 'Your sign-in link', $html);
    }

    public function abandonedCart(string $email, string $restoreUrl, int $hours): void
    {
        $html = '<p>You left items in your cart at ' . Helpers::e($this->config->siteName) . '.</p>'
            . '<p><a href="' . Helpers::e($restoreUrl) . '">Return to your cart</a></p>'
            . '<p><small>Reminder after ' . (int) $hours . ' hours. '
            . '<a href="' . Helpers::e($restoreUrl . '&unsubscribe=1') . '">Unsubscribe</a></small></p>';
        $this->send($email, 'You left something in your cart', $html);
    }

    public function backInStock(string $email, string $productName, string $productUrl): void
    {
        $html = '<p>' . Helpers::e($productName) . ' is back in stock.</p>'
            . '<p><a href="' . Helpers::e($productUrl) . '">View product</a></p>';
        $this->send($email, $productName . ' is back in stock', $html);
    }

    /**
     * Customer order confirmation (Square Payments API does not auto-email receipts).
     *
     * @param array{
     *   order_number:string,email:string,total_cents:int,subtotal_cents?:int,
     *   shipping_cents?:int,tax_cents?:int,discount_cents?:int,
     *   shipping_method?:string,shipping_name?:?string,phone?:?string,
     *   shipping_address_json?:?string,
     *   items?:list<array{name:string,variation_name?:?string,quantity:int|string,line_total_cents:int|string,line_note?:?string}>
     * } $order
     */
    public function orderConfirmation(array $order): void
    {
        $to = strtolower(trim((string) ($order['email'] ?? '')));
        if ($to === '') {
            return;
        }
        $ref = Orders::displayReference($order);
        $built = OrderEmail::build($this->config, $order, false);
        $attachments = $this->orderPrintAttachments($order, $ref);
        $this->send(
            $to,
            'Order Confirmation: Order number ' . $ref,
            $built['html'],
            $built['text'],
            [],
            $attachments,
        );
    }

    /**
     * Notify the store owner of a new paid order.
     *
     * @param array<string,mixed> $order
     */
    public function ownerNewOrder(array $order): void
    {
        $ref = Orders::displayReference($order);
        $built = OrderEmail::build($this->config, $order, true);
        $this->sendOwnerNotification('New Order (' . $ref . ')', $built['html'], $built['text']);
    }

    /**
     * @param array<string,mixed> $order
     * @return list<array{filename:string,bytes:string,mime:string}>
     */
    private function orderPrintAttachments(array $order, string $ref): array
    {
        $safeRef = preg_replace('/[^A-Za-z0-9_-]+/', '-', $ref) ?: 'order';
        $out = [];
        try {
            $packing = OrderPrintPdf::generate($this->config, $order, OrderPrint::TYPE_PACKING);
            if ($packing !== '') {
                $out[] = [
                    'filename' => 'packing-slip-' . $safeRef . '.pdf',
                    'bytes' => $packing,
                    'mime' => 'application/pdf',
                ];
            }
            $invoice = OrderPrintPdf::generate($this->config, $order, OrderPrint::TYPE_INVOICE);
            if ($invoice !== '') {
                $out[] = [
                    'filename' => 'invoice-' . $safeRef . '.pdf',
                    'bytes' => $invoice,
                    'mime' => 'application/pdf',
                ];
            }
        } catch (\Throwable $e) {
            $logDir = dirname($this->config->sqlitePath);
            @file_put_contents(
                $logDir . '/mail.log',
                '[' . date('c') . '] PDF attach skipped: ' . $e->getMessage() . "\n",
                FILE_APPEND
            );
        }

        return $out;
    }
}
