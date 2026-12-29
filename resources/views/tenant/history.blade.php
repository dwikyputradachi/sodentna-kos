@php use App\Support\Owner\Fmt; @endphp

<x-tenant.layout title="Riwayat Pembayaran" active="history">
    <div>
        <h1 class="text-xl font-semibold tracking-tight text-navy">Riwayat Pembayaran</h1>
        <p class="mt-0.5 text-sm text-slate-500">Daftar pembayaran yang diterima beserta kuitansi resmi Anda.</p>
    </div>

    @if ($payments->isEmpty())
        <x-owner.card>
            <div class="flex flex-col items-center justify-center space-y-1.5 p-8 text-center">
                <p class="text-sm font-medium text-navy">Belum ada pembayaran tercatat</p>
                <p class="max-w-sm text-xs text-slate-500">Pembayaran yang sudah dikonfirmasi pengelola akan muncul di sini lengkap dengan kuitansinya.</p>
            </div>
        </x-owner.card>
    @else
        <div class="space-y-3">
            @foreach ($payments as $p)
                <div class="rounded-xl border border-slate-200 bg-white p-4 text-sm transition sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($p->invoice?->number)
                                    <span class="font-mono text-xs font-medium text-slate-400">{{ $p->invoice->number }}</span>
                                    <span class="text-xs text-slate-300">•</span>
                                @endif
                                <span class="text-xs font-medium text-slate-600">{{ $p->invoice->periodLabel() }}</span>
                            </div>

                            <div class="text-xl font-bold tracking-tight text-navy sm:text-2xl">{{ Fmt::rp($p->amount) }}</div>

                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span>Dibayar <strong class="font-medium text-slate-700">{{ Fmt::date($p->paid_on) }}</strong></span>
                                <span class="text-slate-300">•</span>
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-medium text-slate-700">{{ $p->methodLabel() }}</span>
                            </div>
                        </div>

                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                            Diterima
                        </span>
                    </div>

                    @if ($p->receipt)
                        <div class="mt-3.5 border-t border-slate-100 pt-3">
                            <a
                                href="{{ $p->receipt->url() }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 hover:text-brand hover:underline"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                                <span>Lihat Kuitansi {{ $p->receipt->number }}</span>
                            </a>
                            <a href="{{ route('receipt.pdf', $p->receipt->token) }}" class="inline-flex rounded-lg bg-brand-700 px-3 py-2 text-xs font-semibold text-white">Unduh PDF</a>
                            @if ($p->proof)
                                <a class="mt-2 block text-xs font-semibold text-brand-700 underline" href="{{ route('transfer.show', $p->proof) }}" target="_blank" rel="noopener">Lihat bukti transfer</a>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</x-tenant.layout>