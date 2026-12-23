<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Kuitansi {{ $r->number }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    @include('site._payment-receipt-style')
    <style>
        body { background:#f1f5f9; padding:20px 12px; }
        .receipt-page { max-width:1000px; margin:0 auto; }
        .receipt-actions { display:flex; gap:10px; margin-top:16px; }
        .receipt-actions a, .receipt-actions button {
            display:block; flex:1; padding:12px; text-align:center;
            border:1px solid #0b7a73; border-radius:7px; font:600 14px Arial,sans-serif;
            cursor:pointer; text-decoration:none; color:white; background:#0b7a73;
        }
        .receipt-actions button { color:#0b7a73; background:white; }
        @media screen and (max-width:600px) {
            body { padding:10px 6px; }
            .receipt-main { padding:10px 8px 12px 10px; }
            .receipt-sheet { font-size:9.5pt; }
            .receipt-band-wide { width:8px; }
            .receipt-band-gap { width:3px; }
            .receipt-band-thin { width:3px; }
            .receipt-title { font-size:12pt; padding:5px 0; }
            .receipt-identity .room-label { width:21%; padding-left:2mm; }
            .receipt-identity .number-label { width:23%; }
            .receipt-identity .number-value { width:39%; }
            .receipt-identity .room-value { width:17%; }
            .receipt-section-heading { font-size:11pt; }
            .receipt-amounts .total-row td { font-size:11pt; }
            .receipt-meta { width:100%; }
            .receipt-footer, .receipt-footer > tbody, .receipt-footer > tbody > tr,
            .receipt-footer > tbody > tr > td { display:block; width:100%; }
            .receipt-signature { margin:10px 0 0 auto; width:60%; padding-left:0; }
            .receipt-logo { max-width:170px; max-height:38px; }
            .receipt-actions { flex-direction:column; }
        }
        @media print {
            body { padding:0; background:white; }
            .receipt-page { max-width:none; }
            .receipt-actions { display:none !important; }
        }
    </style>
</head>
<body>
    <main class="receipt-page">
        @include('site._payment-receipt', ['receiptLogo' => asset('images/logo-mono-black.png')])
        <div class="receipt-actions">
            <a href="{{ route('receipt.pdf', $r->token) }}">Unduh PDF</a>
            <button type="button" onclick="window.print()">Cetak</button>
        </div>
    </main>
</body>
</html>
