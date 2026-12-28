@php
    use App\Support\InvoiceState;
    use App\Support\Owner\Billing;
    use App\Support\Owner\Fmt;

    $tabs = ['aktif' => 'Aktif', 'dipesan' => 'Dipesan', 'alumni' => 'Alumni'];
    $in = 'mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'block text-xs font-semibold text-slate-700';
@endphp

<x-owner.layout title="Penghuni" active="tenants">
    <div
        class="space-y-6"
        x-data="{
            openAddAlumni: false,
            editAlumni: {}
        }"
    >
        {{-- Header --}}
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <x-owner.header title="Penghuni" subtitle="Daftar penghuni aktif, reservasi kamar, dan riwayat alumni." />

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('owner.tenants', ['tab'=>'riwayat']) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-navy">Riwayat Bulanan</a>
                @if ($tab === 'alumni')
                    <button
                        type="button"
                        @click="openAddAlumni = true"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700"
                    >
                        <span>+ Tambah Alumni</span>
                    </button>
                @else
                    <button
                        type="button"
                        @click="openAddAlumni = true"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-navy transition hover:border-brand hover:bg-slate-50"
                    >
                        <span>+ Tambah Alumni</span>
                    </button>
                    <a href="{{ route('owner.tenants.create') }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                        <span>+ Tambah Penghuni</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Notifikasi & Error --}}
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

        {{-- Bar Tab & Pencarian --}}
        <div class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3.5 lg:flex-row lg:items-center">
            <div class="flex flex-wrap gap-1.5 text-xs">
                @foreach ($tabs as $k => $l)
                    @php $active = $tab === $k; @endphp
                    <a
                        href="{{ route('owner.tenants', ['tab' => $k, 'q' => $q ?: null]) }}"
                        class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 font-semibold transition {{ $active ? 'bg-navy text-white shadow-2xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-navy' }}"
                    >
                        <span>{{ $l }}</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[11px] tabular-nums {{ $active ? 'bg-white/20 text-white' : 'bg-white text-slate-600' }}">
                            {{ $counts[$k] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('owner.tenants') }}" class="flex flex-wrap items-center gap-2 sm:flex-nowrap">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="relative w-full sm:w-72">
                    <input
                        type="search"
                        name="q"
                        value="{{ $q }}"
                        placeholder="Cari nama, kamar, atau WA..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                </div>
                <button class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-navy transition hover:bg-slate-50">
                    Cari
                </button>
                @if ($q !== '')
                    <a href="{{ route('owner.tenants', ['tab' => $tab]) }}" class="whitespace-nowrap px-2 py-1.5 text-xs font-medium text-slate-500 hover:text-red-600">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Tabel Daftar Penghuni --}}
        <x-owner.card>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Penghuni</th>
                            <th class="px-4 py-3 text-left font-semibold">Kamar</th>
                            <th class="px-4 py-3 text-left font-semibold">WhatsApp</th>
                            <th class="px-4 py-3 text-left font-semibold">{{ $tab === 'alumni' ? 'Periode Sewa' : 'Mulai Sewa' }}</th>
                            @if ($tab !== 'alumni')
                                <th class="px-4 py-3 text-right font-semibold">Tarif</th>
                                <th class="px-4 py-3 text-left font-semibold">Tagihan Bulan Ini</th>
                            @endif
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            @if ($tab === 'alumni')
                                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rows as $row)
                            @php
                                $t = $row['t'];
                                $rt = $row['r'];
                            @endphp
                            <tr class="transition hover:bg-slate-50/70">
                                {{-- Nama Penghuni --}}
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('owner.tenants.show', $t) }}" class="font-semibold text-navy transition hover:text-brand-700 hover:underline">
                                        {{ $t->name }}
                                    </a>
                                    @if ($rt->co_occupant_name)
                                        <div class="mt-0.5 text-xs text-slate-500">&amp; {{ $rt->co_occupant_name }}</div>
                                    @endif
                                </td>

                                {{-- Nomor Kamar --}}
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2.5 py-0.5 font-mono text-xs font-bold text-navy">
                                        {{ $rt->room->code }}
                                    </span>
                                </td>

                                {{-- WhatsApp --}}
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600 tabular-nums">
                                    {{ $t->phone ?: '—' }}
                                </td>

                                {{-- Tanggal Mulai / Periode Alumni --}}
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">
                                    {{ $tab === 'alumni'
                                        ? Fmt::date($rt->start_date) . ' – ' . Fmt::date($rt->end_date)
                                        : Fmt::date($rt->start_date) }}
                                </td>

                                {{-- Tarif & Tagihan (Non-Alumni) --}}
                                @if ($tab !== 'alumni')
                                    <td class="whitespace-nowrap px-4 py-3.5 text-right font-semibold text-navy tabular-nums">
                                        {{ Fmt::rp($rt->rate) }}
                                    </td>

                                    @php
                                        $iv = $invoices[$rt->id] ?? null;
                                        $st = $iv ? InvoiceState::of($iv) : null;
                                    @endphp
                                    <td class="px-4 py-3.5">
                                        @if ($iv)
                                            <div class="flex flex-wrap items-center gap-2">
                                                <x-owner.badge :label="$st['label']" />
                                                @if ($st['action'])
                                                    <form method="POST" action="{{ route('owner.billing.send', [$iv, $st['action']]) }}" target="_blank">
                                                        @csrf
                                                        <button class="rounded-md bg-brand px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-brand-700">
                                                            {{ Billing::actionLabel($st['action']) }}
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400">—</span>
                                        @endif
                                    </td>
                                @endif

                                {{-- Status Sewa --}}
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <x-owner.badge :label="$tab === 'alumni' ? 'Alumni' : $rt->statusLabel()" />
                                </td>

                                {{-- Aksi CRUD Alumni --}}
                                @if ($tab === 'alumni')
                                    <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                @click="editAlumni = {
                                                    action: '{{ route('owner.tenants.alumni.update', $rt) }}',
                                                    name: @js($t->name),
                                                    phone: @js($t->phone),
                                                    room_id: '{{ $rt->room_id }}',
                                                    start_date: '{{ $rt->start_date?->toDateString() }}',
                                                    end_date: '{{ $rt->end_date?->toDateString() }}'
                                                }"
                                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-navy transition hover:border-brand hover:bg-slate-50"
                                            >
                                                Edit
                                            </button>

                                            <form method="POST" action="{{ route('owner.tenants.alumni.destroy', $rt) }}" onsubmit="return confirm('Hapus riwayat alumni {{ $t->name }} (Kamar {{ $rt->room->code }})?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $tab === 'alumni' ? 6 : 7 }}" class="px-4 py-10 text-center text-sm text-slate-500">
                                    {{ $q !== '' ? 'Tidak ditemukan penghuni untuk pencarian "' . $q . '" di tab ini.' : 'Belum ada data penghuni di kategori ini.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>

        {{-- MODAL TAMBAH RIWAYAT ALUMNI --}}
        <div x-show="openAddAlumni" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.outside="openAddAlumni = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-navy">Tambah Riwayat Alumni</h3>
                    <button type="button" @click="openAddAlumni = false" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>

                <form method="POST" action="{{ route('owner.tenants.alumni.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <label class="block">
                        <span class="{{ $lbl }}">Nama Penghuni <span class="text-red-500">*</span></span>
                        <input name="name" required placeholder="Nama lengkap" class="{{ $in }}">
                    </label>

                    <label class="block">
                        <span class="{{ $lbl }}">Nomor WhatsApp <span class="text-red-500">*</span></span>
                        <input type="tel" inputmode="tel" name="phone" required placeholder="08xxxxxxxxxx" class="{{ $in }} tabular-nums">
                    </label>

                    <label class="block">
                        <span class="{{ $lbl }}">Nomor Kamar <span class="text-red-500">*</span></span>
                        <select name="room_id" required class="{{ $in }}">
                            <option value="">— Pilih nomor kamar —</option>
                            @foreach ($rooms as $rm)
                                <option value="{{ $rm->id }}">{{ $rm->code }} · {{ $rm->floor->name }}</option>
                            @endforeach
                        </select>
                    </label>

                    <div class="grid grid-cols-2 gap-3">
                        <label class="block">
                            <span class="{{ $lbl }}">Tanggal Masuk <span class="text-red-500">*</span></span>
                            <input type="date" name="start_date" required class="{{ $in }}">
                        </label>

                        <label class="block">
                            <span class="{{ $lbl }}">Tanggal Keluar <span class="text-red-500">*</span></span>
                            <input type="date" name="end_date" required class="{{ $in }}">
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="openAddAlumni = false" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Batal
                        </button>
                        <button class="rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">
                            Simpan Alumni
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL EDIT RIWAYAT ALUMNI --}}
        <div x-show="!!editAlumni.action" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.outside="editAlumni = {}" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-navy">Edit Riwayat Alumni</h3>
                    <button type="button" @click="editAlumni = {}" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>

                <form method="POST" :action="editAlumni?.action" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <label class="block">
                        <span class="{{ $lbl }}">Nama Penghuni <span class="text-red-500">*</span></span>
                        <input name="name" x-model="editAlumni.name" required class="{{ $in }}">
                    </label>

                    <label class="block">
                        <span class="{{ $lbl }}">Nomor WhatsApp <span class="text-red-500">*</span></span>
                        <input type="tel" inputmode="tel" name="phone" x-model="editAlumni.phone" required class="{{ $in }} tabular-nums">
                    </label>

                    <label class="block">
                        <span class="{{ $lbl }}">Nomor Kamar <span class="text-red-500">*</span></span>
                        <select name="room_id" x-model="editAlumni.room_id" required class="{{ $in }}">
                            @foreach ($rooms as $rm)
                                <option value="{{ $rm->id }}">{{ $rm->code }} · {{ $rm->floor->name }}</option>
                            @endforeach
                        </select>
                    </label>

                    <div class="grid grid-cols-2 gap-3">
                        <label class="block">
                            <span class="{{ $lbl }}">Tanggal Masuk <span class="text-red-500">*</span></span>
                            <input type="date" name="start_date" x-model="editAlumni.start_date" required class="{{ $in }}">
                        </label>

                        <label class="block">
                            <span class="{{ $lbl }}">Tanggal Keluar <span class="text-red-500">*</span></span>
                            <input type="date" name="end_date" x-model="editAlumni.end_date" required class="{{ $in }}">
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editAlumni = {}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Batal
                        </button>
                        <button class="rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-owner.layout>