<?php

namespace App\Support\Finance;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class PdfDocument
{
    public static function render(string $view, array $data): string
    {
        abort_unless(class_exists(Dompdf::class), 503, 'Fitur PDF belum terpasang. Hubungi pengelola teknis.');
        $logo = public_path('images/logo-mono-black.png');
        $data['pdfLogo'] = is_readable($logo) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logo)) : null;
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        // The payment receipt follows Bu Hesty's wide paper template. Other documents stay portrait.
        $pdf->setPaper('A4', $view === 'site.receipt-pdf' ? 'landscape' : 'portrait');
        $pdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $pdf->render();

        return $pdf->output();
    }

    public static function filename(string $value): string
    {
        return substr(trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $value), '-'), 0, 80) ?: 'Dokumen';
    }

    public static function download(string $view, array $data, string $filename): Response
    {
        return response(self::render($view, $data), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.self::filename($filename).'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
