<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Receipt;
use App\Support\Finance\PdfDocument;
use App\Support\Finance\ReceiptDocument;

/** Public receipt page behind the same unguessable token. No phone or identity number is shown. */
class ReceiptController extends Controller
{
    private function receipt(string $token): Receipt
    {
        return Receipt::withoutGlobalScopes()->where('token', $token)->firstOrFail();
    }

    public function show(string $token)
    {
        return view('site.receipt', ReceiptDocument::data($this->receipt($token)));
    }

    public function download(string $token)
    {
        $receipt = $this->receipt($token);

        return PdfDocument::download('site.receipt-pdf', ReceiptDocument::data($receipt), 'Kuitansi-'.$receipt->number);
    }
}
