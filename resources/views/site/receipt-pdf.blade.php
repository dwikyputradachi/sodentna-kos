<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $r->number }}</title>
    @include('site._payment-receipt-style')
</head>
<body>
    @include('site._payment-receipt', ['receiptLogo' => $pdfLogo])
</body>
</html>
