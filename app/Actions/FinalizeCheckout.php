<?php

namespace App\Actions;

use App\Models\Checkout;
use App\Models\CheckoutDamage;
use App\Models\DepositSettlement;
use App\Models\Invoice;
use App\Models\Rental;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One transaction: settlement record (with receipt number + public token), rental ended, room released,
 * tenant becomes alumnus, future unpaid invoices cancelled. A second click finds the checkout already done.
 */
class FinalizeCheckout
{
    public function handle(Checkout $checkout, array $d, User $by): DepositSettlement
    {
        return DB::transaction(function () use ($checkout, $d, $by) {
            $c = Checkout::lockForUpdate()->findOrFail($checkout->id);
            if ($c->status !== 'draft') throw new DomainException('Proses keluar ini sudah diselesaikan.');

            $rental = Rental::lockForUpdate()->findOrFail($c->rental_id);
            $wasEnded = $rental->status === 'ended';
            $end = $wasEnded ? Carbon::parse($rental->end_date->toDateString(), 'Asia/Jakarta') : Carbon::parse($d['end_date'], 'Asia/Jakarta');
            if ($end->lt($rental->start_date)) throw new DomainException('Tanggal keluar tidak boleh sebelum tanggal masuk.');

            $arrears = Invoice::where('rental_id', $rental->id)->where('status', 'unpaid')->whereDate('due_date', '<=', $end->toDateString())->count();
            if ($arrears > 0 && empty($d['ack_arrears'])) {
                throw new DomainException('Masih ada ' . $arrears . ' tagihan belum dibayar sampai tanggal keluar. Centang konfirmasi bila tetap ingin menyelesaikan.');
            }

            // Materialize planned maintenance deductions exactly once into the permanent settlement.
            $pending = \App\Support\Finance\MaintenanceDeposit::pending($rental->id);
            foreach ($pending as $entry) {
                $ticket = $entry['record'];
                CheckoutDamage::updateOrCreate(['checkout_id' => $c->id, 'maintenance_record_id' => $ticket->id], [
                    'property_id' => $c->property_id, 'description' => $ticket->title.' ('.$ticket->code().')',
                    'cost' => $entry['amount'], 'created_by' => $by->id,
                ]);
            }
            $deposit = (int) $rental->deposit_amount;
            $damage = (int) CheckoutDamage::where('checkout_id', $c->id)->sum('cost');
            $deducted = min($damage, $deposit);
            $refund = $deposit - $deducted;
            if ($refund > 0 && empty($d['method'])) throw new DomainException('Pilih cara pengembalian deposit (tunai atau transfer).');

            $settledOn = Carbon::parse($d['settled_on'], 'Asia/Jakarta');
            $s = DepositSettlement::create(['property_id' => $c->property_id, 'rental_id' => $rental->id, 'checkout_id' => $c->id, 'deposit_amount' => $deposit,
                'deducted' => $deducted, 'refund' => $refund, 'shortfall' => max(0, $damage - $deposit), 'method' => $refund > 0 ? $d['method'] : null,
                'settled_on' => $settledOn, 'token' => Str::random(40), 'recorded_by' => $by->id]);
            $s->update(['number' => sprintf('%03d/KSA-K/%s', $s->id, $settledOn->format('m/Y'))]);

            if (! $wasEnded) app(EndRental::class)->handle($rental, $end->toDateString(), $d['room_status'], 'Proses keluar ' . $s->number, $by);

            // Bills for periods after the move-out date no longer apply (kept in history as cancelled).
            Invoice::where('rental_id', $rental->id)->where('status', 'unpaid')->whereDate('due_date', '>', $end->toDateString())
                ->update(['status' => 'void', 'void_reason' => 'Sewa berakhir']);

            $c->update(['status' => 'done', 'finalized_at' => now()]);

            return $s;
        });
    }
}
