<?php

namespace App\Http\Controllers;

use App\Actions\RecordPayment;
use App\Models\Invoice;
use App\Models\Rental;
use App\Models\Tenant;
use App\Models\TransferProof;
use App\Support\BillingSchedule;
use App\Support\CurrentProperty;
use App\Support\Whatsapp\AutoMessenger;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class TransferProofController extends Controller
{
    private function ownInvoice(Request $request, Invoice $invoice): void
    {
        $tenant = Tenant::where('user_id', $request->user()->id)->latest('id')->firstOrFail();
        abort_unless((int) $invoice->property_id === (int) $tenant->property_id
            && $invoice->rental()->where('tenant_id', $tenant->id)->exists(), 404);
    }

    public function store(Request $request, Invoice $invoice)
    {
        $this->ownInvoice($request, $invoice);
        abort_unless(TransferProof::bankReady($invoice->property_id), 403);
        $request->validate([
            'proof' => ['bail', 'required', 'file', 'max:4096', 'mimes:jpg,jpeg,png', 'image', 'dimensions:max_width=4096,max_height=4096'],
        ], [
            'proof.required' => 'Pilih foto bukti transfer dahulu.',
            'proof.max' => 'Ukuran bukti maksimal 4 MB.',
            'proof.*' => 'Pilih JPG atau PNG yang dapat dibuka, maksimal 4 MB dan 4096 piksel per sisi.',
        ]);

        $file = $request->file('proof');
        $path = 'transfer-proofs/'.$invoice->property_id.'/'.Str::uuid().'.'.$file->extension();
        $disk = Storage::disk('local');

        try {
            DB::transaction(function () use ($invoice, $request, $file, $path, $disk) {
                $lease = Rental::lockForUpdate()->findOrFail($invoice->rental_id);
                $bill = Invoice::lockForUpdate()->findOrFail($invoice->id);
                $this->ownInvoice($request, $bill);
                abort_unless((int) $bill->rental_id === $lease->id, 409);
                if ($lease->status === 'ended' || $bill->status !== 'unpaid' || $bill->pendingProof()->exists()) {
                    throw ValidationException::withMessages(['proof' => 'Tagihan sudah diproses atau sewa berakhir. Periksa status terbaru sebelum mengirim.']);
                }
                if (! $disk->putFileAs(dirname($path), $file, basename($path), 'private')) {
                    throw ValidationException::withMessages(['proof' => 'Bukti belum tersimpan. Silakan coba lagi.']);
                }
                TransferProof::create(['invoice_id' => $bill->id, 'property_id' => $bill->property_id,
                    'submitted_by' => $request->user()->id, 'path' => $path]);
            });
        } catch (Throwable $e) {
            $disk->delete($path);
            throw $e;
        }

        return redirect(route('tenant.bills').'#tagihan-'.$invoice->id)
            ->with('proof_ok', 'Bukti terkirim. Tunggu pemeriksaan Pengelola. Tidak perlu mengirim lewat WhatsApp.');
    }

    public function show(Request $request, TransferProof $proof)
    {
        $invoice = $proof->invoice()->firstOrFail();
        abort_unless((int) $proof->property_id === CurrentProperty::id()
            && (int) $invoice->property_id === (int) $proof->property_id, 404);
        if (! $request->user()->isStaff()) {
            $this->ownInvoice($request, $invoice);
            abort_unless((int) $proof->submitted_by === $request->user()->id, 404);
        }
        $disk = Storage::disk('local');
        abort_unless($disk->exists($proof->path), 404);

        $method = $request->boolean('unduh') ? 'download' : 'response';
        return $disk->{$method}($proof->path, 'bukti-transfer.'.pathinfo($proof->path, PATHINFO_EXTENSION), [
            'Content-Type' => str_ends_with($proof->path, '.png') ? 'image/png' : 'image/jpeg',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ]);
    }

    public function review(Request $request, TransferProof $proof, RecordPayment $action)
    {
        abort_unless($request->user()->isStaff() && (int) $proof->property_id === CurrentProperty::id(), 403);
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'paid_on' => ['exclude_unless:decision,approve', 'required', 'date_format:Y-m-d', 'before_or_equal:'.Carbon::today(BillingSchedule::TZ)->toDateString()],
            'checked' => ['exclude_unless:decision,approve', 'accepted'],
            'receipt_note' => ['exclude_unless:decision,approve', 'nullable', 'string', 'max:200'],
            'rent_amount' => ['exclude_unless:decision,approve', 'sometimes', 'required', 'integer', 'min:0'],
            'deposit_amount' => ['exclude_unless:decision,approve', 'sometimes', 'required', 'integer', 'min:0'],
            'expected_rent' => ['exclude_unless:decision,approve', 'sometimes', 'required', 'integer', 'min:0'],
            'expected_deposit' => ['exclude_unless:decision,approve', 'sometimes', 'required', 'integer', 'min:0'],
            'deposit_due_date' => ['exclude_unless:decision,approve', 'nullable', 'date_format:Y-m-d', 'after_or_equal:paid_on'],
            'reason' => ['exclude_unless:decision,reject', 'required', 'string', 'max:200'],
        ], ['checked.accepted' => 'Cocokkan dana masuk di mutasi rekening terlebih dahulu.',
            'reason.required' => 'Tuliskan alasan agar penghuni tahu apa yang perlu diperbaiki.',
            'paid_on.*' => 'Pilih tanggal dana masuk paling lambat hari ini.']);

        try {
            $payment = DB::transaction(function () use ($proof, $request, $action, $data) {
                $invoice = Invoice::lockForUpdate()->findOrFail($proof->invoice_id);
                $row = $invoice->pendingProof()->whereKey($proof->id)->lockForUpdate()->first();
                if (! $row || $invoice->status !== 'unpaid') {
                    throw new DomainException('Bukti sudah diproses. Periksa status terbaru.');
                }
                $approve = $data['decision'] === 'approve';
                if ($approve && ! Storage::disk('local')->exists($row->path)) {
                    throw new DomainException('File bukti tidak ditemukan. Periksa penyimpanan sebelum menyetujui.');
                }
                $row->update(['status' => $approve ? 'approved' : 'rejected', 'open_slot' => null,
                    'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'reason' => $data['reason'] ?? null]);
                if (! $approve) {
                    return null;
                }
                $payment = $action->handle($invoice, $data + ['method' => 'transfer'], $request->user());
                $row->update(['payment_id' => $payment->id]);

                return $payment;
            });
        } catch (DomainException $e) {
            return back()->with('err', $e->getMessage());
        }
        if (! $payment) {
            return back()->with('ok', 'Alasan sudah tercatat. Penghuni bisa mengirim ulang bukti lewat Tagihan.');
        }
        try {
            app(AutoMessenger::class)->receiptFor($payment);
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()->route('owner.billing', ['tab' => $payment->invoice->status === 'paid' ? 'lunas' : 'semua', 'q' => $payment->invoice->number])
            ->with('ok', 'Transfer diterima. Kuitansi tersedia; sisa tagihan otomatis diperbarui.');
    }
}
