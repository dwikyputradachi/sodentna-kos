@php
    use App\Support\Owner\Fmt;
    $t = $st['totals'];
    $q = request()->only(['bulan', 'tahun']);
@endphp

<x-owner.layout title="Laporan" active="reports">
    <x-owner.header title="Laporan Keuangan" :subtitle="$property->name . ' · ' . $p['label']">
        <div class="flex flex-wrap gap-2">
            <a
                href="{{ route('owner.reports.excel', $q) }}"
                class="rounded-lg bg-brand px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-700"
            >
                Unduh Excel
            </a>
            <a
                href="{{ route('owner.reports.print', $q + ['unduh' => 1]) }}"
                class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50"
            >
                Unduh PDF
            </a>
            <a href="{{ route('owner.reports.print', $q) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Lihat / Cetak</a>
        </div>
    </x-owner.header>

    @include('owner._period', ['route' => 'owner.reports', 'p' => $p])

    {{-- 2 Kartu Laporan Utama --}}
    <div class="grid gap-4 lg:grid-cols-2">
        {{-- Kartu 1: Hasil Operasional --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/70 px-4 py-3">
                <h2 class="text-sm font-semibold text-navy">Hasil operasional</h2>
            </div>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <td class="px-4 py-2.5 font-medium text-slate-700">Pendapatan sewa</td>
                        <td class="px-4 py-2.5 text-right font-medium text-emerald-600">+ {{ Fmt::rp($t['rent']) }}</td>
                    </tr>
                    @if ($t['other'] > 0)
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-slate-700">Potongan deposit</td>
                            <td class="px-4 py-2.5 text-right font-medium text-emerald-600">+ {{ Fmt::rp($t['other']) }}</td>
                        </tr>
                    @endif
                    @forelse ($byCategory as $cat => $amt)
                        <tr>
                            <td class="px-4 py-2 pl-7 text-slate-600">{{ $cat }}</td>
                            <td class="px-4 py-2 text-right text-red-600">− {{ Fmt::rp($amt) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-2.5 pl-7 text-slate-400" colspan="2">Tidak ada pengeluaran</td>
                        </tr>
                    @endforelse
                    <tr class="border-t-2 border-slate-200 bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-800">Hasil operasional</td>
                        <td class="px-4 py-3 text-right text-base font-bold text-navy">{{ Fmt::rp($t['operating']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Kartu 2: Arus Kas --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/70 px-4 py-3">
                <h2 class="text-sm font-semibold text-navy">Rekap Arus Kas</h2>
            </div>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <td class="px-4 py-2.5 text-slate-600">Saldo awal</td>
                        <td class="px-4 py-2.5 text-right font-medium text-slate-800">{{ Fmt::rp($st['opening']) }}</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 text-slate-600">Sewa masuk</td>
                        <td class="px-4 py-2.5 text-right font-medium text-emerald-600">+ {{ Fmt::rp($t['rent']) }}</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 text-slate-600">Titipan deposit masuk</td>
                        <td class="px-4 py-2.5 text-right font-medium text-emerald-600">+ {{ Fmt::rp($t['deposit']) }}</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 text-slate-600">Pengeluaran operasional</td>
                        <td class="px-4 py-2.5 text-right font-medium text-red-600">− {{ Fmt::rp($t['expense']) }}</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 text-slate-600">Pengembalian deposit</td>
                        <td class="px-4 py-2.5 text-right font-medium text-red-600">− {{ Fmt::rp($t['refund']) }}</td>
                    </tr>
                    <tr class="border-t-2 border-slate-200 bg-brand-50/40">
                        <td class="px-4 py-3 font-semibold text-slate-800">Saldo akhir kas</td>
                        <td class="px-4 py-3 text-right text-base font-bold text-navy">{{ Fmt::rp($st['closing']) }}</td>
                    </tr>
                    <tr class="bg-amber-50/40">
                        <td class="px-4 py-2.5 text-xs font-medium text-amber-900">Titipan deposit dipegang</td>
                        <td class="px-4 py-2.5 text-right text-xs font-semibold text-amber-900">{{ Fmt::rp($depositHeld) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tabel Rincian Transaksi --}}
    <x-owner.card title="Rincian Transaksi">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Tanggal</th>
                        <th class="px-4 py-3 text-left font-semibold">Keterangan</th>
                        <th class="px-4 py-3 text-left font-semibold">Referensi</th>
                        <th class="px-4 py-3 text-right font-semibold">Masuk</th>
                        <th class="px-4 py-3 text-right font-semibold">Keluar</th>
                        <th class="px-4 py-3 text-right font-semibold">Saldo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($live as $e)
                        <tr class="hover:bg-slate-50/60">
                            <td class="whitespace-nowrap px-4 py-2.5 text-xs text-slate-500">{{ Fmt::date($e['date']) }}</td>
                            <td class="px-4 py-2.5 text-slate-800">{{ $e['desc'] }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-xs text-slate-500">{{ $e['ref'] ?: '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right font-medium text-emerald-600">{{ $e['in'] ? '+ ' . Fmt::rp($e['in']) : '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right font-medium text-red-600">{{ $e['out'] ? '− ' . Fmt::rp($e['out']) : '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right font-semibold text-slate-800">{{ Fmt::rp($e['balance']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada transaksi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-owner.card>
    <x-owner.card title="Keluar-masuk barang" note="Jumlah fisik per periode. Pembelian masuk kas; pemakaian tidak dicatat ulang sebagai pengeluaran uang.">
        @include('owner._stock-report')
    </x-owner.card>
</x-owner.layout>