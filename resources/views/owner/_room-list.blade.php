@php
    use App\Support\Owner\Fmt;
    use App\Support\InvoiceState;

    $board = $floors->map(function ($floor) use ($leaving, $currentRentals) {
        $rooms = $floor->rooms->sortBy('code', SORT_NATURAL);
        if ($leaving) {
            $rooms = $rooms->filter(fn ($room) => $currentRentals->get($room->id, collect())
                ->whereIn('status', ['active', 'pending_checkout'])->isNotEmpty());
        }
        return [$floor, $rooms];
    })->filter(fn ($row) => $row[1]->isNotEmpty());
@endphp
<style>
    .room-grid {display:grid;grid-template-columns:repeat(auto-fill,minmax(165px,1fr));gap:12px}
    .room-cell {--ink:#245189;--tint:#eaf2ff;--edge:#a9c3e8;overflow-wrap:anywhere}
    .room-cell[data-status="available"] {--ink:#066c55;--tint:#dcf8ed;--edge:#65bba2}
    .room-cell[data-status="reserved"] {--ink:#90530b;--tint:#fff1d0;--edge:#e9bd69}
    .room-cell[data-status="maintenance"] {--ink:#a3364a;--tint:#ffebee;--edge:#e2a3ac}
    .room-door {display:flex;flex-direction:column;gap:9px;height:100%;min-height:128px;
        color:#12294a;border:1px solid var(--edge);border-top:4px solid var(--ink);
        border-radius:10px;background:white;padding:12px;transition:box-shadow .15s}
    .room-door:hover {box-shadow:0 0 0 1px var(--ink),0 4px 10px #12294a12}
    .room-door .door-label {display:flex;gap:5px;align-items:center;font-size:18px;font-weight:700;line-height:1.2}
    .room-door .door-status {background:var(--tint);color:var(--ink);padding:4px 7px;border-radius:6px;
        font-size:12px;line-height:1.25;font-weight:600}
    .room-door .door-name {font-size:15px;line-height:1.35;font-weight:600}
    .room-door .door-note {display:flex;align-items:center;justify-content:space-between;
        margin-top:auto;font-size:13px;line-height:1.35}
    .room-cell dialog {width:min(400px,calc(100% - 24px));max-height:88vh;max-height:88dvh;
        margin:auto;padding:0;border:0;border-radius:16px;overflow-y:auto;overscroll-behavior:contain}
    .room-cell dialog::backdrop {background:rgb(9 26 48 / .50)}
    body:has(.room-cell dialog[open]) {overflow:hidden}
    .room-actions a {display:flex;align-items:center;justify-content:center;padding:8px;
        min-height:44px;text-align:center;border-radius:9px;border:1px solid #dbe3ed;font-weight:600}
    .room-actions a:hover {border-color:#0b7a73;text-decoration:underline}
    @media (max-width:639px) {
        .room-grid {grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
        .room-door {padding:9px;gap:6px;min-height:106px;border-top-width:3px}
        .room-door .door-label {font-size:16px}
        .room-door .door-status {font-size:11px;padding:3px 5px}
        .room-door .door-name {font-size:14px}
        .room-door .door-note {font-size:12px}
    }
</style>
<section x-data="{
    query: '', state: '',
    matches(el) {
        return (!this.state || el.dataset.status === this.state)
            && el.dataset.search.includes(this.query.trim().toLowerCase())
    },
    visibleCount(el) {
        return Array.from(el.querySelectorAll('[data-room]')).filter(card => this.matches(card)).length
    }
}" class="space-y-5">
    @if ($board->isEmpty())
        <p class="text-sm text-slate-600">{{ $leaving ? 'Tidak ada sewa aktif untuk diproses.' : 'Belum ada kamar. Buka Atur kamar untuk menambah lantai, tipe dan kamar.' }}</p>
    @else
        @if ($leaving)
            <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-950">Pilih kamar untuk memeriksa sewa dan deposit. Jika hanya pendamping yang keluar, cukup ubah data penghuni.</p>
        @endif
        <div class="flex flex-wrap items-center gap-2">
            <label class="relative min-w-0 flex-1 sm:max-w-sm">
                <span class="sr-only">Cari nomor kamar atau nama penghuni</span>
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
                <input type="search" x-model="query" placeholder="No. atau nama" class="block w-full rounded-lg border border-slate-300 bg-white pl-9 pr-2 text-sm text-navy">
            </label>
            @unless ($leaving)
                <select aria-label="Status kamar" x-model="state" class="max-w-[39%] rounded-lg border border-slate-300 bg-white px-1 text-sm text-navy sm:px-3">
                    <option value="">Semua ({{ $totalRooms }})</option>
                    @foreach (\App\Models\Room::STATUSES as $code => $name)
                        <option value="{{ $code }}">{{ $name }} ({{ $counts[$code] ?? 0 }})</option>
                    @endforeach
                </select>
            @endunless
            <button type="button" x-cloak x-show="query || state" @click="query = ''; state = ''" class="basis-full text-left text-sm font-semibold text-brand-700 hover:underline sm:basis-auto sm:px-2">Tampilkan semua</button>
        </div>
        @foreach ($board as [$floor, $rooms])
            <section x-show="visibleCount($el) > 0">
                <div class="mb-2 flex items-center gap-3">
                    <h2 class="break-words font-semibold text-navy">{{ $floor->name }}</h2>
                    <span class="h-px flex-1 bg-slate-200"></span>
                    <span class="text-xs font-medium text-slate-600" x-text="visibleCount($el.closest('section')) + ' kamar'">{{ $rooms->count() }} kamar</span>
                </div>
                <div class="room-grid">
                    @foreach ($rooms as $room)
                        @php
                            $rentals = $currentRentals->get($room->id, collect());
                            $lease = $rentals->count() === 1 ? $rentals->first() : null;
                            $names = $rentals->flatMap(fn ($r) => [$r->tenant?->name, $r->co_occupant_name])->filter();
                            $bill = $lease?->invoices->first();
                            $due = $bill?->due_date ?? $lease?->next_due_date;
                            $state = $bill ? InvoiceState::of($bill) : null;
                            $vacant = $room->status === 'available' && $rentals->isEmpty();
                            $detail = route('owner.rooms.show', $room);
                            $profile = $lease ? route('owner.tenants.show', $lease->tenant_id) : null;
                            $canLeave = $lease && in_array($lease->status, ['active', 'pending_checkout'], true);
                            $billUrl = $bill ? route('owner.billing', ['tab'=>'semua','q'=>$bill->number,'pilih'=>$bill->id]).'#tagihan-'.$bill->id : null;
                            $note = match (true) {
                                $rentals->count() > 1 => 'Periksa data sewa',
                                $leaving && $canLeave => 'Periksa sewa',
                                $vacant => 'Isi kamar',
                                ($state['key'] ?? '') === 'review' => 'Cek transfer',
                                $lease?->status === 'pending_checkout' => 'Proses keluar',
                                ($state['key'] ?? '') === 'overdue' => 'Terlambat '.Fmt::date($due, 'j M'),
                                ($state['key'] ?? '') === 'due' => 'Tempo hari ini',
                                (bool) $due => ($bill ? 'Tempo ' : 'Berikutnya ').Fmt::date($due, 'j M'),
                                default => 'Lihat detail',
                            };
                        @endphp
                        <article class="room-cell" data-room="{{ $room->id }}" data-status="{{ $room->status }}"
                            data-search="{{ mb_strtolower('kamar '.$room->code.' '.$floor->name.' '.$names->join(' ')) }}" x-show="matches($el)">
                            <a class="room-door" href="{{ $leaving && $canLeave ? $profile.'#keluar' : $detail }}"
                                @unless ($leaving)
                                    aria-haspopup="dialog" aria-controls="kelola-{{ $room->id }}"
                                    @click="if ($el.nextElementSibling.showModal) { $event.preventDefault(); $el.nextElementSibling.showModal() }"
                                @endunless>
                                <span class="flex flex-wrap items-center justify-between gap-1">
                                    <span class="door-label">
                                        <svg width="17" height="19" viewBox="0 0 20 22" stroke="var(--ink)" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" fill="none" aria-hidden="true">
                                            <path d="M2 20h16M4 20V2h12v18"/><path d="M5 3l8 2v15H5z" fill="var(--tint)"/><path d="M10 12h.5"/>
                                        </svg>
                                        <span><span class="sr-only">Kamar </span>{{ $room->code }}</span>
                                    </span>
                                    <span class="door-status">{{ $room->status === 'maintenance' ? 'Perbaikan' : $room->statusLabel() }}</span>
                                </span>
                                <span class="door-name">
                                    @if ($names->isNotEmpty())
                                        {{ $names->join(' & ') }}
                                    @elseif ($vacant)
                                        <span class="text-emerald-800">Kosong</span>
                                    @else
                                        <span class="text-slate-500">{{ $room->status === 'maintenance' ? 'Belum siap huni' : 'Periksa kamar' }}</span>
                                    @endif
                                </span>
                                <span class="door-note {{ !$leaving && ($state['key'] ?? '') === 'overdue' ? 'font-semibold text-red-700' : ($vacant ? 'font-semibold text-emerald-800' : 'text-slate-600') }}">
                                    {{ $note }}
                                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m6 3 5 5-5 5"/></svg>
                                </span>
                            </a>
                            @unless ($leaving)
                                <dialog id="kelola-{{ $room->id }}" aria-labelledby="judul-kamar-{{ $room->id }}" @click.self="$el.close()">
                                    <div class="space-y-4 bg-white p-5 text-sm text-navy">
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <h3 id="judul-kamar-{{ $room->id }}" class="text-lg font-bold">Kamar {{ $room->code }}</h3>
                                                <p class="text-slate-600">{{ $floor->name }} · {{ $room->statusLabel() }}</p>
                                            </div>
                                            <form method="dialog"><button class="rounded-lg bg-slate-100 px-3 font-medium" autofocus>Tutup</button></form>
                                        </div>
                                        @if ($lease)
                                            <div class="space-y-1">
                                                <a href="{{ $profile }}" class="font-semibold text-brand-700 underline">{{ $lease->tenant?->name ?? 'Lihat penghuni' }}</a>
                                                @if ($lease->co_occupant_name)<p>Pendamping · {{ $lease->co_occupant_name }}</p>@endif
                                                <p>{{ $lease->statusLabel() }} · {{ $lease->occupants }} orang</p>
                                                <p>{{ Fmt::rp($lease->rate) }} {{ $lease->mode === 'daily' ? 'per hari' : 'per bulan' }}</p>
                                            </div>
                                            <div class="space-y-1 rounded-lg bg-slate-50 p-3">
                                                @if ($bill)
                                                    <p class="font-semibold">{{ Fmt::rp($bill->total_amount) }} · {{ $state['key'] === 'h3' ? 'Dalam 1–3 hari' : $state['label'] }}</p>
                                                    <p>Jatuh tempo {{ Fmt::date($due) }}</p>
                                                    @if ($lease->invoices->count() > 1)
                                                        <a class="block underline" href="{{ $profile }}#tagihan">{{ $lease->invoices->count() }} tagihan belum lunas</a>
                                                    @endif
                                                @else
                                                    <p>Tidak ada tagihan terbuka</p>
                                                    @if ($due)<p>Tempo berikutnya {{ Fmt::date($due) }}</p>@endif
                                                @endif
                                            </div>
                                        @elseif ($vacant && $room->type)
                                            <p>{{ Fmt::rp($room->type->rate_one) }} per bulan untuk 1 orang</p>
                                        @elseif ($rentals->count() > 1)
                                            <p>Ada {{ $rentals->count() }} data sewa. Periksa detail kamar sebelum melanjutkan.</p>
                                        @endif
                                        <div class="room-actions grid grid-cols-2 gap-2">
                                            @if ($lease)
                                                @if ($billUrl)<a class="col-span-2 bg-brand-700 text-white" href="{{ $billUrl }}">Buka tagihan</a>@endif
                                                <a href="{{ $profile }}#tagihan">Riwayat bayar</a>
                                                <a href="{{ route('owner.tenants.edit', $lease->tenant_id) }}">Edit penghuni</a>
                                                @if ($canLeave)<a class="text-amber-900" href="{{ $profile }}#keluar">Penghuni keluar</a>@endif
                                            @elseif ($vacant)
                                                <a class="col-span-2 bg-brand-700 text-white" href="{{ route('owner.tenants.create', ['kamar' => $room->id]) }}">Isi kamar</a>
                                            @endif
                                            <a class="{{ $canLeave ? '' : 'col-span-2' }}" href="{{ $detail }}">Detail kamar</a>
                                        </div>
                                    </div>
                                </dialog>
                            @endunless
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
        <p role="status" x-cloak x-show="!visibleCount($root)" class="rounded-lg bg-white p-4 text-sm text-slate-600">Tidak ada hasil. Cek nama atau pilih Tampilkan semua.</p>
    @endif
</section>
