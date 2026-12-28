<?php

namespace App\Actions;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Correction without deleting: the payment stays in the books (marked cancelled) and the invoice is payable again. */
class VoidPayment
{
    public function handle(Payment $payment, string $reason, User $by): void
    {
        DB::transaction(function () use ($payment, $reason, $by) {
            // Match the invoice-first lock used by recording and checkout settlement.
            Invoice::lockForUpdate()->findOrFail($payment->invoice_id);
            $p = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($p->voided_at) throw new DomainException('Pembayaran ini sudah dibatalkan.');

            if ($p->deposit_amount > 0 && \App\Models\DepositSettlement::where('rental_id', $p->rental_id)->exists()) {
                throw new DomainException('Deposit sudah diselesaikan. Hubungi pengelola untuk koreksi pembayaran ini.');
            }
            $p->update(['voided_at' => now(), 'void_reason' => $reason, 'voided_by' => $by->id]);
            Invoice::whereKey($p->invoice_id)->update(['status' => 'unpaid', 'paid_at' => null]);
        });
    }
}
