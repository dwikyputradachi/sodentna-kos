@php use App\Support\Owner\Fmt; @endphp

<x-tenant.layout title="Riwayat Pembayaran" active="history">
    <div>
        <h1 class="text-xl font-semibold tracking-tight text-navy">Riwayat Pembayaran</h1>
        <p class="mt-0.5 text-sm text-slate-500">Daftar pembayaran yang telah diverifikasi beserta kuitansi resminya.</p>
    </div>

    <x-owner.card>
        @if ($payments->isEmpty())
            <div class="flex flex-col items-center justify-center space-y-1.5 p-8 text-center">
                <p class="text-sm font-medium text-navy">Belum ada pembayaran tercatat</p>
                <p class="max-w-sm text-xs text-slate-500">Pembayaran yang sudah dikonfirmasi pengelola akan muncul di sini lengkap dengan kuitansinya.</p>
            </div>
        @else
            {{-- Tampilan Kartu (Mobile-First) --}}
            <div class="divide-y divide-slate-100 sm:hidden">
                @foreach ($payments as $p)
                    <div class="space-y-2.5 p-4 text-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-semibold text-navy">{{ $p->invoice->periodLabel() }}</div>
                                <div class="text-xs text-slate-500">{{ Fmt::date($p->paid_on) }} · {{ $p->methodLabel() }}</div>
                            </div>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Lunas</span>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <span class="font-bold text-navy">{{ Fmt::rp($p->amount) }}</span>
                            @if ($p->receipt)
                                <a href="{{ $p->receipt->url() }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-lg bg-brand-50 px-2.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                                    <span>{{ $p->receipt->number }}</span>
                                </a>
                            @else
                                <span class="text-xs text-slate-400">Tanpa kuitansi</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Tampilan Tabel (Tablet & Desktop) --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80">
                        <tr>
                            @foreach (['Periode', 'Tanggal bayar', 'Jumlah', 'Metode', 'Kuitansi'] as $h)
                                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-slate-500">{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($payments as $p)
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="px-4 py-3.5 font-semibold text-navy">{{ $p->invoice->periodLabel() }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ Fmt::date($p->paid_on) }}</td>
                                <td class="px-4 py-3.5 font-semibold text-navy">{{ Fmt::rp($p->amount) }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $p->methodLabel() }}</td>
                                <td class="px-4 py-3.5">
                                    @if ($p->receipt)
                                        <a href="{{ $p->receipt->url() }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 font-medium text-brand-700 hover:text-brand hover:underline">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                                            <span>{{ $p->receipt->number }}</span>
                                        </a>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-owner.card>
</x-tenant.layout>