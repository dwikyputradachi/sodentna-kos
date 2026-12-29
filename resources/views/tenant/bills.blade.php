@php use App\Support\Owner\Fmt; @endphp

<x-tenant.layout title="Tagihan" active="bills">
    <div>
        <h1 class="text-xl font-semibold tracking-tight text-navy">Tagihan</h1>
        <p class="mt-0.5 text-sm text-slate-500">Rincian tagihan sewa, status pembayaran, dan kuitansi Anda.</p>
    </div>

    @if (session('proof_ok'))<p role="status" class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900">{{ session('proof_ok') }}</p>@endif
    @if ($errors->any())<p role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</p>@endif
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

                <div class="rounded-xl border border-slate-200 bg-white p-4 text-sm transition sm:p-5 {{ $isUnpaid ? 'border-l-4 border-l-amber-400' : '' }}" id="tagihan-{{ $i->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-medium text-slate-400">{{ $i->number }}</span>
                                <span class="text-xs text-slate-300">•</span>
                                <span class="text-xs font-medium text-slate-600">{{ $i->periodLabel() }}</span>
                            </div>

                            <div class="text-xl font-bold tracking-tight text-navy sm:text-2xl">{{ Fmt::rp($i->total_amount) }}</div>

                            <div class="text-xs text-slate-500">
                                Jatuh tempo <span class="font-medium text-slate-700">{{ Fmt::date($i->effectiveDue()) }}</span>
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
                        @if ($i->payments->isNotEmpty())
                            <p class="mt-2 text-sm font-semibold text-emerald-700">Diterima {{ Fmt::rp($i->payments->sum('amount')) }} · Sisa tagihan {{ Fmt::rp($i->remaining()) }}</p>
                        @endif
                        @include('tenant._submit-transfer')
                    @endif
                    @foreach ($i->payments as $p)
                    @if ($p->receipt)
                        <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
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
                                <a class="text-xs font-semibold text-brand-700 underline" target="_blank" rel="noopener" href="{{ route('transfer.show', $p->proof) }}">Lihat bukti transfer</a>
                            @endif
                        </div>
                    @endif
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif

    <script>
        document.querySelectorAll('[data-payment]').forEach(box => {
            const transfer = box.querySelector('[data-transfer]');
            const cash = box.querySelector('[data-cash]');
            const form = box.querySelector('form');
            const file = form?.querySelector('input[type=file]');
            const preview = form?.querySelector('[data-preview]');
            const send = form?.querySelector('button[type=submit]');
            const error = form?.querySelector('[data-error]');
            let url;
            function reset() {
                if (!form) return;
                if (url) URL.revokeObjectURL(url);
                url = null;
                preview.hidden = send.disabled = true;
                error.textContent = '';
                form.querySelector('[data-filename]').textContent = 'Belum dipilih';
            }
            box.querySelectorAll('input[type=radio]').forEach(radio => radio.onchange = () => {
                transfer.hidden = radio.value !== 'transfer';
                cash.hidden = radio.value !== 'cash';
                if (transfer.hidden && form) { form.reset(); reset(); }
            });
            if (!form) return;
            const copy = box.querySelector('[data-copy]');
            copy.onclick = async () => {
                try {
                    await navigator.clipboard.writeText(box.querySelector('[data-rekening]').textContent.trim());
                    copy.textContent = 'Tersalin';
                } catch { copy.textContent = 'Tekan lama nomor untuk menyalin'; }
            };
            file.onchange = () => {
                reset();
                const photo = file.files[0];
                if (!photo) return;
                form.querySelector('[data-filename]').textContent = photo.name;
                if (!['image/jpeg','image/png'].includes(photo.type) || photo.size > 4194304) {
                    error.textContent = 'Pilih JPG atau PNG maksimal 4 MB.';
                    return;
                }
                const img = new Image();
                const current = url = URL.createObjectURL(photo);
                img.onload = () => {
                    if (url !== current) return;
                    if (Math.max(img.naturalWidth, img.naturalHeight) > 4096) {
                        error.textContent = 'Kecilkan foto hingga maksimal 4096 piksel per sisi.';
                        return;
                    }
                    preview.querySelector('img').src = current;
                    preview.hidden = send.disabled = false;
                };
                img.onerror = () => { if (url === current) error.textContent = 'Foto tidak bisa dibuka. Pilih foto lain.'; };
                img.src = current;
            };
            form.onsubmit = e => {
                if (send.disabled || transfer.hidden || preview.hidden) { e.preventDefault(); return; }
                send.disabled = true;
                send.textContent = 'Mengirim…';
            };
        });
    </script>
</x-tenant.layout>
