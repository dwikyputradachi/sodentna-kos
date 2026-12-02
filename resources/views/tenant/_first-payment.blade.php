@php
    use App\Support\Owner\{Billing, Fmt};
    use App\Support\Tenant\DemoTenant;

    $waFirst     = 'https://wa.me/' . Billing::phone(DemoTenant::OWNER_WA);
    $bankName    = 'BCA';
    $bankAccount = '1234567890';
    $bankHolder  = 'Hesty';
@endphp

@if ($rental && $first && $rental->status === 'reserved')
    @php
        $msgFirstTransfer = rawurlencode(
            "Halo Bu Hesty, saya ingin melakukan pembayaran awal kamar via *Transfer Bank* ({$first['label']}) sebesar *" . Fmt::rp($first['total']) . "*. Berikut saya lampirkan bukti transfernya:"
        );
        $msgFirstCash = rawurlencode(
            "Halo Bu Hesty, saya ingin melakukan pembayaran awal kamar secara *Tunai* ({$first['label']}) sebesar *" . Fmt::rp($first['total']) . "*. Kapan saya bisa menyerahkan uangnya?"
        );
    @endphp

    <x-owner.card title="Pembayaran awal" note="Kamar Anda sudah dipesan. Selesaikan pembayaran awal untuk mulai menempati kamar.">
        <div class="p-4 text-sm" data-pay-box>
            <dl class="space-y-2">
                <div class="flex justify-between">
                    <dt class="text-slate-500">{{ $first['label'] }}</dt>
                    <dd>{{ Fmt::rp($first['rent']) }}</dd>
                </div>
                @if ($first['deposit'] !== null)
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Deposit dana titipan</dt>
                        <dd>{{ Fmt::rp($first['deposit']) }}</dd>
                    </div>
                @endif
                <div class="flex justify-between border-t border-slate-100 pt-2 font-semibold text-navy">
                    <dt>Total awal</dt>
                    <dd>{{ Fmt::rp($first['total']) }}</dd>
                </div>
            </dl>

            <div class="mt-3.5 border-t border-slate-100 pt-3" data-step-trigger>
                <button
                    type="button"
                    data-open-pay
                    class="inline-flex items-center gap-2 rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-700"
                >
                    <span>Bayar Tagihan Awal</span>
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
                            2. Transfer sebesar <strong class="text-navy">{{ Fmt::rp($first['total']) }}</strong>, lalu tekan tombol di bawah untuk mengirim bukti transfer via WhatsApp.
                        </p>
                    </div>

                    <a
                        href="{{ $waFirst . '?text=' . $msgFirstTransfer }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-700 sm:w-auto"
                    >
                        <span>Konfirmasi & Kirim Bukti Transfer via WhatsApp</span>
                    </a>
                </div>

                <div class="hidden space-y-3 border-t border-slate-200/80 pt-3" data-detail-cash>
                    <div class="rounded-lg border border-slate-200 bg-white p-3 text-xs text-slate-600">
                        2. Tekan tombol di bawah untuk menghubungi pengelola dan mengatur waktu penyerahan uang tunai sebesar <strong class="text-navy">{{ Fmt::rp($first['total']) }}</strong>.
                    </div>

                    <a
                        href="{{ $waFirst . '?text=' . $msgFirstCash }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-700 sm:w-auto"
                    >
                        <span>Konfirmasi Bayar Tunai via WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>
    </x-owner.card>
@endif