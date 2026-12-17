@props(['title' => 'Dashboard', 'active' => 'dashboard'])
@php
$nav = [
    ['dashboard', 'Dashboard'],
    ['rooms', 'Kamar & Lantai'],
    ['tenants', 'Penghuni'],
    ['applications', 'Pengajuan Sewa'],
    ['billing', 'Tagihan & Pembayaran'],
    ['finance', 'Keuangan'],
    ['deposits', 'Deposit'],
    ['reports', 'Laporan'],
    ['maintenance', 'Pemeliharaan'],
    ['inventory', 'Persediaan Barang'],
    ['documents', 'Dokumen & Kuitansi'],
    ['whatsapp', 'Pengumuman WA'],
    ['settings', 'Pengaturan'],
];

$badges = [];
try {
    $uid = auth()->id() ?? 0;
    $today = \App\Support\Owner\DemoData::today();
    $seenKey = "owner_seen_alerts_{$uid}";
    $seen = cache()->get($seenKey, [
        'applications' => [],
        'billing' => [],
        'maintenance' => [],
    ]);

    // 1. Pengajuan sewa baru yang belum ditinjau
    $currentApps = \App\Models\RentalApplication::whereNotIn('status', ['approved', 'rejected', 'cancelled'])
        ->pluck('id')
        ->map(fn ($id) => (string) $id)
        ->all();

    // 2. Tagihan belum lunas yang memasuki dekat tenggat (H-2) atau jatuh tempo
    $urgentInvoices = \App\Models\Invoice::where('status', 'unpaid')
        ->whereDate('due_date', '<=', $today->copy()->addDays(2)->toDateString())
        ->get(['id', 'due_date'])
        ->map(function ($inv) use ($today) {
            $state = $inv->due_date->lt($today)
                ? 'overdue'
                : ($inv->due_date->isSameDay($today) ? 'due' : 'near');
            return "{$inv->id}:{$state}";
        })
        ->all();

    // 3. Laporan pemeliharaan / kerusakan baru yang masih aktif
    $currentMaint = \App\Models\MaintenanceRecord::whereNotIn('status', ['completed', 'cancelled'])
        ->pluck('id')
        ->map(fn ($id) => (string) $id)
        ->all();

    $activeMap = [
        'applications' => $currentApps,
        'billing' => $urgentInvoices,
        'maintenance' => $currentMaint,
    ];

    // Jika Bu Hesty sedang membuka salah satu halaman di atas, tandai item saat ini sebagai "sudah dibaca"
    if (isset($activeMap[$active])) {
        $seen[$active] = $activeMap[$active];
        cache()->forever($seenKey, $seen);
    }

    // Hitung hanya item yang belum pernah dilihat
    foreach ($activeMap as $k => $items) {
        $unread = array_diff($items, $seen[$k] ?? []);
        $badges[$k] = count($unread);
    }
} catch (\Throwable) {
    // Aman jika ada tabel yang belum dimigrasi
}

$totalAlerts = array_sum($badges);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $totalAlerts > 0 ? "($totalAlerts) " : '' }}{{ $title }} · Sodentna</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{navy:{DEFAULT:'#12294a',700:'#1b3a63'},brand:{DEFAULT:'#0f9d94',50:'#e6f6f5',700:'#0b7a73'}},fontFamily:{sans:['Inter','ui-sans-serif','system-ui','sans-serif']}}}}</script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}</style>
</head>

<body class="bg-slate-50 font-sans text-slate-800 antialiased" x-data="{ open: false }">
    <div class="flex min-h-screen">
        <aside class="fixed inset-y-0 left-0 z-30 w-64 -translate-x-full bg-navy text-slate-300 transition-transform lg:static lg:translate-x-0"
               :class="{ '!translate-x-0': open }">
            <div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
                <div>
                    <img src="{{ asset('images/logo-horizontal-white.png') }}" alt="Kos Sodentna" class="h-7 w-auto object-contain">
                    <div class="mt-1 text-xs text-slate-400">Kartini 6 · Batam</div>
                </div>
                <button @click="open=false" class="rounded-md p-1 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <nav class="space-y-0.5 p-3 text-sm">
                @foreach ($nav as [$key, $label])
                    @php $badgeCount = $badges[$key] ?? 0; @endphp
                    <a href="{{ route('owner.' . $key) }}"
                       class="flex items-center justify-between gap-2 rounded-md border-l-2 px-3 py-2 transition {{ $active === $key ? 'border-brand bg-white/10 font-medium text-white' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                        <span>{{ $label }}</span>
                        @if ($badgeCount > 0)
                            <span class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-amber-400 px-1.5 text-[11px] font-bold text-navy tabular-nums">
                                {{ $badgeCount }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </aside>
        <div x-show="open" x-cloak @click="open=false" class="fixed inset-0 z-20 bg-black/40 lg:hidden"></div>

        <div class="min-w-0 flex-1">
            <header class="flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3 lg:px-8">
                <button @click="open=true" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-2.5 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 lg:hidden" aria-label="Buka menu">
                    <span>Menu</span>
                    @if ($totalAlerts > 0)
                        <span class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-amber-400 px-1.5 text-[11px] font-bold text-navy tabular-nums">
                            {{ $totalAlerts }}
                        </span>
                    @endif
                </button>
                <div class="text-sm text-slate-500">{{ \App\Support\Owner\Fmt::date(\App\Support\Owner\DemoData::today(), 'l, j F Y') }}</div>
                <div class="flex items-center gap-3 text-sm">
                    <span class="font-medium text-navy">{{ auth()->user()->name ?? 'Pemilik' }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-slate-500 hover:text-red-600">Keluar</button></form>
                </div>
            </header>
            <main class="mx-auto max-w-7xl space-y-6 p-4 lg:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>
    <x-center-popup />
</body>
</html>