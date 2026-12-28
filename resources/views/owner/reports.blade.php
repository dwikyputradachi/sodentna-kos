@php
    use App\Support\Owner\Fmt;
    $t = $st['totals'];
    $q = $p['query'];
@endphp

<x-owner.layout title="Laporan Cashflow" active="reports">
    <x-owner.header title="Laporan Cashflow" :subtitle="$property->name . ' · ' . $p['label']">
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
                Unduh PDF detail
            </a>
            <a href="{{ route('owner.reports.print', $q) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Lihat / Cetak detail</a>
        </div>
    </x-owner.header>

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    @include('owner._period', ['route' => 'owner.reports', 'p' => $p])

    @if ($coverageNote)
        <p role="status" class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">{{ $coverageNote }}</p>
    @endif

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <h2 class="border-b border-slate-100 px-4 py-3 font-semibold text-navy">Ringkasan Cashflow</h2>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <td class="px-4 py-3 text-slate-600">Saldo awal</td>
                        <td class="px-4 py-3 text-right font-medium">{{ $balanceAvailable ? Fmt::rp($st['opening']) : 'Belum tersedia' }}</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 font-medium">Total uang masuk <span class="block text-xs font-normal text-slate-500">Sewa + deposit</span></td>
                        <td class="px-4 py-3 text-right font-semibold text-emerald-700">{{ Fmt::rp($t['in']) }}</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 font-medium">Total uang keluar</td>
                        <td class="px-4 py-3 text-right font-semibold text-red-700">{{ Fmt::rp($t['out']) }}</td>
                    </tr>
                    <tr class="bg-brand-50/40">
                        <td class="px-4 py-3 font-semibold">Saldo akhir</td>
                        <td class="px-4 py-3 text-right text-base font-bold text-navy">{{ $balanceAvailable ? Fmt::rp($st['closing']) : 'Belum tersedia' }}</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <h2 class="border-b border-slate-100 px-4 py-3 font-semibold text-navy">Rincian uang keluar</h2>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-slate-100">
                    @forelse ($outgoing as $category => $amount)
                        <tr>
                            <td class="px-4 py-3 text-slate-600">{{ $category }}</td>
                            <td class="px-4 py-3 text-right font-medium">{{ Fmt::rp($amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="px-4 py-4 text-slate-500">Tidak ada pengeluaran.</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="border-t border-slate-200">
                    <tr><td class="px-4 py-3 font-semibold">Total uang keluar</td><td class="px-4 py-3 text-right font-semibold text-red-700">{{ Fmt::rp($t['out']) }}</td></tr>
                </tfoot>
            </table>
        </section>
    </div>

    {{-- Tabel Rincian Transaksi --}}
    <details class="rounded-xl border border-slate-200 bg-white">
        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-navy">Rincian transaksi</summary>
        <div class="overflow-x-auto border-t border-slate-100">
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
    </details>
    <details class="rounded-xl border border-slate-200 bg-white">
        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-navy">Riwayat keluar-masuk barang</summary>
        <div class="border-t border-slate-100 p-4">
            @include('owner._stock-report')
        </div>
    </details>
</x-owner.layout>