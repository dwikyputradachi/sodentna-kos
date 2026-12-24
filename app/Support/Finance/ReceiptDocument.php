<?php

namespace App\Support\Finance;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Receipt;
use App\Support\BillingSchedule;
use App\Support\Kos\Signature;
use App\Support\Kos\Terbilang;
use App\Support\Owner\Fmt;
use App\Support\Site\DemoSite;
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

        $property = Property::findOrFail($receipt->property_id);
        $isSodentna = $property->slug === 'kartini-6' || str_contains(strtolower($property->name), 'sodentna');
        $address = $property->address;
        // The original live property was imported with only city/province.
        // Preserve complete addresses, and do not replace another property's address.
        $shortAddress = strtolower(trim(preg_replace('/[\s,]+/', ' ', (string) $address)));
        if ($isSodentna && in_array($shortAddress, ['', 'batam', 'kota batam', 'batam kepulauan riau', 'kota batam kepulauan riau'], true)) {
            $address = DemoSite::ADDRESS;
        }
        $phone = $property->phone ?: ($isSodentna ? DemoSite::WA : null);
        if ($phone === DemoSite::WA) {
            $phone = '0813 6444 9270';
        }

        // Monthly period_end is inclusive in billing; the printed TMT uses the
        // next anniversary (e.g. 3 December through 3 January). Daily ends are
        // already the checkout date. First monthly bills may have no period_end.
        $start = $invoice->period_start;
        $end = $invoice->period_end?->copy();
        if ($invoice->kind !== 'daily') {
            $end = $end?->addDay() ?? BillingSchedule::nextAfter(
                $start, (int) ($invoice->rental->billing_anchor_day ?: $start->day)
            );
        }
        $period = $end
            ? Fmt::date($start, $start->year === $end->year ? 'j F' : 'j F Y').' sd '.Fmt::date($end, 'j F Y')
            : Fmt::date($start, 'j F Y');

        return [
            'r' => $receipt, 'p' => $payment, 'i' => $invoice,
            'property' => $property,
            'receiptAddress' => $address,
            'receiptPhone' => $phone,
            'receiptPropertyName' => $isSodentna ? 'Kos Sodentna' : $property->name,
            'receiptPeriod' => $period,
            'receiptPaidDate' => Fmt::date($payment->paid_on, 'j F Y'),
            'receiptWords' => ucwords(Terbilang::rupiah((int) $payment->amount)),
            'voided' => (bool) $payment->voided_at,
            'ownerSignature' => Signature::dataUri(Settings::get($receipt->property_id, 'owner_signature')),
            'ownerName' => Settings::get($receipt->property_id, 'owner_name', 'Hesty Susiana'),
        ];
    }
}
