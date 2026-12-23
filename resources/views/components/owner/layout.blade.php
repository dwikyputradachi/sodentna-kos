@props(['title' => 'Dashboard', 'active' => 'dashboard'])
@php
$groups = [
    'Kamar & Penghuni' => ['rooms' => 'Kamar & Lantai', 'tenants' => 'Penghuni', 'deposits' => 'Deposit & Keluar'],
    'Pendaftaran' => ['applications' => 'Pengajuan Sewa', 'waitlist' => 'Daftar Tunggu'],
    'Keuangan' => ['billing' => 'Tagihan & Pembayaran', 'finance' => 'Buku Kas', 'reports' => 'Laporan & Excel'],
    'Operasional' => ['maintenance' => 'Pemeliharaan', 'inventory' => 'Persediaan Barang'],
    'Lainnya' => ['documents' => 'Dokumen & Kuitansi', 'whatsapp' => 'Pengiriman WhatsApp', 'settings' => 'Pengaturan'],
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

    // 2. Tagihan belum lunas yang memasuki dekat tenggat (H-3) atau jatuh tempo
    $urgentInvoices = \App\Models\Invoice::where('status', 'unpaid')->whereDoesntHave('pendingProof')
        ->whereDate('due_date', '<=', $today->copy()->addDays(3)->toDateString())
        ->get(['id', 'due_date'])
        ->map(function ($inv) use ($today) {
            $state = $inv->due_date->lt($today)
                ? 'overdue'
                : ($inv->due_date->isSameDay($today) ? 'due' : 'near');
            return "{$inv->id}:{$state}";
        })
        ->all();

    // 3. Laporan pemeliharaan / kerusakan baru yang masih aktif
    $currentMaint = \App\Models\MaintenanceRecord::whereIn('status', ['reported', 'in_progress'])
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
    $badges['billing'] += \App\Models\TransferProof::where('status', 'pending')->count();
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
    <style>
        [x-cloak] {display:none!important}
        main .text-xs, main .text-\[11px\] {font-size:.875rem;line-height:1.35rem}
        main :is(button,summary,select,input:not([type=checkbox],[type=radio],[type=hidden],[type=file]),a.inline-flex.rounded-lg) {min-height:44px}
        main :is(button,summary,a):focus-visible, nav :focus-visible {outline:3px solid #13b4a9;outline-offset:2px}
        main [id] {scroll-margin-top:1rem}
        main .tabular-nums {overflow-wrap:anywhere}
        main table .tabular-nums {overflow-wrap:normal}
        .owner-group summary {list-style:none}
        .owner-group summary::-webkit-details-marker {display:none}
        .owner-group[open] .owner-chevron {transform:rotate(90deg)}
        .owner-group[open] .group-count {display:none}
        @media screen and (max-width:639px) {
            body main.mx-auto {padding:12px}
            body header.flex {padding:5px 12px}
            body header.flex > button {min-height:40px}
            main .text-xs, main .text-\[11px\] {font-size:12px;line-height:1.4}
            main .text-sm, body header .text-sm, body aside .text-sm {font-size:13px;line-height:1.45}
            main .text-2xl, main .text-xl {font-size:18px;line-height:1.3}
            main .text-lg {font-size:16px;line-height:1.35}
            main :is(button,summary,a.inline-flex.rounded-lg) {min-height:40px}
            main :is(input:not([type=checkbox],[type=radio],[type=hidden],[type=file]),select,textarea) {font-size:16px;min-height:40px}
            main :is(.p-4,.p-5,.p-6) {padding:12px}
            main :is(.px-5,.px-6) {padding-inline:12px}
            main :is(.gap-4,.gap-5,.gap-6) {gap:12px}
            main.space-y-6 > :not([hidden]) ~ :not([hidden]),
            main :is(.space-y-6,.space-y-5,.space-y-4) > :not([hidden]) ~ :not([hidden]) {margin-top:12px}
            main .room-tabs a {font-size:12px;line-height:1.25;min-height:40px}
        }
    </style>
</head>

<body class="bg-slate-50 font-sans text-slate-800 antialiased" x-data="{ open: false }" @keydown.escape.window="open = false">
    <div class="flex min-h-screen">
        <aside class="fixed inset-y-0 left-0 z-30 w-64 -translate-x-full bg-navy text-slate-300 transition-transform h-screen shrink-0 overflow-y-auto lg:sticky lg:top-0 lg:translate-x-0"
               :class="{ '!translate-x-0': open }">
            <div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
                <div>
                    <span hidden class="text-lg font-semibold text-white">Kos Sodentna</span>
                    <img onerror="this.hidden=true; this.previousElementSibling.hidden=false" src="{{ asset('images/logo-horizontal-white.png') }}" alt="Kos Sodentna" class="h-7 w-auto object-contain">
                    <div class="mt-1 text-xs text-slate-400">Kartini 6 · Batam</div>
                </div>
                <button @click="open=false" class="rounded-md p-1 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <nav aria-label="Menu pengelola" class="space-y-1 px-3 py-4 text-sm">
                <a href="{{ route('owner.dashboard') }}" @if ($active === 'dashboard') aria-current="page" @endif
                   class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-white {{ $active === 'dashboard' ? 'bg-brand-700' : 'hover:bg-white/10' }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11 12 3l9 8v10h-6v-7H9v7H3Z"/></svg>
                    Beranda
                </a>
                @foreach ($groups as $group => $links)
                    @php
                        $selectedGroup = isset($links[$active]);
                        $newCount = array_sum(array_intersect_key($badges, $links));
                    @endphp
                    <details class="owner-group" @if ($selectedGroup || in_array($group, ['Kamar & Penghuni', 'Keuangan'])) open @endif>
                        <summary class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg px-3 font-semibold text-white hover:bg-white/10">
                            <svg class="owner-chevron h-4 w-4 text-slate-300" aria-hidden="true" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 3 5 5-5 5"/></svg>
                            {{ $group }}
                            @if ($newCount)
                                <span class="group-count ml-auto rounded-full bg-amber-300 px-2 text-navy">{{ $newCount }}</span>
                            @endif
                        </summary>
                        @foreach ($links as $key => $label)
                            <a href="{{ route('owner.' . $key) }}" @if ($active === $key) aria-current="page" @endif
                               class="ml-3 flex min-h-11 items-center justify-between gap-1 rounded-r-lg border-l-2 pl-4 pr-2 {{ $active === $key ? 'border-teal-300 bg-white/10 font-semibold text-white' : 'border-white/10 text-slate-200 hover:bg-white/5' }}">
                                {{ $label }}
                                @if (!empty($badges[$key]))
                                    <span class="rounded-full bg-amber-300 px-2 font-bold text-navy">{{ $badges[$key] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </details>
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
                <div class="hidden text-sm text-slate-500 sm:block">{{ \App\Support\Owner\Fmt::date(\App\Support\Owner\DemoData::today(), 'l, j F Y') }}</div>
                <div class="flex items-center gap-3 text-sm">
                    <span class="font-medium text-navy">{{ auth()->user()->name ?? 'Pemilik' }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="min-h-11 text-slate-600 hover:text-red-600">Keluar akun</button></form>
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