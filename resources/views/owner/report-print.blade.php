@php use App\Support\Owner\Fmt; $t = $st['totals']; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Laporan Cashflow {{ $p['label'] }}</title>
    @if (!empty($pdf))
        <style>
            @page { margin: 14mm; }
            body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #12294a; }
            header { border-bottom:1px solid #94a3b8;padding-bottom:8px;font-size:13pt; }
            h2 { margin:12px 0 4px;font-size:11pt; }
            table { border-collapse:collapse;width:100%;table-layout:fixed; }
            td,th { padding:4px;border-bottom:1px solid #e2e8f0; vertical-align:top; overflow-wrap:break-word; }
            .text-right { text-align:right; } .font-semibold { font-weight:bold; }
            thead { display:table-header-group; } tr { page-break-inside:avoid; }
            section.transactions table th:first-child { width:16%; } section.transactions table th:nth-child(2) { width:36%; }
        </style>
    @else
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{navy:{DEFAULT:'#12294a'},brand:{DEFAULT:'#0f9d94',700:'#0b7a73'}},fontFamily:{sans:['Inter','ui-sans-serif','system-ui','sans-serif']}}}}</script>
    @endif
</head>
<body class="bg-white p-6 font-sans text-sm text-slate-800 antialiased">
    <div class="mx-auto max-w-3xl space-y-5">
        <header class="border-b border-slate-300 pb-3"><div class="text-lg font-semibold text-navy">Laporan Cashflow</div><div class="text-slate-500">{{ $property->name }} · {{ $p['label'] }}</div></header>
        @if ($coverageNote)<p>{{ $coverageNote }}</p>@endif
        <section><h2 class="mb-1 font-semibold">Hasil operasional</h2>
            <table class="w-full"><tbody class="divide-y divide-slate-200">
                <tr><td class="py-1">Pendapatan sewa</td><td class="py-1 text-right">{{ Fmt::rp($t['rent']) }}</td></tr>
                @if ($t['other'] > 0)<tr><td class="py-1">Potongan deposit (kerusakan)</td><td class="py-1 text-right">{{ Fmt::rp($t['other']) }}</td></tr>@endif
                @foreach ($byCategory as $cat => $amt)<tr><td class="py-1 pl-4 text-slate-600">{{ $cat }}</td><td class="py-1 text-right">-{{ Fmt::rp($amt) }}</td></tr>@endforeach
                <tr class="font-semibold"><td class="py-1">Hasil operasional</td><td class="py-1 text-right">{{ Fmt::rp($t['operating']) }}</td></tr>
            </tbody></table></section>
        <section><h2 class="mb-1 font-semibold">Ringkasan Cashflow</h2>
            <table class="w-full"><tbody class="divide-y divide-slate-200">
                <tr><td class="py-1">Saldo awal</td><td class="py-1 text-right">{{ $balanceAvailable ? Fmt::rp($st['opening']) : 'Belum tersedia' }}</td></tr>
                <tr><td class="py-1">Uang masuk — sewa</td><td class="py-1 text-right">{{ Fmt::rp($t['rent']) }}</td></tr>
                <tr><td class="py-1">Uang masuk — titipan deposit</td><td class="py-1 text-right">{{ Fmt::rp($t['deposit']) }}</td></tr>
                <tr><td class="py-1">Uang keluar — pengeluaran</td><td class="py-1 text-right">-{{ Fmt::rp($t['expense']) }}</td></tr>
                <tr><td class="py-1">Uang keluar — pengembalian deposit</td><td class="py-1 text-right">-{{ Fmt::rp($t['refund']) }}</td></tr>
                <tr class="font-semibold"><td class="py-1">Saldo akhir</td><td class="py-1 text-right">{{ $balanceAvailable ? Fmt::rp($st['closing']) : 'Belum tersedia' }}</td></tr>
            </tbody></table></section>
        <section class="transactions"><h2 class="mb-1 font-semibold">Rincian transaksi</h2>
            <table class="w-full text-xs"><thead><tr class="border-b border-slate-300 text-left">@foreach (['Tanggal', 'Keterangan', 'Masuk', 'Keluar', 'Saldo'] as $h)<th class="py-1">{{ $h }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-slate-100">@foreach ($live as $e)<tr><td class="py-1">{{ Fmt::date($e['date']) }}</td><td class="py-1">{{ $e['desc'] }}</td><td class="py-1">{{ $e['in'] ? Fmt::rp($e['in']) : '' }}</td><td class="py-1">{{ $e['out'] ? Fmt::rp($e['out']) : '' }}</td><td class="py-1">{{ Fmt::rp($e['balance']) }}</td></tr>@endforeach</tbody></table></section>
        <section><h2>Keluar-masuk barang</h2>@include('owner._stock-report')</section>
        @empty($pdf)
            <a href="{{ route('owner.reports.print', $p['query'] + ['unduh' => 1]) }}" class="block rounded-md bg-brand px-4 py-2.5 text-center font-medium text-white print:hidden">Unduh PDF</a>
            <button onclick="window.print()" class="w-full rounded-md border px-4 py-2.5 font-medium print:hidden">Cetak</button>
        @endempty
    </div>
</body>
</html>
