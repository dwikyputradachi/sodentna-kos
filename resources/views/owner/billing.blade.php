@php
    use App\Support\Owner\Billing;
    use App\Support\Owner\Fmt;

    // Keep the existing search, tab totals and payment endpoints.
    $windows = ['overdue' => 'Terlambat', 'due' => 'Jatuh tempo hari ini', 'h3' => 'Jatuh tempo 1–3 hari lagi'];
    $window = request()->string('waktu')->toString();
    $selectedId = request()->integer('pilih');
    if ($tab === 'perhatian' && isset($windows[$window])) {
        $rows = $rows->where('s.key', $window);
    } elseif ($selectedId && $tab === 'semua') {
        $rows = $rows->where('i.id', $selectedId);
    }

    $tabs = [
        'verifikasi' => 'Cek transfer',
        'perhatian' => 'Perlu perhatian',
        'belum' => 'Belum jatuh tempo',
        'lunas' => 'Lunas',
        'semua' => 'Semua',
    ];
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
@endphp

<x-owner.layout title="Tagihan & Pembayaran" active="billing">
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <x-owner.header title="Tagihan & Pembayaran" subtitle="Buka Cek transfer untuk memeriksa bukti. Untuk tunai, pilih Catat pembayaran pada tagihan." />

            <a href="{{ route('owner.whatsapp') }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-navy transition hover:border-brand hover:bg-slate-50">
                <span>Pengiriman Otomatis WA</span>
            </a>
        </div>

        {{-- Notifikasi --}}
        @if (session('ok'))
            <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                <span>{{ session('ok') }}</span>
            </div>
        @endif

        @if (session('err'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('err') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
            </div>
        @endif

        <style>
            @media (max-width: 1279px) {
                #daftar-tagihan, #daftar-tagihan tbody {display:block}
                #daftar-tagihan thead {display:none}
                #daftar-tagihan tr {display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); padding:.5rem}
                #daftar-tagihan td {padding:.6rem;text-align:left;white-space:normal;overflow-wrap:anywhere}
                #daftar-tagihan td[data-label]::before {content:attr(data-label);display:block;font-size:.85rem;color:#475569;margin-bottom:.25rem}
                #daftar-tagihan td:last-child {grid-column:1/-1}
                #daftar-tagihan td:last-child > div {width:100%}
            }
        </style>
        @if ($selectedId || $q !== '')
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-brand-50 p-3 text-sm">
                <span>Ringkasan sesuai pencarian. Periksa nama, kamar dan periode sebelum mencatat pembayaran.</span>
                <a class="font-semibold text-brand-700 underline" href="{{ route('owner.billing', ['tab' => 'semua']) }}">Lihat semua tagihan</a>
            </div>
        @endif
        {{-- 1. RINGKASAN KEUANGAN PENAGIHAN (4 KPI CARDS) --}}
        <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <span class="text-xs font-medium text-slate-500">Tagihan Bulan Ini</span>
                <div class="mt-1.5 text-lg font-bold text-navy tabular-nums sm:text-xl">{{ Fmt::rp($stats['total']) }}</div>
            </div>

            <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/30 p-4">
                <span class="text-xs font-medium text-emerald-800">Sudah Lunas (Bulan Ini)</span>
                <div class="mt-1.5 text-lg font-bold text-emerald-700 tabular-nums sm:text-xl">{{ Fmt::rp($stats['paid']) }}</div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <span class="text-xs font-medium text-slate-500">Belum lunas (termasuk verifikasi)</span>
                <div class="mt-1.5 text-lg font-bold text-navy tabular-nums sm:text-xl">{{ Fmt::rp($stats['open']) }}</div>
            </div>

            <div class="rounded-xl border {{ $stats['late'] > 0 ? 'border-red-200 bg-red-50/30' : 'border-slate-200 bg-white' }} p-4">
                <span class="text-xs font-medium {{ $stats['late'] > 0 ? 'text-red-700' : 'text-slate-500' }}">Tunggakan Terlambat</span>
                <div class="mt-1.5 text-lg font-bold tabular-nums sm:text-xl {{ $stats['late'] > 0 ? 'text-red-600' : 'text-navy' }}">{{ Fmt::rp($stats['late']) }}</div>
            </div>
        </div>

        {{-- 2. BAR TAB & PENCARIAN --}}
        <div id="cari-tagihan" class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3.5 2xl:flex-row 2xl:items-center">
            {{-- Tab Status --}}
            <div class="flex flex-wrap gap-1.5 text-xs">
                @foreach ($tabs as $k => $l)
                    @php $active = $tab === $k; @endphp
                    <a
                        href="{{ route('owner.billing', ['tab' => $k, 'q' => $q ?: null]) }}"
                        class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 font-semibold transition {{ $active ? 'bg-navy text-white shadow-2xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-navy' }}"
                    >
                        <span>{{ $l }}</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[11px] tabular-nums {{ $active ? 'bg-white/20 text-white' : 'bg-white text-slate-600' }}">
                            {{ $counts[$k] ?? 0 }}
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- Form Pencarian --}}
            <form method="GET" action="{{ route('owner.billing') }}" class="flex flex-wrap items-center gap-2 sm:flex-nowrap">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    placeholder="Cari nama, kamar, atau no. tagihan..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20 sm:w-72"
                >
                <button class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-navy transition hover:bg-slate-50">
                    Cari
                </button>
                @if ($q !== '')
                    <a href="{{ route('owner.billing', ['tab' => $tab]) }}" class="whitespace-nowrap px-2 py-1.5 text-xs font-medium text-slate-500 hover:text-red-600">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        @if ($tab === 'perhatian' && isset($windows[$window]))
            <div class="flex flex-wrap justify-between gap-2 rounded-lg bg-amber-50 p-3 text-sm">
                <b>{{ $windows[$window] }} ({{ $rows->count() }})</b>
                <a href="{{ route('owner.billing') }}" class="font-semibold underline">Tampilkan semua yang perlu perhatian</a>
            </div>
        @endif
        {{-- 3. TABEL TAGIHAN & PEMBAYARAN --}}
        <x-owner.card>
            <div class="overflow-x-auto">
                <table id="daftar-tagihan" class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Tagihan</th>
                            <th class="px-4 py-3 text-left font-semibold">Penghuni</th>
                            <th class="px-4 py-3 text-left font-semibold">Kamar</th>
                            <th class="px-4 py-3 text-right font-semibold">Nominal</th>
                            <th class="px-4 py-3 text-left font-semibold">Jatuh Tempo</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-left font-semibold">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rows as $row)
                            @php
                                $i = $row['i'];
                                $s = $row['s'];
                                $logs = $last[$i->id] ?? collect();
                            @endphp
                            <tr id="tagihan-{{ $i->id }}" class="align-top transition hover:bg-slate-50/60 target:bg-teal-50/50">
                                {{-- Nomor & Periode Tagihan --}}
                                <td data-label="Tagihan" class="whitespace-nowrap px-4 py-3.5">
                                    <div class="font-mono text-xs font-semibold text-navy">{{ $i->number }}</div>
                                    <div class="mt-0.5 text-xs text-slate-500">{{ $i->periodLabel() }}</div>
                                </td>

                                {{-- Nama Penghuni --}}
                                <td data-label="Penghuni" class="px-4 py-3.5">
                                    <a href="{{ route('owner.tenants.show', $i->rental->tenant_id) }}" class="font-semibold text-navy transition hover:text-brand-700 hover:underline">
                                        {{ $i->rental->tenant->name }}
                                    </a>
                                </td>

                                {{-- Nomor Kamar --}}
                                <td data-label="Kamar" class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2.5 py-0.5 font-mono text-xs font-bold text-navy">
                                        {{ $i->rental->room->code }}
                                    </span>
                                </td>

                                {{-- Nominal --}}
                                <td data-label="Jumlah" class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <div class="font-bold text-navy tabular-nums">{{ Fmt::rp($i->total_amount) }}</div>
                                    @if ($i->deposit_amount > 0)
                                        <div class="mt-0.5 text-[11px] text-slate-400">Termasuk deposit {{ Fmt::rp($i->deposit_amount) }}</div>
                                    @endif
                                </td>

                                {{-- Jatuh Tempo --}}
                                <td data-label="Jatuh tempo" class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">
                                    {{ Fmt::date($i->due_date) }}
                                </td>

                                {{-- Status --}}
                                <td data-label="Status" class="whitespace-nowrap px-4 py-3.5">
                                    <x-owner.badge :label="$s['label']" />
                                </td>

                                {{-- Kolom Aksi --}}
                                <td class="px-4 py-3.5">
                                    <div class="flex w-64 flex-col items-start gap-2">
                                        {{-- Tombol Pengingat WA (jika belum lunas & ada jadwal aksi) --}}
                                        @if ($s['action'])
                                            <div class="w-full">
                                                <form method="POST" action="{{ route('owner.billing.send', [$i, $s['action']]) }}" target="_blank">
                                                    @csrf
                                                    <button class="w-full rounded-lg bg-brand px-3 py-1.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                                                        {{ Billing::actionLabel($s['action']) }}
                                                    </button>
                                                </form>
                                                @if ($logs->has($s['action']))
                                                    <div class="mt-1"><x-owner.log-note :log="$logs[$s['action']]" /></div>
                                                @endif
                                            </div>
                                        @endif

                                        {{-- JIKA BELUM LUNAS: Catat Pembayaran & Batalkan Tagihan --}}
                                        @if ($i->pendingProof && $i->status === 'unpaid')
                                            @include('owner._review-transfer')
                                        @elseif ($i->status === 'unpaid')
                                            <details @if ($selectedId === (int) $i->id) open @endif class="w-full rounded-lg border border-slate-200 bg-white shadow-2xs">
                                                <summary class="cursor-pointer px-3 py-3 text-xs font-semibold text-navy hover:bg-slate-50">
                                                    + Catat Pembayaran
                                                </summary>
                                                <form method="POST" action="{{ route('owner.billing.pay', $i) }}" data-konfirmasi="Catat pembayaran {{ Fmt::rp($i->total_amount) }} dari {{ $i->rental->tenant->name }}, kamar {{ $i->rental->room->code }} untuk {{ $i->periodLabel() }}?" onsubmit="return confirm(this.dataset.konfirmasi)" class="space-y-2.5 border-t border-slate-100 bg-slate-50/50 p-3">
                                                    @csrf
                                                    <div>
                                                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Tanggal bayar</label>
                                                        <input type="date" name="paid_on" value="{{ $today->toDateString() }}" max="{{ $today->toDateString() }}" required class="{{ $in }}">
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Metode</label>
                                                        <select name="method" class="{{ $in }}">
                                                            <option value="transfer">Transfer Bank</option>
                                                            <option value="cash">Tunai</option>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Catatan kuitansi (opsional)</label>
                                                        <textarea name="receipt_note" maxlength="200" rows="2" placeholder="Contoh: panjar sewa bulan depan" class="{{ $in }}"></textarea>
                                                        <details class="mt-2">
                                                            <summary class="cursor-pointer text-xs text-slate-600">Catatan internal</summary>
                                                            <input name="note" maxlength="200" aria-label="Catatan internal" placeholder="Tidak tercetak di kuitansi" class="{{ $in }} mt-1">
                                                        </details>
                                                    </div>
                                                    <button class="w-full rounded-lg bg-navy px-3 py-2 text-xs font-semibold text-white transition hover:bg-navy-800">
                                                        Simpan Pembayaran
                                                    </button>
                                                </form>
                                            </details>

                                            <details class="w-full">
                                                <summary class="cursor-pointer px-1 text-[11px] font-medium text-slate-400 hover:text-red-600">
                                                    Batalkan tagihan
                                                </summary>
                                                <form method="POST" action="{{ route('owner.billing.void', $i) }}" onsubmit="return confirm('Batalkan tagihan ini?')" class="mt-1.5 space-y-2 rounded-lg border border-red-200 bg-red-50/50 p-2.5">
                                                    @csrf
                                                    <input name="reason" required maxlength="200" placeholder="Alasan pembatalan..." class="{{ $in }}">
                                                    <button class="w-full rounded-md border border-red-200 bg-white px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">
                                                        Konfirmasi Batal
                                                    </button>
                                                </form>
                                            </details>

                                        {{-- JIKA SUDAH LUNAS: Kirim & Lihat Kuitansi --}}
                                        @elseif ($i->status === 'paid' && $i->payment?->receipt)
                                            <div class="w-full space-y-1.5">
                                                <form method="POST" action="{{ route('owner.billing.send', [$i, 'receipt']) }}" target="_blank">
                                                    @csrf
                                                    <button class="w-full rounded-lg bg-brand px-3 py-1.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                                                        Kirim Kuitansi via WA
                                                    </button>
                                                </form>
                                                @if ($logs->has('receipt'))
                                                    <x-owner.log-note :log="$logs['receipt']" />
                                                @endif

                                                <div class="rounded-lg border border-slate-100 bg-slate-50 px-2.5 py-2 text-xs">
                                                    <a href="{{ $i->payment->receipt->url() }}" target="_blank" rel="noopener noreferrer" class="font-mono font-semibold text-brand-700 hover:underline">
                                                        Kuitansi {{ $i->payment->receipt->number }} →
                                                    </a>
                                                    <a href="{{ route('receipt.pdf', $i->payment->receipt->token) }}" class="mt-2 block font-semibold text-brand-700 underline">Unduh Kuitansi PDF</a>
                                                    @include('owner._receipt-note-form', ['payment' => $i->payment])
                                                    @if ($i->payment->proof)
                                                        <a class="mt-2 block font-semibold text-brand-700 underline" target="_blank" rel="noopener" href="{{ route('transfer.show', $i->payment->proof) }}">Lihat bukti transfer</a>
                                                    @endif
                                                    <div class="mt-0.5 text-[11px] text-slate-500">
                                                        Lunas {{ Fmt::date($i->payment->paid_on) }} · {{ $i->payment->methodLabel() }}
                                                    </div>
                                                </div>
                                            </div>

                                            <details class="w-full">
                                                <summary class="cursor-pointer px-1 text-[11px] font-medium text-slate-400 hover:text-red-600">
                                                    Batalkan pembayaran
                                                </summary>
                                                <form method="POST" action="{{ route('owner.payments.void', $i->payment) }}" onsubmit="return confirm('Batalkan pembayaran ini? Tagihan akan kembali berstatus belum lunas.')" class="mt-1.5 space-y-2 rounded-lg border border-red-200 bg-red-50/50 p-2.5">
                                                    @csrf
                                                    <input name="reason" required maxlength="200" placeholder="Alasan pembatalan..." class="{{ $in }}">
                                                    <button class="w-full rounded-md border border-red-200 bg-white px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">
                                                        Batalkan Pembayaran
                                                    </button>
                                                </form>
                                            </details>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
                                    {{ $q !== '' ? 'Tidak ditemukan tagihan untuk pencarian "' . $q . '".' : 'Tidak ada daftar tagihan pada kategori ini.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>

        <p class="text-xs text-slate-400">
            Catatan: Tagihan bulanan diterbitkan otomatis {{ \App\Actions\GenerateInvoices::LEAD_DAYS }} hari sebelum tanggal jatuh tempo, mengikuti tanggal masuk masing-masing penghuni.
        </p>
    </div>
</x-owner.layout>