@php
    use App\Models\MaintenanceRecord;
    use App\Models\Room;
    use App\Support\Owner\Fmt;

    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'mb-1.5 block text-xs font-semibold text-slate-700';
@endphp

<x-owner.layout :title="'Kamar ' . $room->code" active="rooms">
    <div class="space-y-6">
        {{-- Breadcrumb & Header --}}
        <div>
            <a href="{{ route('owner.rooms') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                <span>Kembali ke Kamar &amp; Lantai</span>
            </a>

            <div class="mt-2">
                <x-owner.header :title="'Kamar ' . $room->code" :subtitle="$room->floor->name . ' · ' . $room->type->name . ' · ' . $room->type->priceLabel()">
                    <x-owner.badge :label="$room->statusLabel()" />
                </x-owner.header>
            </div>
        </div>

        {{-- Notifikasi --}}
        @if (session('ok'))
            <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                <span>{{ session('ok') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc space-y-0.5 pl-4">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 1. KONTROL STATUS & DATA KAMAR --}}
        <div class="grid gap-5 lg:grid-cols-2">
            {{-- Ubah Status --}}
            <x-owner.card title="Status kamar" note="Status Terisi/Dipesan otomatis mengikuti data sewa aktif.">
                <form method="POST" action="{{ route('owner.rooms.status', $room) }}" onsubmit="return confirm('Ubah status kamar ini?')" class="space-y-4 p-5 text-sm">
                    @csrf
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3.5 py-2.5">
                        <span class="text-xs font-medium text-slate-500">Status saat ini</span>
                        <x-owner.badge :label="$room->statusLabel()" />
                    </div>

                    <label class="block">
                        <span class="{{ $lbl }}">Ubah menjadi</span>
                        <select name="status" class="{{ $in }}">
                            @foreach (Room::STATUSES as $k => $l)
                                <option value="{{ $k }}" @selected($room->status === $k)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block">
                        <span class="{{ $lbl }}">Keterangan <span class="font-normal text-slate-400">(opsional)</span></span>
                        <input name="note" placeholder="Mis. Pengecatan ulang dinding" class="{{ $in }}">
                    </label>

                    <div class="pt-1">
                        <button class="rounded-lg bg-navy px-4 py-2 text-xs font-semibold text-white transition hover:bg-navy-800">Ubah Status</button>
                    </div>
                </form>
            </x-owner.card>

            {{-- Data Kamar (Bisa Edit Kode, Lantai, Tipe & Catatan) --}}
            <div id="edit-kamar" class="scroll-mt-6">
                <x-owner.card title="Edit data & spesifikasi kamar" note="Tarif sewa dan deposit mengikuti tipe kamar yang dipilih.">
                    <form method="POST" action="{{ route('owner.rooms.update', $room) }}" class="space-y-4 p-5 text-sm">
                        @csrf
                        @method('PUT')

                        <div class="grid gap-4 sm:grid-cols-3">
                            <label class="block">
                                <span class="{{ $lbl }}">Nomor / kode kamar</span>
                                <input name="code" value="{{ old('code', $room->code) }}" required class="{{ $in }} font-semibold">
                            </label>

                            <label class="block">
                                <span class="{{ $lbl }}">Lantai</span>
                                <select name="floor_id" class="{{ $in }}">
                                    @foreach ($floors as $f)
                                        <option value="{{ $f->id }}" @selected($room->floor_id === $f->id)>{{ $f->name }}</option>
                                    @endforeach
                                </select>
                            </label>

                            <label class="block">
                                <span class="{{ $lbl }}">Tipe kamar</span>
                                <select name="room_type_id" class="{{ $in }}">
                                    @foreach ($types as $t)
                                        <option value="{{ $t->id }}" @selected($room->room_type_id === $t->id)>{{ $t->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>

                        <label class="block">
                            <span class="{{ $lbl }}">Catatan kamar <span class="font-normal text-slate-400">(opsional)</span></span>
                            <input name="notes" value="{{ old('notes', $room->notes) }}" placeholder="Mis. Jendela menghadap timur, AC baru" class="{{ $in }}">
                        </label>

                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-brand-50/60 px-3.5 py-2.5 text-xs text-slate-600">
                            <span>Tarif: <strong class="font-semibold text-navy">{{ $room->type->priceLabel() }}</strong></span>
                            <span>Deposit: <strong class="font-semibold text-navy">{{ Fmt::rp($room->type->deposit_amount) }}</strong></span>
                        </div>

                        <div>
                            <button class="rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">Simpan Perubahan</button>
                        </div>
                    </form>
                </x-owner.card>
            </div>
        </div>

        {{-- 2. RIWAYAT PENGHUNI KAMAR --}}
        <x-owner.card title="Riwayat penghuni kamar" note="Daftar penghuni yang sedang dan pernah menempati kamar ini.">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Penghuni</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Periode Sewa</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Tarif</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rentals as $rt)
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="px-4 py-3">
                                    <a href="{{ route('owner.tenants.show', $rt->tenant_id) }}" class="font-semibold text-brand-700 hover:text-brand hover:underline">
                                        {{ $rt->tenant->name }}
                                    </a>
                                    @if ($rt->co_occupant_name)
                                        <span class="text-slate-500"> &amp; {{ $rt->co_occupant_name }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                    {{ Fmt::date($rt->start_date) }} – {{ $rt->end_date ? Fmt::date($rt->end_date) : 'Sekarang' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-navy tabular-nums">
                                    {{ Fmt::rp($rt->rate) }}
                                </td>
                                <td class="px-4 py-3">
                                    <x-owner.badge :label="$rt->statusLabel()" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">Belum pernah ditempati penghuni.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>

        {{-- 3. RIWAYAT PERBAIKAN KAMAR --}}
        <x-owner.card title="Riwayat perbaikan & pemeliharaan" note="Seluruh laporan kerusakan dan penggantian fasilitas di kamar ini.">
            @if ($records->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/40 px-4 py-3 text-xs">
                    <span class="font-medium text-slate-500">Kategori:</span>
                    @foreach ($records->groupBy('category') as $cat => $g)
                        <span class="rounded-full border border-slate-200 bg-white px-2.5 py-0.5 font-medium text-slate-700">
                            {{ $cat }} × {{ $g->count() }}
                        </span>
                    @endforeach
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Tiket</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Tanggal</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Keterangan</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Biaya</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($records as $mr)
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <a href="{{ route('owner.maintenance.show', $mr) }}" class="font-mono text-xs font-semibold text-brand-700 hover:underline">
                                        {{ $mr->code() }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                                    {{ Fmt::date($mr->reported_on) }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-navy">{{ $mr->title }}</div>
                                    <div class="mt-0.5 text-xs text-slate-400">
                                        {{ $mr->rental ? $mr->rental->tenant->name : 'Kamar kosong' }} · {{ MaintenanceRecord::CAUSES[$mr->cause] ?? $mr->cause }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-navy tabular-nums">
                                    {{ $mr->cost ? Fmt::rp($mr->cost) : '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    <x-owner.badge :label="$mr->statusLabel()" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada catatan perbaikan untuk kamar ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>

        {{-- 4. LOG PERUBAHAN STATUS --}}
        <x-owner.card title="Log perubahan status">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Waktu</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Perubahan</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Catatan</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($room->logs as $l)
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="whitespace-nowrap px-4 py-2.5 text-xs text-slate-500">
                                    {{ Fmt::date($l->created_at->timezone('Asia/Jakarta'), 'j M Y H:i') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-2.5 font-medium text-navy">
                                    {{ Room::STATUSES[$l->from_status] ?? '—' }} → {{ Room::STATUSES[$l->to_status] ?? $l->to_status }}
                                </td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $l->note ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-2.5 text-xs text-slate-500">{{ $l->user->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada riwayat perubahan status.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>

        {{-- 5. HAPUS KAMAR --}}
        <x-owner.card title="Hapus kamar" note="Kamar hanya dapat dihapus jika berstatus Tersedia dan belum memiliki riwayat sewa, pengajuan, atau perbaikan.">
            <div class="flex flex-wrap items-center justify-between gap-4 p-5 text-sm">
                @if ($canDelete)
                    <p class="text-xs text-slate-600">Kamar <strong>{{ $room->code }}</strong> belum memiliki riwayat transaksi dan aman dihapus permanen.</p>
                    <form method="POST" action="{{ route('owner.rooms.destroy', $room) }}" onsubmit="return confirm('Hapus kamar {{ $room->code }} secara permanen?')">
                        @csrf
                        @method('DELETE')
                        <button class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                            Hapus Kamar {{ $room->code }}
                        </button>
                    </form>
                @else
                    <p class="text-xs text-slate-500">Kamar ini tidak dapat dihapus karena sedang ditempati/dipesan atau memiliki riwayat catatan di sistem.</p>
                @endif
            </div>
        </x-owner.card>
    </div>
</x-owner.layout>