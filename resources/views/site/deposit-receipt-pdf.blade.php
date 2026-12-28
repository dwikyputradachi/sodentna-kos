@php use App\Support\Owner\Fmt; @endphp
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Kuitansi {{ $s->number }}</title>
    <style>
        @page { margin: 17mm 22mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #12294a; line-height: 1.45; }
        header { text-align:center; border-bottom: 1px solid #cbd5e1; padding-bottom: 12px; margin-bottom: 15px; }
        h1 { font-size: 14pt; margin: 7px 0 0; } p { margin: 5px 0; }
        .muted { color: #475569; } .void { color:#991b1b; background:#fef2f2; padding:8px; text-align:center; font-weight:bold; }
        table { border-collapse: collapse; width:100%; margin: 8px 0; } td { padding: 5px 0; vertical-align:top; }
        .label { width: 36%; color: #475569; } .amount { text-align:right; white-space:nowrap; }
        .amounts td { border-bottom:1px solid #e2e8f0; padding:9px 0; } .total td { font-weight:bold; font-size:13pt; border-top:2px solid #12294a; }
        .signature { width: 43%; margin-left:57%; text-align:center; margin-top:24px; page-break-inside:avoid; }
        .signature-image { height: 55px; margin:6px 0; } .signature-image img { max-height:55px; max-width:175px; }
    </style>
</head>
<body>
<header>
    @if ($pdfLogo)<img src="{{ $pdfLogo }}" alt="{{ $property->name }}" style="max-height:40px;max-width:220px;">@else<strong>{{ $property->name }}</strong>@endif
    <p class="muted">{{ $property->address }}</p><h1>KUITANSI PENGEMBALIAN DEPOSIT</h1><p>Nomor {{ $s->number }}</p>
</header>
<table>
    <tr><td class="label">Dibayarkan kepada</td><td><strong>{{ $rental->tenant->name }}{{ $rental->co_occupant_name ? ' & '.$rental->co_occupant_name : '' }}</strong></td></tr>
    <tr><td class="label">Kamar</td><td>{{ $rental->room->code }}</td></tr>
    <tr><td class="label">Masa sewa</td><td>{{ Fmt::date($rental->start_date) }} – {{ Fmt::date($rental->end_date) }}</td></tr>
    @if ($s->method)<tr><td class="label">Metode</td><td>{{ $s->method === 'cash' ? 'Tunai' : 'Transfer' }}</td></tr>@endif
    <tr><td class="label">Tanggal</td><td>{{ Fmt::date($s->settled_on) }}</td></tr>
</table>
<table class="amounts">
    <tr><td>Deposit diterima</td><td class="amount">{{ Fmt::rp($s->deposit_amount) }}</td></tr>
    @foreach ($damages as $damage)<tr><td>Kerusakan: {{ $damage->description }}</td><td class="amount">{{ Fmt::rp($damage->cost) }}</td></tr>@endforeach
    <tr><td>Total potongan deposit</td><td class="amount">-{{ Fmt::rp($s->deducted) }}</td></tr>
    @if ($s->adjustment_note)<tr><td colspan="2">Penyesuaian: {{ $s->adjustment_note }}</td></tr>@endif
    @if ($s->shortfall > 0)<tr><td colspan="2">Biaya kerusakan melebihi deposit sebesar {{ Fmt::rp($s->shortfall) }}; biaya di luar deposit dicatat terpisah.</td></tr>@endif
    <tr class="total"><td>DEPOSIT DIKEMBALIKAN</td><td class="amount">{{ Fmt::rp($s->refund) }}</td></tr>
</table>
<div class="signature">
    <p>{{ Fmt::date($s->settled_on) }}</p>
    <div class="signature-image">@if ($ownerSignature)<img src="{{ $ownerSignature }}" alt="Tanda tangan pengelola">@endif</div>
    <strong>{{ $ownerName }}</strong><p class="muted">Pengelola {{ $property->name }}</p>
</div>
</body></html>
