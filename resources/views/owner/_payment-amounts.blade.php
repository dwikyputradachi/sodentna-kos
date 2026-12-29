@php use App\Support\Owner\Fmt; @endphp
@php
    $rent = $i->remainingRent();
    $deposit = $i->remainingDeposit();
@endphp
<input type="hidden" name="expected_rent" value="{{ $rent }}">
<input type="hidden" name="expected_deposit" value="{{ $deposit }}">
<div class="space-y-2" x-data="{ rent: {{ $rent }}, deposit: {{ $deposit }} }">
    <label class="block text-xs font-semibold">Uang sewa diterima (Rp)
        <input type="number" name="rent_amount" min="0" max="{{ $rent }}" x-model.number="rent" value="{{ $rent }}" required class="{{ $in }}">
    </label>
    @if ($deposit > 0)
        <label class="block text-xs font-semibold">Uang deposit diterima (Rp)
            <input type="number" name="deposit_amount" min="0" max="{{ $deposit }}" x-model.number="deposit" value="{{ $deposit }}" required class="{{ $in }}">
        </label>
        <label x-show="deposit < {{ $deposit }}" class="block text-xs font-semibold">Tanggal bayar sisa deposit (jika dijanjikan)
            <input type="date" name="deposit_due_date" :disabled="deposit >= {{ $deposit }}" value="{{ $i->deposit_due_date?->toDateString() }}" class="{{ $in }}">
        </label>
    @else
        <input type="hidden" name="deposit_amount" value="0">
    @endif
    <div class="rounded bg-teal-50 p-2 text-xs space-y-1">
        <div class="flex justify-between gap-1"><span>Total diterima</span><b x-text="'Rp '+((Number(rent)||0)+(Number(deposit)||0)).toLocaleString('id-ID')">{{ Fmt::rp($rent+$deposit) }}</b></div>
        <div class="flex justify-between gap-1"><span>Sisa tagihan</span><b x-text="'Rp '+Math.max(0,{{ $rent+$deposit }}-(Number(rent)||0)-(Number(deposit)||0)).toLocaleString('id-ID')">Rp 0</b></div>
    </div>
</div>
