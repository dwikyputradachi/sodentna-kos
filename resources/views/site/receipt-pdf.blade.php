@php use App\Support\Owner\Fmt; @endphp
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Kuitansi {{ $r->number }}</title>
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
@if ($voided)<p class="void">KUITANSI INI TELAH DIBATALKAN<br>{{ $p->void_reason }}</p>@endif
<header>
    @if ($pdfLogo)<img src="{{ $pdfLogo }}" alt="{{ $property->name }}" style="max-height:40px;max-width:220px;">@else<strong>{{ $property->name }}</strong>@endif
    <p class="muted">{{ $property->address }}</p><h1>KUITANSI PEMBAYARAN</h1><p>Nomor {{ $r->number }}</p>
</header>
<table>
    <tr><td class="label">Telah terima dari</td><td><strong>{{ $i->rental->tenant->name }}{{ $i->rental->co_occupant_name ? ' & '.$i->rental->co_occupant_name : '' }}</strong></td></tr>
    <tr><td class="label">Kamar</td><td>{{ $i->rental->room->code }}</td></tr>
    <tr><td class="label">Untuk pembayaran</td><td>Sewa kamar — {{ $i->periodLabel() }}</td></tr>
    <tr><td class="label">Metode</td><td>{{ $p->methodLabel() }}</td></tr>
    <tr><td class="label">Tanggal bayar</td><td>{{ Fmt::date($p->paid_on) }}</td></tr>
</table>
<table class="amounts">
    <tr><td>Sewa kamar</td><td class="amount">{{ Fmt::rp($p->rent_amount) }}</td></tr>
    @if ($p->deposit_amount > 0)<tr><td>Deposit (dana titipan)</td><td class="amount">{{ Fmt::rp($p->deposit_amount) }}</td></tr>@endif
    <tr class="total"><td>TOTAL</td><td class="amount">{{ Fmt::rp($p->amount) }}</td></tr>
</table>
<div class="signature">
    <p>{{ Fmt::date($r->issued_on) }}</p>
    <div class="signature-image">@if ($ownerSignature)<img src="{{ $ownerSignature }}" alt="Tanda tangan pengelola">@endif</div>
    <strong>{{ $ownerName }}</strong><p class="muted">Pengelola {{ $property->name }}</p>
</div>
</body></html>
