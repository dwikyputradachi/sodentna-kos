<?php

namespace App\Actions;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** One transaction: payment + invoice paid + receipt. Double clicks cannot create a second payment. */
class RecordPayment
{
    public function handle(Invoice $invoice, array $d, User $by): Payment
    {
        return DB::transaction(function () use ($invoice, $d, $by) {
            $inv = Invoice::lockForUpdate()->findOrFail($invoice->id);
            if ($inv->status === 'paid') throw new DomainException('Tagihan ini sudah lunas.');
            if ($inv->status === 'void') throw new DomainException('Tagihan ini sudah dibatalkan.');

            if (\App\Models\RentalHandover::where('from_rental_id', $inv->rental_id)->exists() || ($inv->remainingDeposit() > 0 && \App\Models\DepositSettlement::where('rental_id', $inv->rental_id)->exists())) {
                throw new DomainException('Deposit sudah diselesaikan. Tagihan yang masih memuat deposit perlu diperiksa pengelola sebelum dicatat.');
            }

            if ($inv->pendingProof()->exists()) throw new DomainException('Periksa bukti transfer terlebih dahulu di tab Cek transfer.');

            if ((isset($d['expected_rent']) && (int) $d['expected_rent'] !== $inv->remainingRent())
                || (isset($d['expected_deposit']) && (int) $d['expected_deposit'] !== $inv->remainingDeposit())) {
                throw new DomainException('Sisa tagihan berubah. Muat ulang sebelum mencatat pembayaran.');
            }
            $rent = (int) ($d['rent_amount'] ?? $inv->remainingRent());
            $deposit = (int) ($d['deposit_amount'] ?? $inv->remainingDeposit());
            if ($rent < 0 || $deposit < 0 || $rent + $deposit <= 0
                || $rent > $inv->remainingRent() || $deposit > $inv->remainingDeposit()) {
                throw new DomainException('Nominal pembayaran harus sesuai sisa sewa dan deposit. Periksa kembali.');
            }
            if (isset($d['deposit_due_date']) && $deposit < $inv->remainingDeposit()) {
                $inv->update(['deposit_due_date' => $d['deposit_due_date']]);
            }
            $paidOn = Carbon::parse($d['paid_on'], 'Asia/Jakarta');

            $payment = Payment::create([
                'property_id' => $inv->property_id, 'invoice_id' => $inv->id, 'rental_id' => $inv->rental_id, 'amount' => $rent + $deposit,
                'rent_amount' => $rent, 'deposit_amount' => $deposit, 'method' => $d['method'], 'paid_on' => $paidOn,
                'recorded_by' => $by->id, 'note' => $d['note'] ?? null,
                'replaces_payment_id' => $d['replaces_payment_id'] ?? null,
                'remaining_rent_after' => $inv->remainingRent() - $rent,
                'remaining_deposit_after' => $inv->remainingDeposit() - $deposit,
                'deposit_due_snapshot' => $inv->deposit_due_date?->toDateString(),
            ]);
            $inv->refreshPaymentStatus();

            Receipt::create([
                'property_id' => $inv->property_id, 'payment_id' => $payment->id, 'number' => sprintf('%03d/KSA/%s', $payment->id, $paidOn->format('m/Y')),
                'token' => Str::random(40), 'issued_on' => $paidOn, 'note' => $d['receipt_note'] ?? null,
            ]);

            return $payment;
        });
    }
}
