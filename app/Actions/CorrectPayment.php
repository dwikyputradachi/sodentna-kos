<?php

namespace App\Actions;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/** The old receipt remains cancelled; the replacement is a new receipt, not a second cash receipt. */
class CorrectPayment
{
    public function handle(Payment $payment, array $data, User $by): Payment
    {
        return DB::transaction(function () use ($payment, $data, $by) {
            $lease = \App\Models\Rental::lockForUpdate()->findOrFail($payment->rental_id);
            $invoice = Invoice::lockForUpdate()->findOrFail($payment->invoice_id);
            $old = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($invoice->status === 'void' || $old->voided_at || $invoice->pendingProof()->exists()) {
                throw new DomainException('Pembayaran sudah berubah atau ada bukti yang menunggu pemeriksaan.');
            }
            if (\App\Models\RentalHandover::where('from_rental_id', $old->rental_id)->exists()
                || \App\Models\DepositSettlement::where('rental_id', $old->rental_id)->exists()) {
                throw new DomainException('Sewa ini sudah dialihkan atau deposit diselesaikan. Koreksi harus diperiksa terlebih dahulu.');
            }
            $note = $old->receipt?->note;
            app(VoidPayment::class)->handle($old, $data['reason'], $by);
            $new = app(RecordPayment::class)->handle($invoice->fresh(), $data + [
                'receipt_note' => $note, 'replaces_payment_id' => $old->id,
            ], $by);
            if ($invoice->kind === 'first' && $invoice->deposit_amount > 0 && $lease->status !== 'ended') {
                // Initial invoice is the agreed deposit; editing biodata never meant paying it.
                $lease->update(['deposit_amount' => $invoice->deposit_amount]);
            }
            // Preserve evidence for the same transfer, while the old payment remains auditable.
            if ($new->method === 'transfer') $old->proof()->update(['payment_id' => $new->id]);

            return $new;
        });
    }
}
