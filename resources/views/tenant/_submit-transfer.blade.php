@php use App\Support\Owner\Fmt; @endphp
@if ($i->pendingProof)
    <div class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-950">
        <strong>Bukti sudah diterima.</strong> Pengelola akan memeriksa dana masuk. Tidak perlu transfer lagi.
        <a class="mt-2 block font-semibold underline" target="_blank" rel="noopener" href="{{ route('transfer.show', $i->pendingProof) }}">Lihat bukti transfer</a>
    </div>
@elseif ($i->rental?->status === 'ended')
    <p class="mt-3 text-sm">Sewa sudah berakhir. Hubungi pengelola untuk penyelesaian tagihan ini.</p>
@else
    @if ($i->latestProof?->status === 'rejected')
        <div class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-950">
            <strong>Kirim ulang bukti.</strong> {{ $i->latestProof->reason }}
            <p>Jika uang sudah terpotong, jangan transfer lagi. Periksa bukti atau temui Pengelola.</p>
        </div>
    @endif
    <details class="mt-3 border-t border-slate-100 pt-3" data-payment>
        <summary class="w-fit cursor-pointer rounded-lg bg-brand-700 px-4 py-3 font-semibold text-white">{{ $i->latestProof?->status === 'rejected' ? 'Kirim ulang bukti' : 'Bayar Tagihan' }}</summary>
        <fieldset class="mt-3">
            <legend class="mb-2 font-semibold text-navy">Pilih metode pembayaran</legend>
            <div class="grid grid-cols-2 gap-2">
                @foreach (['transfer' => 'Transfer bank', 'cash' => 'Tunai'] as $value => $label)
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 p-3 has-checked:border-brand has-checked:bg-brand-50">
                        <input type="radio" name="metode-{{ $i->id }}" value="{{ $value }}" class="accent-teal-700">{{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <p data-cash hidden class="mt-3 rounded-lg bg-slate-50 p-3">Serahkan uang langsung kepada Pengelola dan sebutkan nomor kamar. Pengelola akan mencatat pembayaran. Kuitansi muncul setelah pembayaran dicatat.</p>
        <div data-transfer hidden class="mt-3">
            @php $account = \App\Models\PaymentAccount::current($i->property_id); @endphp
            @if ($account)
                <div class="space-y-1 rounded-xl bg-slate-50 p-3">
                    <strong>{{ $account->bank }} · a.n. {{ $account->holder }}</strong>
                    <div class="flex flex-wrap items-center justify-between gap-1">
                        <span data-rekening class="break-all font-mono text-lg font-semibold text-navy">{{ $account->account }}</span>
                        <button type="button" data-copy class="rounded-lg border bg-white px-3 py-2 font-medium text-brand-700">Salin rekening</button>
                    </div>
                    <p>Sisa tagihan <strong>{{ Fmt::rp($i->remaining()) }}</strong>. Setelah transfer, unggah buktinya di sini.</p>
                </div>
                <form class="mt-3 space-y-3" method="POST" action="{{ route('tenant.transfer.store', $i) }}" enctype="multipart/form-data">
                    @csrf
                    <label class="block">
                        <span class="font-semibold text-navy">Bukti transfer</span>
                        <span class="block text-xs text-slate-600">JPG atau PNG, maksimal 4 MB. Pastikan tujuan, tanggal, dan nominal terlihat. Tutupi saldo jika perlu.</span>
                        <span class="relative mt-2 flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-3 text-sm text-brand-700 focus-within:ring-2 focus-within:ring-teal-600">
                            <span class="shrink-0 font-semibold">Pilih foto</span>
                            <span data-filename class="truncate text-xs text-slate-600">Belum dipilih</span>
                            <input required type="file" name="proof" accept="image/jpeg,image/png" class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                        </span>
                    </label>
                    <p data-error role="alert" class="text-red-700"></p>
                    <div data-preview hidden>
                        <img alt="Pratinjau bukti transfer" class="mx-auto max-h-72 max-w-full rounded-lg border object-contain">
                        <p class="my-3 rounded-lg bg-brand-50 p-3 text-sm text-navy">Pengelola, berikut bukti transfer saya untuk tagihan {{ $i->number }}, {{ $i->periodLabel() }}. Mohon diperiksa.</p>
                        <button disabled type="submit" class="w-full rounded-lg bg-brand-700 p-3 font-semibold text-white disabled:opacity-60">Kirim konfirmasi ke Pengelola</button>
                        <p class="mt-2 text-xs text-slate-600">Pengelola akan memeriksa jumlah dana yang diterima dan memperbarui sisa tagihan.</p>
                    </div>
                </form>
            @else
                <p class="rounded-lg bg-amber-50 p-3">Rekening belum tersedia. Jangan transfer dulu. Hubungi Pengelola untuk memastikan rekening tujuan.</p>
            @endif
        </div>
    </details>
@endif
