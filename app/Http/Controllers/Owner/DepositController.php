<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\DepositSettlement;
use App\Models\Rental;
use App\Support\CurrentProperty;
use App\Support\Finance\Ledger;
use App\Support\Finance\DepositBalance;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DepositController extends Controller
{
    public function index(Request $r)
    {
        $pid = CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
        $tab = in_array($r->query('tab'), ['ditahan', 'selesai', 'belum'], true) ? $r->query('tab') : 'ditahan';
        $q = trim((string) $r->query('q'));
        $today = Carbon::today('Asia/Jakarta');

        $rentals = Rental::with(['tenant', 'room', 'outgoingHandover.successor.tenant', 'incomingHandover.predecessor.tenant'])->where(fn ($w) => $w->where('deposit_amount', '>', 0)->orWhereHas('depositSettlement')->orWhereHas('invoices', fn ($iv) => $iv->where('deposit_amount', '>', 0)))->whereIn('status', ['active', 'pending_checkout', 'ended'])
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->whereHas('tenant', fn ($t) => $t->where('name', 'like', "%$q%"))->orWhereHas('room', fn ($t) => $t->where('code', 'like', "%$q%"))))
            ->orderByDesc('id')->get();
        $settled = DepositSettlement::whereIn('rental_id', $rentals->pluck('id'))->get()->keyBy('rental_id');
        $checkouts = Checkout::whereIn('rental_id', $rentals->pluck('id'))->get()->keyBy('rental_id');

        $balances = DepositBalance::forRentals($rentals);
        $rows = $rentals->map(function ($rt) use ($settled, $checkouts, $balances) {
            $s = $settled[$rt->id] ?? null;
            $transfer = $rt->outgoingHandover;
            $label = $transfer ? 'Dialihkan' : ($s ? ($s->refund > 0 ? 'Dikembalikan' : 'Diselesaikan') : ($rt->status === 'ended' ? 'Belum diselesaikan' : ($rt->status === 'pending_checkout' ? 'Proses Keluar' : ($balances[$rt->id] > 0 ? ($balances[$rt->id] < $rt->deposit_amount ? 'Dibayar sebagian' : 'Ditahan') : 'Belum diterima'))));

            return ['rt' => $rt, 's' => $s, 'received' => $s ? (int) $s->deposit_amount : $balances[$rt->id], 'co' => $checkouts[$rt->id] ?? null, 'label' => $label, 'transfer' => $transfer, 'group' => ($s || $transfer) ? 'selesai' : (in_array($rt->status, ['ended', 'pending_checkout'], true) ? 'belum' : 'ditahan')];
        });

        $month = $today->copy()->startOfMonth()->toDateString();
        $thisMonth = DepositSettlement::whereBetween('settled_on', [$month, $today->copy()->endOfMonth()->toDateString()])->get();

        return view('owner.deposits', [
            'rows' => $rows->where('group', $tab)->values(), 'tab' => $tab, 'q' => $q,
            'counts' => ['ditahan' => $rows->where('group', 'ditahan')->count(), 'selesai' => $rows->where('group', 'selesai')->count(), 'belum' => $rows->where('group', 'belum')->count()],
            'held' => Ledger::depositHeld($pid, $today), 'refunded' => (int) $thisMonth->sum('refund'), 'deducted' => (int) $thisMonth->sum('deducted'),
        ]);
    }
}
