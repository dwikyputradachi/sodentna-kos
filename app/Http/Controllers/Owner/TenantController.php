<?php

namespace App\Http\Controllers\Owner;

use App\Actions\CreateTenantManually;
use App\Actions\EndRental;
use App\Actions\IssuePassword;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Rental;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Support\BillingSchedule;
use App\Support\CurrentProperty;
use App\Support\Owner\Billing;
use App\Support\Whatsapp\Credentials;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
class TenantController extends Controller
{
    private const CURRENT = ['active', 'pending_checkout'];

    private function pid(): int
    {
        return CurrentProperty::id() ?? abort(403, 'Akun Anda belum terhubung ke properti.');
    }

    /** Search by name, co-occupant name, WhatsApp number or room code; tabs: aktif / dipesan / alumni. */
    public function index(Request $r)
    {
        $this->pid();
        if ($r->query('tab') === 'riwayat') {
            return $this->monthlyHistory($r);
        }
        $tab = in_array($r->query('tab'), ['aktif', 'dipesan', 'alumni'], true) ? $r->query('tab') : 'aktif';
        $q = trim((string) $r->query('q'));

        $query = Tenant::with(['rentals' => fn ($x) => $x->with('room')]);
        if ($q !== '') {
            $digits = preg_replace('/\D+/', '', $q);
            $query->where(function ($w) use ($q, $digits) {
                $w->where('name', 'like', "%$q%")
                    ->orWhereHas('rentals', fn ($x) => $x->where('co_occupant_name', 'like', "%$q%")->orWhereHas('room', fn ($y) => $y->where('code', 'like', "%$q%")));
                if ($digits !== '') $w->orWhere('phone', 'like', '%' . ltrim($digits, '0') . '%');
            });
        }

        $groups = ['aktif' => [], 'dipesan' => [], 'alumni' => []];
        foreach ($query->orderBy('name')->get() as $t) {
            $cur = $t->rentals->first(fn ($x) => in_array($x->status, self::CURRENT, true));
            $res = $t->rentals->first(fn ($x) => $x->status === 'reserved');
            $key = $cur ? 'aktif' : ($res ? 'dipesan' : 'alumni');
            $groups[$key][] = ['t' => $t, 'r' => $cur ?? $res ?? $t->rentals->first()];
        }

        $rows = collect($groups[$tab])->filter(fn ($x) => $x['r'])->sortBy(
            $tab === 'alumni' ? fn ($x) => -($x['r']->end_date?->timestamp ?? 0) : fn ($x) => $x['r']->room->code, SORT_NATURAL
        )->values();

        $invoices = \App\Models\Invoice::where('status', 'unpaid')->whereIn('rental_id', $rows->map(fn ($x) => $x['r']->id)->all())
            ->orderBy('due_date')->get()->groupBy('rental_id')->map->first();

        $rooms = Room::with('floor')->get()->sortBy('code', SORT_NATURAL)->values();

        return view('owner.tenants', [
            'rows' => $rows,
            'tab' => $tab,
            'q' => $q,
            'counts' => array_map('count', $groups),
            'invoices' => $invoices,
            'rooms' => $rooms,
        ]);
    }

    /** Historical billing periods remain independent of the actual cash receipt month. */
    private function monthlyHistory(Request $r)
    {
        $requestMonth = $r->query('bulan');
        $month = is_string($requestMonth) && preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D', $requestMonth)
            ? $requestMonth : now('Asia/Jakarta')->format('Y-m');
        $from = $month.'-01';
        $to = Carbon::parse($from, 'Asia/Jakarta')->endOfMonth()->toDateString();
        $q = trim((string) $r->query('q'));
        $search = function ($builder) use ($q) {
            if ($q !== '') {
                $builder->where(fn ($w) => $w->whereHas('tenant', fn ($t) => $t->where('name', 'like', "%$q%"))
                    ->orWhere('co_occupant_name', 'like', "%$q%")
                    ->orWhereHas('room', fn ($t) => $t->where('code', 'like', "%$q%")));
            }
        };
        // Include all rentals that overlap the month, without relying on their current status.
        $rentals = Rental::with(['tenant', 'room', 'invoices' => fn ($iv) => $iv
            ->whereBetween('period_start', [$from, $to])->with(['payment', 'payments', 'pendingProof'])->orderBy('due_date')])
            ->whereDate('start_date', '<=', $to)
            ->where(fn ($w) => $w->whereNull('end_date')->orWhereDate('end_date', '>=', $from))
            ->tap($search)->get()->sortBy(fn ($rt) => $rt->room->code, SORT_NATURAL)->values();

        $received = Payment::with(['invoice.rental.tenant', 'invoice.rental.room'])
            ->whereNull('voided_at')->whereBetween('paid_on', [$from, $to])
            ->whereHas('invoice.rental', $search)->orderBy('paid_on')->orderBy('id')->get();

        return view('owner.tenant-monthly-history', [
            'month' => $month, 'monthLabel' => \App\Support\Owner\Fmt::date(Carbon::parse($from), 'F Y'),
            'rentals' => $rentals, 'received' => $received, 'q' => $q,
        ]);
    }

    public function storeAlumni(Request $r)
    {
        $pid = $this->pid();
        $r->merge(['phone' => preg_replace('/[\s\-\.]/', '', (string) $r->input('phone'))]);

        $d = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(\+?62|0)8[0-9]{8,12}$/'],
            'room_id' => ['required', Rule::exists('rooms', 'id')->where('property_id', $pid)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $phone = Billing::phone($d['phone']);
        $room = Room::with('type')->findOrFail($d['room_id']);

        $tenant = Tenant::firstOrCreate(
            ['property_id' => $pid, 'phone' => $phone],
            ['name' => $d['name'], 'status' => 'inactive']
        );

        Rental::create([
            'property_id' => $pid,
            'tenant_id' => $tenant->id,
            'room_id' => $room->id,
            'mode' => 'monthly',
            'occupants' => 1,
            'start_date' => $d['start_date'],
            'end_date' => $d['end_date'],
            'rate' => (int) ($room->type->rate_one ?? 0),
            'deposit_amount' => 0,
            'status' => 'ended',
        ]);

        return redirect()->route('owner.tenants', ['tab' => 'alumni'])->with('ok', 'Riwayat alumni berhasil ditambahkan.');
    }

    public function updateAlumni(Request $r, Rental $rental)
    {
        $pid = $this->pid();
        abort_unless($rental->property_id === $pid && $rental->status === 'ended', 403);
        $r->merge(['phone' => preg_replace('/[\s\-\.]/', '', (string) $r->input('phone'))]);

        $d = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(\+?62|0)8[0-9]{8,12}$/'],
            'room_id' => ['required', Rule::exists('rooms', 'id')->where('property_id', $pid)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $rental->tenant->update([
            'name' => $d['name'],
            'phone' => Billing::phone($d['phone']),
        ]);

        $rental->update([
            'room_id' => $d['room_id'],
            'start_date' => $d['start_date'],
            'end_date' => $d['end_date'],
        ]);

        return redirect()->route('owner.tenants', ['tab' => 'alumni'])->with('ok', 'Riwayat alumni berhasil diperbarui.');
    }

    public function destroyAlumni(Rental $rental)
{
    $pid = $this->pid();
    abort_unless((int) $rental->property_id === $pid, 403);

    if ($rental->invoices()->whereHas('latestProof')->exists()) {
        return back()->withErrors(['rental' => 'Riwayat memiliki bukti transfer. Simpan arsip ini untuk pemeriksaan pembayaran.']);
    }
    \Illuminate\Support\Facades\DB::transaction(function () use ($rental) {
        // 1. Hapus data checkouts & kerusakan terkait jika ada
        $checkoutIds = \Illuminate\Support\Facades\DB::table('checkouts')
            ->where('rental_id', $rental->id)
            ->pluck('id');

        if ($checkoutIds->isNotEmpty()) {
            // Hapus tabel turunan checkout (sesuaikan kalau ada tabel kerusakan)
            if (\Illuminate\Support\Facades\Schema::hasTable('checkout_damages')) {
                \Illuminate\Support\Facades\DB::table('checkout_damages')
                    ->whereIn('checkout_id', $checkoutIds)
                    ->delete();
            }
            \Illuminate\Support\Facades\DB::table('checkouts')
                ->whereIn('id', $checkoutIds)
                ->delete();
        }

        // 2. Hapus pembayaran & tagihan terkait rental ini
        $invoiceIds = \Illuminate\Support\Facades\DB::table('invoices')
            ->where('rental_id', $rental->id)
            ->pluck('id');

        if ($invoiceIds->isNotEmpty()) {
            if (\Illuminate\Support\Facades\Schema::hasTable('payments')) {
                \Illuminate\Support\Facades\DB::table('payments')
                    ->whereIn('invoice_id', $invoiceIds)
                    ->delete();
            }
            \Illuminate\Support\Facades\DB::table('invoices')
                ->whereIn('id', $invoiceIds)
                ->delete();
        }

        // 3. Baru hapus data rental alumni
        $rental->delete();
    });

    return back()->with('ok', 'Data alumni berhasil dihapus.');
}

    public function create()
    {
        $this->pid();

        $mapRoom = fn ($r) => [
            'id' => $r->id,
            'label' => $r->code . ' · ' . $r->floor->name . ($r->status !== 'available' ? ' (' . $r->statusLabel() . ')' : ''),
            'available' => $r->status === 'available',
            'cap' => $r->type->capacity,
            'rate_one' => (int) $r->type->rate_one,
            'rate_two' => (int) ($r->type->rate_two ?? $r->type->rate_one),
            'daily_rate' => (int) ($r->type->daily_rate ?? 150000),
            'deposit' => (int) $r->type->deposit_amount,
        ];

        $allRooms = Room::with(['type', 'floor'])->get()->sortBy('code', SORT_NATURAL)->values();

        return view('owner.tenant-create', [
            'rooms' => $allRooms->where('status', 'available')->values()->map($mapRoom)->all(),
            'allRooms' => $allRooms->map($mapRoom)->all(),
        ]);
    }

    public function store(Request $r, CreateTenantManually $action)
    {
        $pid = $this->pid();
        $r->merge([
            'phone' => preg_replace('/[\s\-\.]/', '', (string) $r->input('phone')),
            'emergency_phone' => preg_replace('/[\s\-\.]/', '', (string) $r->input('emergency_phone')),
            'create_account' => $r->boolean('create_account') ? 1 : 0,
            'is_alumni' => $r->boolean('is_alumni') ? 1 : 0,
        ]);
        $phone = 'regex:/^(\+?62|0)8[0-9]{8,12}$/';

        $d = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_2' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', $phone],
            'room_id' => ['required', Rule::exists('rooms', 'id')->where('property_id', $pid)],
            'occupants' => ['required', 'integer', 'in:1,2'],
            'start_date' => ['required', 'date'],
            'next_due_date' => ['nullable', 'date'],
            'rate' => ['required', 'integer', 'min:0', 'max:100000000'],
            'deposit_amount' => ['required', 'integer', 'min:0', 'max:100000000'],
            'id_number' => ['nullable', 'string', 'max:30'],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'religion' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'job' => ['nullable', 'string', 'max:80'],
            'institution' => ['nullable', 'string', 'max:120'],
            'emergency_name' => ['nullable', 'string', 'max:100'],
            'emergency_relation' => ['nullable', 'string', 'max:50'],
            'emergency_phone' => ['nullable', $phone],
            'emergency_address' => ['nullable', 'string', 'max:500'],
            'create_account' => ['boolean'],
            'is_alumni' => ['boolean'],
            'mode' => ['nullable', 'in:monthly,daily'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'id_doc' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'legacy_form_doc' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        if ($r->hasFile('id_doc')) {
            $d['id_doc_path'] = $r->file('id_doc')->store('tenants/id-docs', 'local');
        }
        if ($r->hasFile('legacy_form_doc')) {
            $d['legacy_form_path'] = $r->file('legacy_form_doc')->store('tenants/legacy-forms', 'local');
        }

        try {
            [$tenant, , $plain] = $action->handle($d, $r->user());
        } catch (DomainException $e) {
            if (! empty($d['id_doc_path'])) Storage::disk('local')->delete($d['id_doc_path']);
            if (! empty($d['legacy_form_path'])) Storage::disk('local')->delete($d['legacy_form_path']);

            return back()->withInput()->withErrors(['room_id' => $e->getMessage()]);
        }

        $msg = $r->boolean('is_alumni')
            ? 'Riwayat penghuni alumni berhasil dicatat.'
            : 'Penghuni dicatat dan kamar kini Terisi.';

        return redirect()->route('owner.tenants.show', $tenant)->with('ok', $msg)
            ->with('credentials', $plain ? Credentials::make(User::findOrFail($tenant->user_id), $plain, Property::findOrFail($this->pid())->name, false) : null);
    }

    public function show(Tenant $tenant)
    {
        $tenant->load(['user', 'rentals.room.floor', 'rentals.outgoingHandover.successor.tenant', 'rentals.incomingHandover.predecessor.tenant']);
        $current = $tenant->rentals->first(fn ($x) => in_array($x->status, ['reserved', ...self::CURRENT], true));
        $rentalIds = $tenant->rentals->pluck('id');

        return view('owner.tenant-show', [
            't' => $tenant,
            'current' => $current,
            'credentials' => session('credentials'),
            'invoices' => \App\Models\Invoice::with(['payments.receipt', 'payments.proof', 'payment.receipt', 'pendingProof'])->whereIn('rental_id', $rentalIds)->orderByDesc('due_date')->get(),
            'records' => \App\Models\MaintenanceRecord::with('room')->whereIn('rental_id', $rentalIds)->orderByDesc('reported_on')->orderByDesc('id')->get(),
            'checkout' => \App\Models\Checkout::whereIn('rental_id', $rentalIds)->where('status', 'draft')->first(),
            'application' => \App\Models\RentalApplication::where('tenant_id', $tenant->id)->where('status', 'approved')->latest('id')->first(),
        ]);
    }

    public function handoverForm(Rental $rental)
    {
        $this->pid();
        $rental->load(['tenant', 'room', 'outgoingHandover']);
        abort_if($rental->outgoingHandover || $rental->mode !== 'monthly', 422);
        $candidates = Rental::with('tenant')->where('room_id', $rental->room_id)->where('id', '!=', $rental->id)
            ->whereIn('status', ['active', 'reserved'])->get();
        $due = $rental->invoices()->where('status', 'unpaid')->orderBy('period_start')->first()?->period_start
            ?? $rental->next_due_date
            ?? BillingSchedule::upcoming(Carbon::today(BillingSchedule::TZ), (int) ($rental->billing_anchor_day ?: $rental->start_date->day));
        $invite = \App\Models\HandoverInvitation::with('application')->where('rental_id', $rental->id)
            ->whereNull('revoked_at')->latest('id')->first();
        return view('owner.tenant-handover', ['lease' => $rental, 'candidates' => $candidates, 'due' => $due, 'invite' => $invite]);
    }

    public function handover(Request $r, Rental $rental, \App\Actions\TransferRental $action)
    {
        $pid = $this->pid();
        $d = $r->validate([
            'successor_id' => ['nullable', Rule::exists('rentals', 'id')->where('property_id', $pid)],
            'name' => ['required_without:successor_id', 'nullable', 'string', 'max:100'],
            'phone' => ['required_without:successor_id', 'nullable', 'regex:/^(\+?62|0)8[0-9]{8,12}$/'],
            'handed_over_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'next_due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:handed_over_on'],
            'confirm' => ['accepted'],
        ]);
        try {
            $new = $action->handle($rental, $d, $r->user());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['handover' => $e->getMessage()]);
        }
        return redirect()->route('owner.tenants.show', $new->tenant_id)->with('ok', 'Alih penghuni berhasil. Periode sewa dan deposit diteruskan tanpa transaksi kas baru.');
    }

    public function edit(Tenant $tenant)
    {
        $this->pid();
        $tenant->load(['rentals.room.floor']);
        $current = $tenant->rentals->first(fn ($x) => in_array($x->status, ['reserved', ...self::CURRENT], true))
            ?? $tenant->rentals->sortByDesc('id')->first();

        $rooms = Room::with(['type', 'floor'])->get()->sortBy('code', SORT_NATURAL)->values()->map(fn ($r) => [
            'id' => $r->id,
            'label' => $r->code . ' · ' . $r->floor->name . ($r->status !== 'available' && $r->id !== $current?->room_id ? ' (' . $r->statusLabel() . ')' : ''),
            'rate_one' => (int) $r->type->rate_one,
            'rate_two' => (int) ($r->type->rate_two ?? $r->type->rate_one),
            'daily_rate' => (int) ($r->type->daily_rate ?? 150000),
            'deposit' => (int) $r->type->deposit_amount,
        ])->all();

        return view('owner.tenant-edit', [
            't' => $tenant,
            'current' => $current,
            'rooms' => $rooms,
        ]);
    }

    public function update(Request $r, Tenant $tenant)
    {
        $pid = $this->pid();
        $r->merge([
            'phone' => preg_replace('/[\s\-\.]/', '', (string) $r->input('phone')),
            'emergency_phone' => preg_replace('/[\s\-\.]/', '', (string) $r->input('emergency_phone')),
        ]);
        $phone = 'regex:/^(\+?62|0)8[0-9]{8,12}$/';

        $d = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_2' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', $phone],
            'room_id' => ['nullable', Rule::exists('rooms', 'id')->where('property_id', $pid)],
            'mode' => ['nullable', 'in:monthly,daily'],
            'occupants' => ['nullable', 'integer', 'in:1,2'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'next_due_date' => ['nullable', 'date'],
            'rate' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'deposit_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'id_number' => ['nullable', 'string', 'max:30'],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'religion' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'job' => ['nullable', 'string', 'max:80'],
            'institution' => ['nullable', 'string', 'max:120'],
            'emergency_name' => ['nullable', 'string', 'max:100'],
            'emergency_relation' => ['nullable', 'string', 'max:50'],
            'emergency_phone' => ['nullable', $phone],
            'emergency_address' => ['nullable', 'string', 'max:500'],
            'id_doc' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'legacy_form_doc' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $normalizedPhone = Billing::phone($d['phone']);

        if ($tenant->user && $tenant->user->phone !== $normalizedPhone) {
            $conflict = User::where('phone', $normalizedPhone)->where('id', '!=', $tenant->user->id)->exists();
            if ($conflict) {
                return back()->withInput()->with('err', 'Nomor WhatsApp ini sudah digunakan akun lain.');
            }
            $tenant->user->update(['name' => $d['name'], 'phone' => $normalizedPhone]);
        } elseif ($tenant->user) {
            $tenant->user->update(['name' => $d['name']]);
        }

        [$synced, $skipped] = DB::transaction(function () use ($tenant, $d, $normalizedPhone) {
            $synced = $skipped = 0;
            $tenant->update([
                'name' => $d['name'],
                'phone' => $normalizedPhone,
                'id_number' => $d['id_number'] ?? null,
                'birth_place' => $d['birth_place'] ?? null,
                'birth_date' => $d['birth_date'] ?? null,
                'religion' => $d['religion'] ?? null,
                'address' => $d['address'] ?? null,
                'job' => $d['job'] ?? null,
                'institution' => $d['institution'] ?? null,
                'emergency_name' => $d['emergency_name'] ?? null,
                'emergency_relation' => $d['emergency_relation'] ?? null,
                'emergency_phone' => ! empty($d['emergency_phone']) ? Billing::phone($d['emergency_phone']) : null,
                'emergency_address' => $d['emergency_address'] ?? null,
            ]);

            $current = Rental::where('tenant_id', $tenant->id)
                ->whereIn('status', ['reserved', ...self::CURRENT])
                ->latest('id')
                ->lockForUpdate()
                ->first() ?? Rental::where('tenant_id', $tenant->id)->latest('id')->lockForUpdate()->first();

            if ($current && ! empty($d['room_id'])) {
                $oldRoomId = (int) $current->room_id;
                $newRoomId = (int) $d['room_id'];

                if ($current->outgoingHandover()->exists()) {
                    return [$synced, $skipped]; // historical lease terms stay intact after handover
                }
                // Jika pindah kamar & sewa masih aktif, sinkronkan status kamar lama & kamar baru
                if ($oldRoomId !== $newRoomId && in_array($current->status, ['reserved', ...self::CURRENT], true)) {
                    $stillUsed = Rental::where('room_id', $oldRoomId)
                        ->where('id', '!=', $current->id)
                        ->whereIn('status', ['reserved', ...self::CURRENT])
                        ->exists();
                    if (! $stillUsed) {
                        Room::whereKey($oldRoomId)->update(['status' => 'available']);
                    }
                    Room::whereKey($newRoomId)->update([
                        'status' => $current->status === 'reserved' ? 'reserved' : 'occupied',
                    ]);
                }

                $wasMonthly = $current->mode === 'monthly';
                $occ = (int) ($d['occupants'] ?? $current->occupants);
                $current->update([
                    'room_id' => $newRoomId,
                    'mode' => $d['mode'] ?? $current->mode,
                    'occupants' => $occ,
                    'co_occupant_name' => $occ === 2 ? ($d['name_2'] ?? null) : null,
                    'start_date' => $d['start_date'] ?? $current->start_date,
                    'end_date' => $d['end_date'] ?? $current->end_date,
                    'next_due_date' => $d['next_due_date'] ?? $current->next_due_date,
                    'rate' => $d['rate'] ?? $current->rate,
                    'deposit_amount' => ($current->incomingHandover()->exists() || $current->outgoingHandover()->exists()) ? $current->deposit_amount : ($d['deposit_amount'] ?? $current->deposit_amount),
                ]);

                // Reconcile the current billing month (and future bills), even if the
                // new rate was saved earlier. Never rewrite prior periods or paid records.
                if (isset($d['rate']) && $wasMonthly && $current->mode === 'monthly'
                    && in_array($current->status, ['reserved', ...self::CURRENT], true)) {
                    $monthStart = Carbon::today(BillingSchedule::TZ)->startOfMonth()->toDateString();
                    $bills = $current->invoices()
                        ->where('property_id', $current->property_id)
                        ->where('status', 'unpaid')
                        ->whereIn('kind', ['monthly', 'first'])
                        ->whereDate('period_start', '>=', $monthStart)
                        ->where('rent_amount', '!=', $current->rate)
                        ->orderBy('id')->lockForUpdate()->get();

                    foreach ($bills as $bill) {
                        // Locking reads also see a proof/payment committed while this edit
                        // was waiting for the invoice lock. Keep all payment history intact.
                        if ($bill->pendingProof()->lockForUpdate()->first()
                            || Payment::where('property_id', $current->property_id)
                                ->where('invoice_id', $bill->id)->lockForUpdate()->first()) {
                            $skipped++;
                            continue;
                        }

                        $bill->update([
                            'rent_amount' => (int) $current->rate,
                            'total_amount' => (int) $current->rate + (int) $bill->deposit_amount,
                        ]);
                        $synced++;
                    }
                }
            }

            return [$synced, $skipped];
        });

        $uploaded = [];
        if ($r->hasFile('id_doc')) {
            if ($tenant->id_doc_path) Storage::disk('local')->delete($tenant->id_doc_path);
            $tenant->id_doc_path = $r->file('id_doc')->store('tenants/id-docs', 'local');
            $uploaded[] = 'Foto KTP';
        }
        if ($r->hasFile('legacy_form_doc')) {
            if ($tenant->legacy_form_path) Storage::disk('local')->delete($tenant->legacy_form_path);
            $tenant->legacy_form_path = $r->file('legacy_form_doc')->store('tenants/legacy-forms', 'local');
            $uploaded[] = 'Formulir Persetujuan';
        }
        if ($uploaded !== []) {
            $tenant->save();
        }

        $msg = $uploaded !== []
            ? 'Data penghuni dan berkas (' . implode(' & ', $uploaded) . ') berhasil diunggah dan disimpan!'
            : 'Perubahan data kamar, tanggal, dan biodata penghuni berhasil disimpan!';

        if ($synced > 0) {
            $msg .= " {$synced} tagihan periode berjalan/berikutnya disesuaikan dengan tarif sewa.";
        }
        if ($skipped > 0) {
            $msg .= " {$skipped} tagihan tidak diubah karena memiliki bukti transfer yang menunggu pemeriksaan atau riwayat pembayaran.";
        }

        return redirect()->route('owner.tenants.show', $tenant)->with('ok', $msg);
    }

    public function endRental(Request $r, Tenant $tenant, EndRental $action)
    {
        $current = Rental::where('tenant_id', $tenant->id)->whereIn('status', ['reserved', ...self::CURRENT])->latest('id')->firstOrFail();

        $d = $r->validate([
            'end_date' => ['required', 'date', 'after_or_equal:' . $current->start_date->toDateString()],
            'room_status' => ['required', Rule::in(['available', 'maintenance'])],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $action->handle($current, $d['end_date'], $d['room_status'], $d['note'] ?? null, $r->user());
        } catch (DomainException $e) {
            return back()->withErrors(['end_date' => $e->getMessage()]);
        }

        return redirect()->route('owner.tenants.show', $tenant)->with('ok', 'Sewa diakhiri. ' . $tenant->name . ' kini tercatat sebagai alumni dan riwayatnya tetap tersimpan.');
    }

    /** Creates the account if needed and gives a NEW random password (also the "reset"). Shown once with copy + WhatsApp. */
    public function invitation(Tenant $tenant)
    {
        $user = $tenant->user;

        if (! $user) {
            $user = User::where('phone', $tenant->phone)->first();
            abort_if($user && $user->role !== User::TENANT, 422, 'Nomor WhatsApp ini terdaftar sebagai akun pengelola.');
            $user ??= User::create(['name' => $tenant->name, 'phone' => $tenant->phone, 'role' => User::TENANT]);
            $tenant->update(['user_id' => $user->id]);
        }

        $plain = app(IssuePassword::class)->handle($user);

        return back()->with('ok', 'Kata sandi baru dibuat. Kata sandi lama tidak berlaku lagi.')
            ->with('credentials', Credentials::make($user, $plain, Property::findOrFail($this->pid())->name, true));
    }

    public function idDocument(Tenant $tenant)
    {
        abort_unless($tenant->id_doc_path && Storage::disk('local')->exists($tenant->id_doc_path), 404);

        return response()->file(Storage::disk('local')->path($tenant->id_doc_path));
    }

    public function legacyFormDocument(Tenant $tenant)
    {
        abort_unless($tenant->legacy_form_path && Storage::disk('local')->exists($tenant->legacy_form_path), 404);

        return response()->file(Storage::disk('local')->path($tenant->legacy_form_path));
    }
}