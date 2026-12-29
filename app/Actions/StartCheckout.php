<?php

namespace App\Actions;

use App\Models\Checkout;
use App\Models\DepositSettlement;
use App\Models\Rental;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class StartCheckout
{
    public function handle(Rental $rental, ?string $plannedEnd, User $by): Checkout
    {
        return DB::transaction(function () use ($rental, $plannedEnd, $by) {
            $r = Rental::lockForUpdate()->findOrFail($rental->id);
            if ($r->outgoingHandover()->exists()) throw new DomainException('Deposit sudah dialihkan ke penghuni pengganti.');
            $leftWithoutSettlement = $r->status === 'ended' && ! DepositSettlement::where('rental_id', $r->id)->exists();
            if (! in_array($r->status, ['active', 'pending_checkout'], true) && ! $leftWithoutSettlement) throw new DomainException('Hanya sewa berjalan, atau penghuni yang sudah keluar tetapi depositnya belum diselesaikan, yang dapat diproses.');

            $existing = Checkout::where('rental_id', $r->id)->first();
            if ($existing) {
                if ($existing->status === 'draft') return $existing; // double click / reopen
                throw new DomainException('Proses keluar untuk sewa ini sudah selesai.');
            }

            $c = Checkout::create(['property_id' => $r->property_id, 'rental_id' => $r->id, 'status' => 'draft',
                'planned_end' => $plannedEnd ?: ($r->end_date?->toDateString() ?? now('Asia/Jakarta')->toDateString()), 'started_by' => $by->id]);
            if ($r->status !== 'ended') $r->update(['status' => 'pending_checkout']); // stops new monthly invoices

            return $c;
        });
    }

    public function cancel(Checkout $checkout): void
    {
        DB::transaction(function () use ($checkout) {
            $c = Checkout::lockForUpdate()->findOrFail($checkout->id);
            if ($c->status !== 'draft') throw new DomainException('Proses keluar yang sudah selesai tidak dapat dibatalkan.');

            Rental::whereKey($c->rental_id)->where('status', 'pending_checkout')->update(['status' => 'active']);
            $c->delete(); // damages cascade
        });
    }
}
