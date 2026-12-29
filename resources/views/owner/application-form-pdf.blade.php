@php
    $line = fn ($label, $value) => '<table class="field"><tr><td class="label">'.e($label).'</td><td class="colon">:</td><td class="value">'.($value !== null && $value !== '' ? e($value) : '&nbsp;').'</td></tr></table>';
    $box = fn ($on) => $on ? '[X]' : '[ ]';
@endphp
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Formulir {{ $f['names'][0] ?? '' }}</title>
<style>
    @page { size:A4 portrait; margin:17mm 20mm; }
    body { font-family:'DejaVu Sans',sans-serif; font-size:9.5pt; line-height:1.4; color:#111; }
    .sheet + .sheet { page-break-before:always; }
    header { text-align:center;border-bottom:2px solid #111;padding-bottom:9px;margin-bottom:14px; }
    h1 { font-size:12.5pt;line-height:1.35;margin:0; } h2 { font-size:10.5pt;margin:10px 0 5px; }
    section { margin-bottom:12px; } p { margin:5px 0; }
    table { border-collapse:collapse;width:100%; } .field td { padding:2px 0;vertical-align:top; }
    .label { width:39%; } .colon { width:3%; } .value { border-bottom:1px dotted #555;overflow-wrap:break-word; }
    ol { padding-left:20px;margin-top:5px; } li { margin-bottom:5px;text-align:justify; }
    .signatures td { width:50%;text-align:center;vertical-align:top;padding:5px; }
    .signature-image { margin:5px auto;height:75px; } .signature-image img { max-height:75px;max-width:180px; }
    footer { font-size:8pt;color:#475569;border-top:1px solid #aaa;margin-top:25px;padding-top:8px; }
    .pledge { text-align:justify;line-height:1.6; } .date { text-align:right;margin-top:26px; }
</style>
</head><body>
<article class="sheet">
    <header>@if ($pdfLogo)<img src="{{ $pdfLogo }}" alt="{{ $f['property'] }}" style="max-height:36px;max-width:190px;margin-bottom:5px;">@endif<h1>FORMULIR<br>DATA PENGHUNI &amp; PERATURAN<br>{{ strtoupper($f['property']) }}</h1><p>Alamat: {{ $f['address'] }}</p></header>
    <section>
        <h2>A. DATA PRIBADI PENGHUNI</h2>
        @if (count($f['names']) > 1)
            {!! $line('Nama Lengkap 1', $f['names'][0]) !!}
            {!! $line('Nama Lengkap 2', $f['names'][1]) !!}
        @else
            {!! $line('Nama Lengkap', $f['names'][0] ?? '') !!}
        @endif
        {!! $line('Tempat / Tanggal Lahir', trim(($f['birthPlace'] ?? '').($f['birthDate'] ? ', '.$f['birthDate'] : ''), ', ')) !!}
        {!! $line('Alamat Asal', $f['originAddress']) !!}
        {!! $line('No. KTP / Identitas', $f['idNumber']) !!}
        {!! $line('No. Telepon / WhatsApp', $f['phone']) !!}
        {!! $line('Agama', $f['religion']) !!}
        {!! $line('Pekerjaan / Status', $box($f['job']['mahasiswa']).' Mahasiswa   '.$box($f['job']['karyawan']).' Karyawan   '.$box($f['job']['otherChecked']).' Lainnya: '.$f['job']['other']) !!}
        {!! $line('Nama Instansi / Kampus / Perusahaan', $f['institution']) !!}
    </section>
    <section>
        <h2>B. DATA KONTAK DARURAT</h2>
        {!! $line('Nama Kontak Darurat', $f['emergency']['name']) !!}
        {!! $line('Hubungan', $f['emergency']['relation']) !!}
        {!! $line('No. Telepon Darurat', $f['emergency']['phone']) !!}
        {!! $line('Alamat Kontak Darurat', $f['emergency']['address']) !!}
    </section>
    <section>
        <h2>C. DATA KAMAR, SEWA &amp; DEPOSIT</h2>
        {!! $line('Nomor Kamar', $f['room']) !!}
        {!! $line($f['end'] ? 'Tanggal Masuk – Keluar' : 'Tanggal Masuk', $f['end'] ? $f['start'].' – '.$f['end'] : $f['start']) !!}
        {!! $line($f['mode'] === 'daily' ? 'Biaya Sewa Harian' : 'Biaya Sewa Bulanan', $f['rate']) !!}
        {!! $line('Deposit', $f['deposit']) !!}
        {!! $line('Metode Pembayaran', $box($f['payment'] === 'cash').' Tunai   '.$box($f['payment'] === 'transfer').' Transfer') !!}
    </section>
</article>
<article class="sheet">
    <section>
        <h2>D. PERATURAN KOS-KOSAN (BEBAS / CAMPUR)</h2>
        <ol>@foreach ($f['rules'] as $rule)<li>{{ $rule }}</li>@endforeach</ol>
        <p>Keadaan darurat / pengaduan: <strong>{{ $f['emergencyPhone'] }}</strong></p>
    </section>
</article>
<article class="sheet">
    <section>
        <h2>E. PERNYATAAN PENGHUNI</h2>
        <p class="pledge">{{ $f['pledge'] }}</p>
        <p class="date">{{ $f['city'] }}, {{ $f['date'] ?: '........................................' }}</p>
        <table class="signatures"><tr>
            <td>Tanda Tangan Penghuni
                <div class="signature-image">@if ($f['signature'])<img src="{{ $f['signature'] }}" alt="Tanda tangan penghuni">@endif</div>
                ({{ $f['names'][0] ?? '' }})
            </td>
            <td>Tanda Tangan Pemilik
                <div class="signature-image">@if ($f['ownerSignature'])<img src="{{ $f['ownerSignature'] }}" alt="Tanda tangan pemilik">@endif</div>
                ({{ $f['ownerName'] }})
            </td>
        </tr></table>
    </section>
    @if ($f['consent'])<footer>Formulir ini disetujui dan ditandatangani secara digital oleh penghuni pada {{ $f['consent'] }}. Kode pengajuan {{ $f['code'] }}.</footer>@endif
</article>
@if (!empty($f['handover']))
    <article class="sheet">
        <header>@if ($pdfLogo)<img src="{{ $pdfLogo }}" alt="{{ $f['property'] }}" style="max-height:36px;max-width:190px;margin-bottom:5px;">@endif<h1>PERNYATAAN PENGALIHAN SEWA</h1><p>{{ $f['property'] }} · {{ $f['address'] }}</p></header>
        @include('owner._handover-statement')
    </article>
@endif
</body></html>
