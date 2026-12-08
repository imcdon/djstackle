<?php

declare(strict_types=1);

namespace Webstar\Shop;

use Dompdf\Dompdf;
use Dompdf\Options;

final class OrderPrintPdf
{
    /**
     * @param array{company_name?:string,address_line?:string,phone?:string,email?:string} $branding
     */
    public static function generate(Config $config, array $order, string $type, array $branding = []): string
    {
        $html = OrderPrintRenderer::html($config, $order, $type, array_merge($branding, [
            'show_toolbar' => false,
            'auto_print' => false,
            'for_pdf' => true,
        ]));

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('defaultMediaType', 'print');
        $options->set('isFontSubsettingEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        return $dompdf->output() ?? '';
    }
}
