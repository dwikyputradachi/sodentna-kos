<?php

namespace App\Support\Finance;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Receipt;
use App\Support\Kos\Signature;
use App\Support\Settings;

class ReceiptDocument
{
    public static function data(Receipt $receipt, ?Payment $payment = null): array
    {
        $payment ??= Payment::withoutGlobalScopes()->where('property_id', $receipt->property_id)->findOrFail($receipt->payment_id);
        $invoice = $payment->relationLoaded('invoice') ? $payment->invoice : Invoice::withoutGlobalScopes()->with([
            'rental' => fn ($q) => $q->withoutGlobalScopes()->with([
                'tenant' => fn ($q) => $q->withoutGlobalScopes(), 'room' => fn ($q) => $q->withoutGlobalScopes(),
            ]),
        ])->where('property_id', $receipt->property_id)->findOrFail($payment->invoice_id);

        return [
            'r' => $receipt, 'p' => $payment, 'i' => $invoice,
            'property' => Property::findOrFail($receipt->property_id),
            'voided' => (bool) $payment->voided_at,
            'ownerSignature' => Signature::dataUri(Settings::get($receipt->property_id, 'owner_signature')),
            'ownerName' => Settings::get($receipt->property_id, 'owner_name', 'Hesty Susiana'),
        ];
    }
}
