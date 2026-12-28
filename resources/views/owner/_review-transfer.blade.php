@php
    use App\Support\Owner\Fmt;
    $proof = $i->pendingProof;
    $url = route('transfer.show', $proof);
@endphp
<details class="w-full" @if ($tab === 'verifikasi' || $selectedId === $i->id) open @endif>
    <summary class="cursor-pointer rounded-lg bg-navy px-3 py-3 font-semibold text-white">Periksa transfer</summary>
    <div class="space-y-3 pt-3">
        <p class="wrap-break-down rounded-lg bg-slate-50 p-3 text-sm">Pengelola, saya sudah transfer <strong>{{ Fmt::rp($i->total_amount) }}</strong> untuk tagihan {{ $i->number }}, {{ $i->periodLabel() }}. Mohon diperiksa.</p>
        <p class="text-xs text-slate-600">Dikirim {{ Fmt::date($proof->created_at->copy()->timezone('Asia/Jakarta'), 'j M Y H:i') }} WIB</p>
        <a class="block text-center font-semibold text-brand-700" href="{{ $url }}" target="_blank" rel="noopener">
            <img loading="lazy" src="{{ $url }}" alt="Bukti transfer {{ $i->number }}" class="mx-auto mb-2 max-h-48 w-full rounded-lg border bg-slate-50 object-contain">
            Perbesar bukti transfer ↗
        </a>
        <form method="POST" action="{{ route('owner.transfer.review', $proof) }}" class="space-y-3 rounded-lg border p-3">
            @csrf
            <input type="hidden" name="decision" value="approve">
            <label class="block">Tanggal dana masuk
                <input required type="date" name="paid_on" value="{{ $today->toDateString() }}" max="{{ $today->toDateString() }}" class="{{ $in }}">
            </label>
            <label class="block">Catatan kuitansi (opsional)
                <textarea name="receipt_note" maxlength="200" rows="2" placeholder="Contoh: panjar sewa bulan depan" class="{{ $in }}"></textarea>
            </label>
            <label class="flex items-start gap-2">
                <input type="checkbox" name="checked" value="1" required class="mt-1 h-4 w-4 shrink-0">
                <span>Saya sudah cek rekening tujuan dan mutasi. Dana {{ Fmt::rp($i->total_amount) }} masuk dan sesuai.</span>
            </label>
            <button class="w-full rounded-lg bg-brand-700 px-2 py-2 font-semibold text-white">Terima &amp; tandai lunas</button>
        </form>
        <details>
            <summary class="cursor-pointer py-2 font-semibold text-amber-900">Minta kirim ulang</summary>
            <form method="POST" action="{{ route('owner.transfer.review', $proof) }}" class="space-y-2">
                @csrf
                <input type="hidden" name="decision" value="reject">
                <label class="block">Alasan untuk penghuni
                    <textarea name="reason" required maxlength="200" rows="3" placeholder="Contoh: Nominal terpotong di foto. Unggah foto lengkap." class="{{ $in }}"></textarea>
                </label>
                <button class="w-full rounded-lg border border-amber-300 bg-amber-50 p-2 font-semibold text-amber-900">Kirim alasan ke portal</button>
            </form>
        </details>
    </div>
</details>
