@php
    use App\Support\Owner\{Billing, Fmt};
    use App\Support\Tenant\DemoTenant;
    $wa = 'https://wa.me/' . Billing::phone(DemoTenant::OWNER_WA);
@endphp

<x-tenant.layout title="Tagihan" active="bills">
    <div>
        <h1 class="text-xl font-semibold tracking-tight text-navy">Tagihan</h1>
        <p class="mt-0.5 text-sm text-slate-500">Rincian tagihan sewa, status pembayaran, dan kuitansi Anda.</p>
    </div>

    @if ($invoices->isEmpty())
        @include('tenant._first-payment')
        <x-owner.card>
            <div class="flex flex-col items-center justify-center space-y-1.5 p-8 text-center">
                <p class="text-sm font-medium text-navy">Belum ada tagihan</p>
                <p class="max-w-sm text-xs text-slate-500">Tagihan sewa bulanan akan dibuat otomatis oleh sistem dan muncul di halaman ini.</p>
            </div>
        </x-owner.card>
    @else
        <div class="space-y-3">
            @foreach ($invoices as $row)
                @php
                    $i = $row['i'];
                    $s = $row['s'];
                    $isUnpaid = $i->status === 'unpaid';
                @endphp

                <div class="rounded-xl border border-slate-200 bg-white p-4 text-sm transition sm:p-5 {{ $isUnpaid ? 'border-l-4 border-l-amber-400' : '' }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-medium text-slate-400">{{ $i->number }}</span>
                                <span class="text-xs text-slate-300">•</span>
                                <span class="text-xs font-medium text-slate-600">{{ $i->periodLabel() }}</span>
                            </div>

                            <div class="text-xl font-bold tracking-tight text-navy sm:text-2xl">{{ Fmt::rp($i->total_amount) }}</div>

                            <div class="text-xs text-slate-500">
                                Jatuh tempo <span class="font-medium text-slate-700">{{ Fmt::date($i->due_date) }}</span>
                            </div>
                        </div>

                        <x-owner.badge :label="$s['label']" />
                    </div>

                    @if ($i->deposit_amount > 0)
                        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                            <span>Sewa kamar: <strong class="font-semibold text-navy">{{ Fmt::rp($i->rent_amount) }}</strong></span>
                            <span>Deposit (dana titipan): <strong class="font-semibold text-navy">{{ Fmt::rp($i->deposit_amount) }}</strong></span>
                        </div>
                    @endif

                    @if ($isUnpaid || $i->payment?->receipt)
                        <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
                            @if ($isUnpaid)
                                <a
                                    href="{{ $wa . '?text=' . rawurlencode('Halo, saya sudah membayar tagihan ' . $i->number . ' sebesar ' . Fmt::rp($i->total_amount) . '.') }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-brand px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-brand-700"
                                >
                                    <span>Konfirmasi Pembayaran via WhatsApp</span>
                                </a>
                            @elseif ($i->payment?->receipt)
                                <a
                                    href="{{ $i->payment->receipt->url() }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 hover:text-brand hover:underline"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                    </svg>
                                    <span>Lihat Kuitansi {{ $i->payment->receipt->number }}</span>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="rounded-xl border border-slate-200/80 bg-white px-4 py-3 text-xs leading-relaxed text-slate-500">
            <strong class="font-semibold text-navy">Cara pembayaran:</strong> Transfer sesuai nominal tagihan ke rekening yang diberikan pengelola, lalu tekan tombol konfirmasi WhatsApp. Pengelola akan memverifikasi pembayaran dan menerbitkan kuitansi di sini.
        </div>
    @endif
</x-tenant.layout>