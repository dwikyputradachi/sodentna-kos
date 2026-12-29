@php use App\Support\Owner\Fmt; @endphp
@foreach ($i->payments as $p)
    @if ($p->receipt)
        <div class="w-full space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-2.5 text-xs">
            <div class="font-bold text-navy">{{ Fmt::rp($p->amount) }} · {{ Fmt::date($p->paid_on) }}</div>
            <a href="{{ $p->receipt->url() }}" target="_blank" rel="noopener" class="block font-semibold text-brand-700">Kuitansi {{ $p->receipt->number }} →</a>
            <a href="{{ route('receipt.pdf', $p->receipt->token) }}" class="block font-semibold text-brand-700 underline">Unduh Kuitansi PDF</a>
            <form method="POST" action="{{ route('owner.billing.send', [$i,'receipt']) }}" target="_blank">
                @csrf
                <input type="hidden" name="payment_id" value="{{ $p->id }}">
                <button class="w-full rounded-lg bg-brand px-3 py-2 font-semibold text-white">Kirim Kuitansi via WA</button>
            </form>
            @php $receiptLog = ($receiptLogs[$i->id] ?? collect())->last(fn ($l) => $l->payment_id ? (int) $l->payment_id === (int) $p->id : str_contains($l->body, $p->receipt->token)); @endphp
            @if ($receiptLog)<x-owner.log-note :log="$receiptLog" />@endif
            @include('owner._receipt-note-form', ['payment' => $p])
            @if ($p->proof)<a href="{{ route('transfer.show', $p->proof) }}" target="_blank" rel="noopener" class="block text-brand-700 underline">Lihat bukti transfer</a>@endif
            <details>
                <summary class="cursor-pointer font-semibold text-brand-700">Koreksi pembayaran</summary>
                <form method="POST" action="{{ route('owner.payments.update', $p) }}" class="mt-2 space-y-2" onsubmit="return confirm('Kuitansi lama akan dibatalkan dan diganti. Pastikan nominal uang yang diterima sudah benar.')">
                    @csrf @method('PUT')
                    <input type="hidden" name="from_billing" value="1">
                    <label class="block">Tanggal bayar<input name="paid_on" type="date" required value="{{ $p->paid_on->toDateString() }}" max="{{ $today->toDateString() }}" class="{{ $in }}"></label>
                    <label class="block">Sewa diterima (Rp)<input type="number" name="rent_amount" min="0" max="{{ $i->remainingRent()+$p->rent_amount }}" required value="{{ $p->rent_amount }}" class="{{ $in }}"></label>
                    <label class="block">Deposit diterima (Rp)<input type="number" name="deposit_amount" min="0" max="{{ $i->remainingDeposit()+$p->deposit_amount }}" required value="{{ $p->deposit_amount }}" class="{{ $in }}"></label>
                    @if ($i->deposit_amount > 0)<label class="block">Tanggal bayar sisa deposit (opsional)<input type="date" name="deposit_due_date" value="{{ $i->deposit_due_date?->toDateString() }}" class="{{ $in }}"></label>@endif
                    <label class="block">Metode<select name="method" class="{{ $in }}"><option value="transfer" @selected($p->method === 'transfer')>Transfer</option><option value="cash" @selected($p->method === 'cash')>Tunai</option></select></label>
                    <input name="reason" required maxlength="200" placeholder="Alasan koreksi" class="{{ $in }}">
                    <input type="hidden" name="note" value="{{ $p->note }}">
                    <button class="w-full rounded-lg bg-navy p-2 font-semibold text-white">Simpan koreksi &amp; buat kuitansi</button>
                </form>
            </details>
            <details>
                <summary class="cursor-pointer text-slate-500">Batalkan pembayaran</summary>
                <form method="POST" action="{{ route('owner.payments.void', $p) }}" class="mt-2 space-y-2" onsubmit="return confirm('Batalkan pembayaran ini?')">
                    @csrf
                    <input name="reason" required maxlength="200" placeholder="Alasan pembatalan" class="{{ $in }}">
                    <button class="w-full rounded-lg border border-red-200 p-2 text-red-700">Batalkan pembayaran</button>
                </form>
            </details>
        </div>
    @endif
@endforeach
