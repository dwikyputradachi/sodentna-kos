<?php

namespace App\Support\Finance;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Rental;
use Illuminate\Support\Collection;

/** Booked deposits and deposits received are distinct. Existing manual/Excel rentals
 * without any deposit invoice retain their recorded opening balance. */
final class DepositBalance
{
    public static function legacy(Rental $rental): bool
    {
        return ! $rental->incomingHandover()->exists() && ! $rental->outgoingHandover()->exists() && ! $rental->application_id
            && ! Invoice::withoutGlobalScopes()->where('property_id', $rental->property_id)->where('rental_id', $rental->id)->where('deposit_amount', '>', 0)->exists()
            && ! Payment::withoutGlobalScopes()->where('property_id', $rental->property_id)->where('rental_id', $rental->id)->where('deposit_amount', '>', 0)->exists();
    }

    public static function received(Rental $rental, ?string $until = null): int
    {
        return self::forRentals(collect([$rental]), $until)[$rental->id];
    }

    /** Compute balances in bulk for dashboards and reports instead of queries per tenant. */
    public static function forRentals(Collection $rentals, ?string $until = null): Collection
    {
        if ($rentals->isEmpty()) return collect();
        $ids = $rentals->pluck('id');
        $billed = Invoice::withoutGlobalScopes()->whereIn('rental_id', $ids)
            ->where('deposit_amount', '>', 0)->distinct()->pluck('rental_id')->flip();
        $paymentRows = Payment::withoutGlobalScopes()->whereIn('rental_id', $ids)
            ->where('deposit_amount', '>', 0)->get(['rental_id','deposit_amount','paid_on','voided_at'])->groupBy('rental_id');

        $transfers = \App\Models\RentalHandover::withoutGlobalScopes()->where(fn ($q) => $q->whereIn('from_rental_id', $ids)->orWhereIn('to_rental_id', $ids))->get();
        $incoming = $transfers->keyBy('to_rental_id');
        $outgoing = $transfers->keyBy('from_rental_id');

        return $rentals->mapWithKeys(function (Rental $rental) use ($billed, $paymentRows, $until, $incoming, $outgoing) {
            $rows = $paymentRows->get($rental->id, collect());
            if (!$incoming->has($rental->id) && ! $rental->application_id && ! $billed->has($rental->id) && $rows->isEmpty()) {
                $received = in_array($rental->status, ['active', 'pending_checkout', 'ended'], true)
                    && (! $until || $rental->start_date->toDateString() <= $until)
                    ? (int) $rental->deposit_amount : 0;
            } else {
                $received = (int) $rows->filter(fn ($pay) => ! $pay->voided_at
                    && (! $until || $pay->paid_on->toDateString() <= $until))->sum('deposit_amount');
            }
            $in = $incoming->get($rental->id);
            $out = $outgoing->get($rental->id);
            if ($in && (!$until || $in->handed_over_on->toDateString() <= $until)) $received += (int) $in->deposit_amount;
            if ($out && (!$until || $out->handed_over_on->toDateString() <= $until)) $received -= (int) $out->deposit_amount;
            return [$rental->id => max(0, $received)];
        });
    }
}
