<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\CheckoutDamage;
use App\Models\DepositSettlement;
use App\Models\Property;
use App\Models\Rental;
use App\Support\Kos\Signature;
use App\Support\Finance\PdfDocument;
use App\Support\Settings;

/** Public refund receipt behind an unguessable token. No phone number or identity number is shown. */
class DepositReceiptController extends Controller
{
    private function data(string $token): array
    {
        $s = DepositSettlement::withoutGlobalScopes()->where('token', $token)->firstOrFail();
        $rental = Rental::withoutGlobalScopes()->with([
            'tenant' => fn ($q) => $q->withoutGlobalScopes(),
            'room' => fn ($q) => $q->withoutGlobalScopes(),
        ])->findOrFail($s->rental_id);

        return [
            's' => $s,
            'rental' => $rental,
            'property' => Property::findOrFail($s->property_id),
            'damages' => CheckoutDamage::withoutGlobalScopes()->where('checkout_id', $s->checkout_id)->orderBy('id')->get(),
            'ownerSignature' => Signature::dataUri(Settings::get($s->property_id, 'owner_signature')),
            'ownerName' => Settings::get($s->property_id, 'owner_name', 'Hesty Susiana'),
        ];
    }

    public function show(string $token)
    {
        return view('site.deposit-receipt', $this->data($token));
    }

    public function download(string $token)
    {
        $data = $this->data($token);
        return PdfDocument::download('site.deposit-receipt-pdf', $data, 'Kuitansi-Deposit-'.($data['s']->number ?? $data['s']->id));
    }
}