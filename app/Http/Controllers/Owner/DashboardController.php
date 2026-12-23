<?php

namespace App\Http\Controllers\Owner;

use App\Actions\GenerateInvoices;
use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\MaintenanceRecord;
use App\Models\RentalApplication;
use App\Models\Room;
use App\Models\WaitingListEntry;
use App\Support\BillingSchedule;
use App\Support\CurrentProperty;
use App\Support\Finance\Ledger;
use App\Support\InvoiceState;
use App\Support\Owner\Fmt;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, GenerateInvoices $generator)
    {
        $pid = CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
        $generator->run($pid);

        $today = Carbon::today(BillingSchedule::TZ);

        // Filter bulan & tahun (default bulan & tahun berjalan)
        $month = (int) $request->query('month', $today->month);
        $year = (int) $request->query('year', $today->year);
        if ($month < 1 or $month > 12) {
            $month = $today->month;
        }
        if ($year < 2020 or $year > $today->year + 1) {
            $year = $today->year;
        }

        $from = Carbon::create($year, $month, 1, 0, 0, 0, BillingSchedule::TZ)->startOfMonth();
        $to = $from->copy()->endOfMonth()->startOfDay();
        $asOf = $from->isSameMonth($today) ? $today : $from->copy()->endOfMonth();

        $unpaid = Invoice::with(['rental.tenant', 'rental.room', 'pendingProof'])->where('status', 'unpaid')->orderBy('due_date')->get()
            ->map(fn ($i) => ['i' => $i, 's' => InvoiceState::of($i, $today)]);
        $count = fn (string $key) => $unpaid->where('s.key', $key)->count();
        $rooms = Room::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $st = Ledger::statement($pid, $from, $to);
        $validEntries = $st['entries']->reject(fn ($x) => $x['void'])->values();

        // Daftar pilihan bulan & tahun untuk dropdown filter
        $months = collect(range(1, 12))->mapWithKeys(fn ($m) => [
            $m => Fmt::date(Carbon::create(2026, $m, 1), 'F'),
        ])->all();
        $years = range($today->year - 2, $today->year + 1);

        return view('owner.dashboard', [
            'queue' => [
                ['Jatuh tempo 1–3 hari lagi', $count('h3'), 'yellow', route('owner.billing', ['waktu' => 'h3'])],
                ['Jatuh tempo hari ini', $count('due'), 'yellow', route('owner.billing', ['waktu' => 'due'])],
                ['Terlambat', $count('overdue'), 'red', route('owner.billing', ['waktu' => 'overdue'])],
                ['Pengajuan sewa baru', RentalApplication::where('status', 'pending')->count(), 'gray', route('owner.applications')],
                ['Daftar tunggu', WaitingListEntry::where('status', 'waiting')->count(), 'gray', route('owner.waitlist')],
                ['Perbaikan terbuka', MaintenanceRecord::whereIn('status', ['reported', 'in_progress'])->count(), 'yellow', route('owner.maintenance')],
                ['Stok habis', InventoryItem::where('is_active', true)->where('stock', '<=', 0)->count(), 'red', route('owner.inventory')],
            ],
            'visits' => \App\Support\LandingVisits::summary($pid),
            'waMonitoring' => \App\Support\Whatsapp\Monitoring::forProperty($pid),
            'reviewCount' => $count('review'),
            'attention' => $unpaid->filter(fn ($x) => $x['s']['action'])->take(6)->values(),
            'rooms' => $rooms,
            'st' => $st,
            'monthLabel' => Fmt::date($from, 'F Y'),
            'depositHeld' => Ledger::depositHeld($pid, $asOf),
            'monthEntries' => $validEntries,
            'recent' => $validEntries->reverse()->take(6)->values(),
            'selectedMonth' => $month,
            'selectedYear' => $year,
            'months' => $months,
            'years' => $years,
            'isCurrentMonth' => $from->isSameMonth($today),
        ]);
    }
}