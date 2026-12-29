<?php

namespace App\Http\Controllers\Owner;

use App\Actions\FinalizeCheckout;
use App\Actions\StartCheckout;
use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\CheckoutDamage;
use App\Models\Invoice;
use App\Models\MaintenanceRecord;
use App\Models\MessageLog;
use App\Models\Property;
use App\Models\Rental;
use App\Models\Tenant;
use App\Support\CurrentProperty;
use App\Support\Finance\PdfDocument;
use App\Support\Owner\Billing;
use App\Support\Owner\Fmt;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CheckoutController extends Controller
{
    private function pid(): int
    {
        return CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
    }

    private function today(): string
    {
        return Carbon::today('Asia/Jakarta')->toDateString();
    }

    public function start(Request $r, Tenant $tenant, StartCheckout $action)
    {
        $d = $r->validate(['planned_end' => ['nullable', 'date'], 'rental_id' => ['nullable', 'integer']]);
        $rental = Rental::where('tenant_id', $tenant->id)->whereIn('status', ['active', 'pending_checkout', 'ended'])
            ->when(isset($d['rental_id']), fn ($q) => $q->whereKey($d['rental_id']))->latest('id')->first();
        if (! $rental) return back()->with('err', 'Penghuni ini tidak memiliki sewa yang dapat diproses.');

        try {
            $c = $action->handle($rental, $d['planned_end'] ?? null, $r->user());
        } catch (DomainException $e) {
            return back()->with('err', $e->getMessage());
        }

        return redirect()->route('owner.checkout.show', $c);
    }

    public function show(Checkout $checkout)
    {
        $checkout->load(['damages.record', 'settlement', 'rental.tenant', 'rental.room']);
        $rental = $checkout->rental;
        if ($checkout->status === 'handover') {
            return redirect()->route('owner.tenants.show', $rental->tenant_id)
                ->with('ok', 'Proses pengembalian ditutup karena deposit dialihkan ke penghuni pengganti.');
        }

        $imported = $checkout->damages->pluck('maintenance_record_id')->filter()->all();
        $tickets = MaintenanceRecord::where('rental_id', $rental->id)->whereNull('charge_deposit')->where('cause', 'tenant')->where('status', '!=', 'cancelled')->where('cost', '>', 0)
            ->whereNotIn('id', $imported ?: [0])->orderBy('reported_on')->get();
        $end = $checkout->planned_end->toDateString();

        return view('owner.checkout', [
            'c' => $checkout, 'rental' => $rental, 'calc' => $checkout->calc(), 'tickets' => $tickets, 'planned' => $checkout->status === 'draft' ? \App\Support\Finance\MaintenanceDeposit::pending($rental->id) : collect(), 's' => $checkout->settlement,
            'arrears' => Invoice::where('rental_id', $rental->id)->where('status', 'unpaid')->whereDate('due_date', '<=', $end)->orderBy('due_date')->get(),
            'today' => $this->today(), 'legacyDeposit' => \App\Support\Finance\DepositBalance::legacy($rental),
        ]);
    }

    public function download(Checkout $checkout)
    {
        abort_unless((int) $checkout->property_id === $this->pid() && $checkout->status === 'done' && $checkout->settlement, 404);
        $checkout->load(['damages', 'settlement', 'rental.tenant', 'rental.room', 'property']);

        return PdfDocument::download('owner.checkout-pdf', ['c' => $checkout, 's' => $checkout->settlement, 'rental' => $checkout->rental], 'Penyelesaian-Kamar-'.$checkout->id);
    }

    /** Editing is only possible while the checkout is a draft; the settlement itself is permanent. */
    private function draft(Checkout $c): ?\Illuminate\Http\RedirectResponse
    {
        return $c->status === 'draft' ? null : back()->with('err', 'Proses keluar sudah selesai dan tidak dapat diubah.');
    }

    public function inspection(Request $r, Checkout $checkout)
    {
        if ($x = $this->draft($checkout)) return $x;

        $d = $r->validate(['inspection_date' => ['nullable', 'date', 'before_or_equal:' . $this->today()], 'condition_notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120']]);

        $photos = $checkout->photos ?? [];
        if ($r->file('photo')) {
            if (count($photos) >= 5) return back()->with('err', 'Maksimal 5 foto pemeriksaan.');
            $photos[] = $r->file('photo')->store('keluar');
        }
        $checkout->update(['inspection_date' => $d['inspection_date'] ?? null, 'condition_notes' => $d['condition_notes'] ?? null, 'photos' => $photos ?: null]);

        return back()->with('ok', 'Hasil pemeriksaan disimpan.');
    }

    public function photo(Checkout $checkout, int $index)
    {
        $path = ($checkout->photos ?? [])[$index] ?? null;
        abort_unless($path && Storage::exists($path), 404);

        return Storage::response($path);
    }

    public function addDamage(Request $r, Checkout $checkout)
    {
        if ($x = $this->draft($checkout)) return $x;
        $d = $r->validate(['description' => ['required', 'string', 'max:160'], 'cost' => ['required', 'integer', 'min:1', 'max:1000000000']]);
        CheckoutDamage::create(['property_id' => $checkout->property_id, 'checkout_id' => $checkout->id, 'description' => $d['description'], 'cost' => $d['cost'], 'created_by' => $r->user()->id]);

        return back()->with('ok', 'Kerusakan ditambahkan.');
    }

    /** Import tickets whose cause was "tenant negligence" (with their recorded cost). */
    public function importTickets(Request $r, Checkout $checkout)
    {
        if ($x = $this->draft($checkout)) return $x;
        $d = $r->validate(['tickets' => ['required', 'array'], 'tickets.*' => ['integer']]);

        $n = 0;
        foreach (MaintenanceRecord::whereIn('id', $d['tickets'])->where('rental_id', $checkout->rental_id)->whereNull('charge_deposit')->where('cause', 'tenant')->where('status', '!=', 'cancelled')->where('cost', '>', 0)->get() as $t) {
            if (CheckoutDamage::where('checkout_id', $checkout->id)->where('maintenance_record_id', $t->id)->exists()) continue;
            CheckoutDamage::create(['property_id' => $checkout->property_id, 'checkout_id' => $checkout->id, 'maintenance_record_id' => $t->id,
                'description' => $t->title . ' (' . $t->code() . ')', 'cost' => $t->cost, 'created_by' => $r->user()->id]);
            $n++;
        }

        return back()->with($n ? 'ok' : 'err', $n ? $n . ' kerusakan dari tiket ditambahkan.' : 'Tidak ada tiket yang dapat ditambahkan.');
    }

    public function removeDamage(Checkout $checkout, CheckoutDamage $damage)
    {
        if ($x = $this->draft($checkout)) return $x;
        abort_unless($damage->checkout_id === $checkout->id, 404);
        $damage->delete();

        return back()->with('ok', 'Kerusakan dihapus dari perhitungan.');
    }

    public function finalize(Request $r, Checkout $checkout, FinalizeCheckout $action)
    {
        $d = $r->validate([
            'end_date' => ['required', 'date'], 'settled_on' => ['required', 'date', 'before_or_equal:' . $this->today()],
            'room_status' => ['required', 'in:available,maintenance'], 'method' => ['nullable', 'in:cash,transfer'], 'ack_arrears' => ['nullable', 'boolean'],
            'refund_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'], 'deposit_received' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'adjustment_note' => ['nullable', 'string', 'max:500'],
            'expected_deposit' => ['nullable', 'integer', 'min:0'], 'expected_damage' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $s = $action->handle($checkout, $d + ['ack_arrears' => $r->boolean('ack_arrears')], $r->user());
        } catch (DomainException $e) {
            return back()->withInput()->with('err', $e->getMessage());
        }

        return redirect()->route('owner.checkout.show', $checkout)->with('ok', 'Proses keluar selesai. Kuitansi ' . $s->number . ' dibuat dan penghuni menjadi alumni.');
    }

    public function cancel(Checkout $checkout, StartCheckout $action)
    {
        $tenantId = $checkout->rental->tenant_id;

        try {
            $action->cancel($checkout);
        } catch (DomainException $e) {
            return back()->with('err', $e->getMessage());
        }

        return redirect()->route('owner.tenants.show', $tenantId)->with('ok', 'Proses keluar dibatalkan. Sewa kembali aktif.');
    }

    /** Opens WhatsApp with the refund receipt link; logged, the owner still presses Send. */
    public function send(Request $r, Checkout $checkout)
    {
        $checkout->load(['settlement', 'rental.tenant', 'rental.room']);
        $s = $checkout->settlement;
        abort_unless($s, 422, 'Kuitansi belum tersedia.');

        $property = Property::findOrFail($checkout->property_id);
        $t = $checkout->rental->tenant;
        $body = 'Halo ' . $t->name . ', proses keluar kamar ' . $checkout->rental->room->code . ' di ' . $property->name . ' telah selesai. Deposit ' . Fmt::rp($s->deposit_amount)
            . ($s->deducted > 0 ? ', potongan kerusakan ' . Fmt::rp($s->deducted) : '')
            . ($s->refund > 0 ? ', dikembalikan ' . Fmt::rp($s->refund) . '.' : ', tidak ada sisa untuk dikembalikan.')
            . ' Kuitansi ' . $s->number . ': ' . $s->url() . ' Terima kasih.';
        $phone = Billing::phone($t->phone);

        MessageLog::create(['property_id' => $checkout->property_id, 'tenant_id' => $t->id, 'kind' => 'refund', 'channel' => 'whatsapp_link', 'status' => 'opened',
            'to_phone' => $phone, 'body' => $body, 'user_id' => $r->user()->id]);

        return redirect()->away('https://wa.me/' . $phone . '?text=' . rawurlencode($body));
    }
}
