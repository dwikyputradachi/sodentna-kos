@php $h = $f['handover']; @endphp
<table style="width:100%;font-size:12px;line-height:1.6;margin:12px 0;border-collapse:collapse">
    @foreach ([
        'Status pengajuan' => $h['status'],
        'Kode pengajuan' => $f['code'],
        'Penghuni sebelumnya' => $h['predecessor'],
        'Penghuni pengganti' => implode(' & ', $f['names']),
        'Nomor kamar' => $f['room'],
        'Tanggal serah terima' => $h['date'],
        'Tagihan berikutnya (TMT)' => $h['next'],
        'Tarif sewa bulanan' => $h['rate'],
        'Deposit yang diteruskan' => $h['deposit'],
        'Pembayaran awal baru' => 'Rp0',
        'Tanggal persetujuan pengelola' => $h['approvedOn'] ?? 'Belum disetujui',
    ] as $label => $value)
        <tr><td style="width:46%;padding:4px;border-bottom:1px solid #ccc">{{ $label }}</td><td style="padding:4px;border-bottom:1px solid #ccc">{{ $value }}</td></tr>
    @endforeach
</table>
<p style="margin:16px 0;line-height:1.6">Penghuni pengganti menyetujui penerusan sewa dan deposit sesuai rincian di atas serta peraturan kos yang tercantum dalam formulir ini. Pengalihan dilaksanakan setelah pengelola memeriksa persetujuan kedua penghuni. Tanda tangan penghuni lama dilengkapi secara manual; tidak dihasilkan otomatis.</p>
<table style="width:100%;text-align:center;font-size:11px;margin-top:25px;table-layout:fixed">
    <tr>
        <td style="width:33%;vertical-align:top">Penghuni sebelumnya<div style="height:80px"></div>{{ $h['predecessor'] }}</td>
        <td style="width:34%;vertical-align:top">Penghuni pengganti<div style="height:80px">@if ($f['signature'])<img src="{{ $f['signature'] }}" alt="Tanda tangan penghuni" style="max-height:70px;max-width:120px">@endif</div>{{ $f['names'][0] ?? '' }}</td>
        <td style="width:33%;vertical-align:top">Pengelola<div style="height:80px">@if ($f['ownerSignature'])<img src="{{ $f['ownerSignature'] }}" alt="Tanda tangan pemilik" style="max-height:70px;max-width:120px">@endif</div>{{ $f['ownerName'] }}</td>
    </tr>
</table>
