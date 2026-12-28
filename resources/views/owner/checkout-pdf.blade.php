@php use App\Support\Owner\Fmt; @endphp
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Penyelesaian Keluar Kamar</title>
<style>
    @page { margin: 17mm 20mm; }
    body { font-family:'DejaVu Sans',sans-serif;font-size:10pt;color:#12294a;line-height:1.4; }
    header { text-align:center;border-bottom:1px solid #94a3b8;margin-bottom:15px;padding-bottom:10px; }
    h1 { font-size:14pt; } h2 { font-size:11pt;margin:14px 0 6px; }
    table { border-collapse:collapse;width:100%; } td { padding:5px;vertical-align:top;border-bottom:1px solid #e2e8f0; }
    .label { width:40%; } .amount { text-align:right; } .total { font-weight:bold; } p { overflow-wrap:break-word; }
</style>
</head><body>
<header>
    @if ($pdfLogo)<img src="{{ $pdfLogo }}" style="max-height:40px;max-width:220px;" alt="{{ $c->property->name }}">@else<strong>{{ $c->property->name }}</strong>@endif
    <p>{{ $c->property->address }}</p>
    <h1>DOKUMEN PENYELESAIAN KELUAR KAMAR</h1><p>Nomor catatan: {{ $c->id }}</p>
</header>
<table>
    <tr><td class="label">Penghuni</td><td>{{ $rental->tenant->name }}</td></tr>
    <tr><td class="label">Kamar</td><td>{{ $rental->room->code }}</td></tr>
    <tr><td class="label">Masa sewa</td><td>{{ Fmt::date($rental->start_date) }} – {{ Fmt::date($rental->end_date) }}</td></tr>
    <tr><td class="label">Tanggal pemeriksaan</td><td>{{ Fmt::date($c->inspection_date) }}</td></tr>
    <tr><td class="label">Tanggal penyelesaian</td><td>{{ Fmt::date($s->settled_on) }}</td></tr>
</table>
<h2>Catatan kondisi kamar</h2><p>{{ $c->condition_notes ?: 'Tidak ada catatan kondisi.' }}</p>
<p>Foto pemeriksaan: {{ count($c->photos ?? []) }} berkas tersimpan di website.</p>
<h2>Rincian kerusakan & deposit</h2>
<table>
    <tr><td>Deposit awal</td><td class="amount">{{ Fmt::rp($s->deposit_amount) }}</td></tr>
    @foreach ($c->damages as $damage)<tr><td>{{ $damage->description }}</td><td class="amount">{{ Fmt::rp($damage->cost) }}</td></tr>@endforeach
    <tr><td>Potongan deposit</td><td class="amount">-{{ Fmt::rp($s->deducted) }}</td></tr>
    @if ($s->adjustment_note)<tr><td colspan="2">Penyesuaian: {{ $s->adjustment_note }}</td></tr>@endif
    @if ($s->shortfall > 0)<tr><td>Kerusakan melebihi deposit</td><td class="amount">{{ Fmt::rp($s->shortfall) }}</td></tr>@endif
    <tr class="total"><td>Deposit dikembalikan</td><td class="amount">{{ Fmt::rp($s->refund) }}</td></tr>
    @if ($s->method)<tr><td>Metode pengembalian</td><td>{{ $s->method === 'cash' ? 'Tunai' : 'Transfer' }}</td></tr>@endif
    <tr><td>Nomor kuitansi</td><td>{{ $s->number ?? 'Tidak ada pengembalian' }}</td></tr>
</table>
<p>Dokumen ini merangkum catatan penyelesaian yang telah disimpan di sistem. Bukan tanda tangan serah terima baru.</p>
</body></html>
