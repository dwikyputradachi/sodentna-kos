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
        return ! $rental->application_id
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

        return $rentals->mapWithKeys(function (Rental $rental) use ($billed, $paymentRows, $until) {
            $rows = $paymentRows->get($rental->id, collect());
            if (! $rental->application_id && ! $billed->has($rental->id) && $rows->isEmpty()) {
                $received = in_array($rental->status, ['active', 'pending_checkout', 'ended'], true)
                    && (! $until || $rental->start_date->toDateString() <= $until)
                    ? (int) $rental->deposit_amount : 0;
            } else {
                $received = (int) $rows->filter(fn ($pay) => ! $pay->voided_at
                    && (! $until || $pay->paid_on->toDateString() <= $until))->sum('deposit_amount');
            }
            return [$rental->id => $received];
        });
    }
}
