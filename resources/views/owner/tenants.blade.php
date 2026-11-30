@php
    use App\Support\InvoiceState;
    use App\Support\Owner\Billing;
    use App\Support\Owner\Fmt;

    $tabs = ['aktif' => 'Aktif', 'dipesan' => 'Dipesan', 'alumni' => 'Alumni'];
@endphp

<x-owner.layout title="Penghuni" active="tenants">
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <x-owner.header title="Penghuni" subtitle="Daftar penghuni aktif, reservasi kamar, dan riwayat alumni." />

            <a href="{{ route('owner.tenants.create') }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                <span>+ Tambah Penghuni</span>
            </a>
        </div>

        {{-- Bar Tab & Pencarian --}}
        <div class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3.5 lg:flex-row lg:items-center">
            {{-- Tab Status --}}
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

            {{-- Form Pencarian --}}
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
                            <th class="px-4 py-3 text-left font-semibold">{{ $tab === 'alumni' ? 'Periode Terakhir' : 'Mulai Sewa' }}</th>
                            <th class="px-4 py-3 text-right font-semibold">Tarif</th>
                            @if ($tab !== 'alumni')
                                <th class="px-4 py-3 text-left font-semibold">Tagihan Bulan Ini</th>
                            @endif
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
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

                                {{-- Tarif --}}
                                <td class="whitespace-nowrap px-4 py-3.5 text-right font-semibold text-navy tabular-nums">
                                    {{ Fmt::rp($rt->rate) }}
                                </td>

                                {{-- Tagihan & Aksi Kirim WA (khusus non-alumni) --}}
                                @if ($tab !== 'alumni')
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
    </div>
</x-owner.layout>