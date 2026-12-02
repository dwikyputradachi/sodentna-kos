@php
    use App\Support\Owner\{Billing, Fmt};
    use App\Support\Tenant\DemoTenant;

    $wa = 'https://wa.me/' . Billing::phone(DemoTenant::OWNER_WA);

    // Detail Rekening Bu Hesty (ganti sesuai rekening asli)
    $bankName    = 'BCA';
    $bankAccount = '1234567890';
    $bankHolder  = 'Hesty';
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

                    $msgTransfer = rawurlencode(
                        "Halo Bu Hesty, saya sudah melakukan pembayaran via *Transfer Bank* untuk tagihan *{$i->number}* ({$i->periodLabel()}) sebesar *" . Fmt::rp($i->total_amount) . "*. Berikut saya lampirkan bukti transfernya:"
                    );
                    $msgCash = rawurlencode(
                        "Halo Bu Hesty, saya ingin melakukan pembayaran secara *Tunai* untuk tagihan *{$i->number}* ({$i->periodLabel()}) sebesar *" . Fmt::rp($i->total_amount) . "*. Kapan saya bisa menyerahkan uangnya?"
                    );
                @endphp

                <div class="rounded-xl border border-slate-200 bg-white p-4 text-sm transition sm:p-5 {{ $isUnpaid ? 'border-l-4 border-l-amber-400' : '' }}" data-pay-box>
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

                    @if ($isUnpaid)
                        <div class="mt-3.5 border-t border-slate-100 pt-3" data-step-trigger>
                            <button
                                type="button"
                                data-open-pay
                                class="inline-flex items-center gap-2 rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-700"
                            >
                                <span>Bayar Tagihan</span>
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </button>
                        </div>

                        <div class="mt-3.5 hidden space-y-3.5 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5" data-step-panel>
                            <div>
                                <div class="mb-2 flex items-center justify-between">
                                    <span class="text-xs font-semibold text-navy">1. Pilih Metode Pembayaran</span>
                                    <button type="button" data-close-pay class="text-[11px] font-medium text-slate-400 hover:text-slate-600">Tutup</button>
                                </div>

                                <div class="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        data-method="transfer"
                                        class="flex flex-col items-start rounded-lg border border-slate-200 bg-white p-2.5 text-left transition hover:border-brand/50"
                                    >
                                        <span class="text-xs font-semibold text-navy">Transfer Bank</span>
                                        <span class="mt-0.5 text-[11px] text-slate-500">Kirim bukti transfer</span>
                                    </button>

                                    <button
                                        type="button"
                                        data-method="cash"
                                        class="flex flex-col items-start rounded-lg border border-slate-200 bg-white p-2.5 text-left transition hover:border-brand/50"
                                    >
                                        <span class="text-xs font-semibold text-navy">Tunai (Cash)</span>
                                        <span class="mt-0.5 text-[11px] text-slate-500">Serahkan ke pengelola</span>
                                    </button>
                                </div>
                            </div>

                            <div class="hidden space-y-3 border-t border-slate-200/80 pt-3" data-detail-transfer>
                                <div class="rounded-lg border border-slate-200 bg-white p-3 text-xs">
                                    <div class="flex items-center justify-between gap-3">
                                        <div>
                                            <span class="block text-slate-500">{{ $bankName }} · a.n. <strong class="font-medium text-slate-700">{{ $bankHolder }}</strong></span>
                                            <span class="mt-0.5 block font-mono text-sm font-bold tracking-wide text-navy" data-rek>{{ $bankAccount }}</span>
                                        </div>
                                        <button
                                            type="button"
                                            data-copy
                                            class="shrink-0 rounded-md border border-slate-300 bg-slate-50 px-2.5 py-1.5 font-medium text-slate-700 hover:bg-slate-100"
                                        >
                                            Salin
                                        </button>
                                    </div>
                                    <p class="mt-2 border-t border-slate-100 pt-2 text-[11px] text-slate-500">
                                        2. Transfer sebesar <strong class="text-navy">{{ Fmt::rp($i->total_amount) }}</strong>, lalu tekan tombol di bawah untuk mengirim bukti transfer via WhatsApp.
                                    </p>
                                </div>

                                <a
                                    href="{{ $wa . '?text=' . $msgTransfer }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-700 sm:w-auto"
                                >
                                    <span>Konfirmasi & Kirim Bukti Transfer via WhatsApp</span>
                                </a>
                            </div>

                            <div class="hidden space-y-3 border-t border-slate-200/80 pt-3" data-detail-cash>
                                <div class="rounded-lg border border-slate-200 bg-white p-3 text-xs text-slate-600">
                                    2. Tekan tombol di bawah untuk menghubungi pengelola dan mengatur waktu penyerahan uang tunai sebesar <strong class="text-navy">{{ Fmt::rp($i->total_amount) }}</strong>.
                                </div>

                                <a
                                    href="{{ $wa . '?text=' . $msgCash }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-700 sm:w-auto"
                                >
                                    <span>Konfirmasi Bayar Tunai via WhatsApp</span>
                                </a>
                            </div>
                        </div>
                    @elseif ($i->payment?->receipt)
                        <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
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
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <script>
        (function () {
            const boxes = document.querySelectorAll('[data-pay-box]');
            for (let idx = 0; idx < boxes.length; idx++) {
                const box = boxes[idx];
                const triggerWrap = box.querySelector('[data-step-trigger]');
                const openBtn     = box.querySelector('[data-open-pay]');
                const closeBtn    = box.querySelector('[data-close-pay]');
                const panel       = box.querySelector('[data-step-panel]');
                const btnTransfer = box.querySelector('[data-method="transfer"]');
                const btnCash     = box.querySelector('[data-method="cash"]');
                const detTransfer = box.querySelector('[data-detail-transfer]');
                const detCash     = box.querySelector('[data-detail-cash]');
                const copyBtn     = box.querySelector('[data-copy]');
                const rekText     = box.querySelector('[data-rek]');

                const baseBtnClass = 'flex flex-col items-start rounded-lg border p-2.5 text-left transition ';
                const activeClass  = baseBtnClass + 'border-brand bg-brand-50/40 ring-1 ring-brand';
                const idleClass    = baseBtnClass + 'border-slate-200 bg-white hover:border-brand/50';

                if (openBtn) {
                    openBtn.addEventListener('click', function () {
                        triggerWrap.classList.add('hidden');
                        panel.classList.remove('hidden');
                    });
                }

                if (closeBtn) {
                    closeBtn.addEventListener('click', function () {
                        panel.classList.add('hidden');
                        triggerWrap.classList.remove('hidden');
                    });
                }

                if (btnTransfer) {
                    btnTransfer.addEventListener('click', function () {
                        btnTransfer.className = activeClass;
                        btnCash.className = idleClass;
                        detTransfer.classList.remove('hidden');
                        detCash.classList.add('hidden');
                    });
                }

                if (btnCash) {
                    btnCash.addEventListener('click', function () {
                        btnCash.className = activeClass;
                        btnTransfer.className = idleClass;
                        detCash.classList.remove('hidden');
                        detTransfer.classList.add('hidden');
                    });
                }

                if (copyBtn) {
                    copyBtn.addEventListener('click', function () {
                        navigator.clipboard.writeText(rekText.textContent.trim());
                        copyBtn.textContent = 'Tersalin!';
                        setTimeout(function () { copyBtn.textContent = 'Salin'; }, 1500);
                    });
                }
            }
        })();
    </script>
</x-tenant.layout>