@php
    use App\Support\Owner\Fmt;
    use Carbon\Carbon;

    $t = $st['totals'];

    // Olah rekap mingguan & titik grafik naik-turun dari seluruh transaksi valid bulan terpilih ($monthEntries)
    $weeks = collect([1, 2, 3, 4, 5])->mapWithKeys(fn ($w) => [
        $w => ['label' => 'Minggu ' . $w, 'in' => 0, 'out' => 0, 'net' => 0, 'count' => 0],
    ])->all();

    foreach ($monthEntries as $e) {
        $day = Carbon::parse($e['date'])->day;
        $w = min(5, (int) ceil($day / 7));
        $inVal = (int) ($e['in'] ?? 0);
        $outVal = (int) ($e['out'] ?? 0);
        $weeks[$w]['in'] += $inVal;
        $weeks[$w]['out'] += $outVal;
        $weeks[$w]['net'] += ($inVal - $outVal);
        $weeks[$w]['count']++;
    }

    // Siapkan koordinat SVG grafik tren mingguan (Kas Masuk vs Kas Keluar)
    $maxVal = max(1, collect($weeks)->max(fn ($w) => max($w['in'], $w['out'])));
    $chartW = 480;
    $chartH = 150;
    $padX = 28;
    $padY = 18;
    $usableW = $chartW - ($padX * 2);
    $usableH = $chartH - ($padY * 2);

    $inCoords = [];
    $outCoords = [];
    foreach (array_values($weeks) as $idx => $w) {
        $x = $padX + ($idx * ($usableW / 4));
        $yIn = $padY + $usableH - (($w['in'] / $maxVal) * $usableH);
        $yOut = $padY + $usableH - (($w['out'] / $maxVal) * $usableH);
        $inCoords[] = ['x' => round($x, 1), 'y' => round($yIn, 1), 'val' => $w['in'], 'label' => $w['label']];
        $outCoords[] = ['x' => round($x, 1), 'y' => round($yOut, 1), 'val' => $w['out'], 'label' => $w['label']];
    }

    $inLine = collect($inCoords)->map(fn ($p) => "{$p['x']},{$p['y']}")->implode(' ');
    $outLine = collect($outCoords)->map(fn ($p) => "{$p['x']},{$p['y']}")->implode(' ');
    $inArea = "{$padX}," . ($padY + $usableH) . " {$inLine} " . ($padX + $usableW) . "," . ($padY + $usableH);

    $daysInMonth = Carbon::create($selectedYear, $selectedMonth, 1)->daysInMonth;
    $totalRooms = max($rooms->sum(), 1);
    $occPct = round((($rooms['occupied'] ?? 0) / $totalRooms) * 100);
    $netMonth = (int) $t['in'] - (int) $t['out'];
@endphp

<x-owner.layout title="Beranda" active="dashboard">
    <div class="space-y-6">
        <section aria-label="Kegiatan harian" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-semibold tracking-tight text-navy">Beranda</h1>
                <a href="{{ route('owner.rooms') }}" class="flex min-h-11 items-center gap-2 text-sm font-semibold text-brand-700 hover:underline">
                    {{ $rooms['occupied'] ?? 0 }} kamar terisi · {{ $rooms['available'] ?? 0 }} tersedia →
                </a>
            </div>
            <div class="grid grid-cols-2 gap-2 sm:gap-3 xl:grid-cols-4">
                @foreach ([
                    ['Catat Pembayaran', route('owner.billing', ['tab' => 'semua']).'#cari-tagihan', 'M5 4h14v17l-3-2-4 2-4-2-3 2V4Zm4 5h6m-6 5h4'],
                    ['Catat Pengeluaran', route('owner.finance', ['catat' => 'biaya']).'#pengeluaran', 'M4 12h16M12 4v16'],
                    ['Tambah Penghuni', route('owner.tenants.create'), 'M14 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM3 21v-1a7 6 0 0 1 14 0v1m2-13v6m-3-3h6'],
                    ['Penghuni Keluar', route('owner.rooms', ['tugas' => 'keluar']).'#daftar-kamar', 'M10 3H4v18h6m-1-9h12m-5-5 5 5-5 5'],
                ] as [$label, $url, $icon])
                    <a href="{{ $url }}" class="flex min-h-12 items-center gap-2 rounded-xl border px-2 py-2 sm:min-h-16 sm:gap-3 sm:py-3 text-sm font-semibold shadow-sm transition sm:px-4 {{ $loop->first ? 'border-brand-700 bg-brand-700 text-white hover:bg-navy' : 'border-slate-200 bg-white text-navy hover:border-brand hover:bg-brand-50' }}">
                        <svg class="h-4 w-4 shrink-0 sm:h-5 sm:w-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </section>

        @if ($reviewCount)
            <a class="flex items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-950" href="{{ route('owner.billing', ['tab' => 'verifikasi']) }}">
                <span>{{ $reviewCount }} bukti transfer menunggu pemeriksaan</span><span>Periksa →</span>
            </a>
        @endif
        <section class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold text-navy">Tagihan yang perlu perhatian</h2>
                <a class="py-2 text-sm font-semibold text-brand-700 hover:underline" href="{{ route('owner.billing') }}">Lihat semua →</a>
            </div>
            <div class="grid grid-cols-3 gap-2">
                @foreach (array_reverse(array_slice($queue, 0, 3)) as [$label, $n, $tone, $url])
                    <a href="{{ $url }}" class="flex flex-col items-center justify-between gap-1 rounded-xl border border-slate-200 bg-white px-1 py-2 text-center text-sm font-medium hover:border-brand sm:flex-row sm:gap-2 sm:px-4 sm:py-3">
                        <span class="sm:hidden">{{ ['Terlambat', 'Hari ini', '1–3 hari lagi'][$loop->index] }}</span>
                        <span class="hidden sm:inline">{{ $label }}</span>
                        <strong class="text-xl tabular-nums {{ !$n ? 'text-slate-500' : ($tone === 'red' ? 'text-red-700' : 'text-amber-700') }}">{{ $n }}</strong>
                    </a>
                @endforeach
            </div>
            <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
                @forelse ($attention as $x)
                    @php $bill = $x['i']; @endphp
                    <div class="grid grid-cols-2 items-center gap-x-2 gap-y-1 p-4 text-sm sm:gap-3 md:grid-cols-[minmax(0,1fr)_auto_auto_auto] md:gap-6">
                        <div class="break-words font-semibold text-navy">
                            {{ $bill->rental->tenant->name }}
                            <div class="mt-1 font-normal text-slate-600">Kamar {{ $bill->rental->room->code }} · {{ $bill->periodLabel() }}</div>
                        </div>
                        <div class="text-right">
                            <x-owner.badge :label="$x['s']['label']" />
                            <div class="mt-1 text-slate-600">{{ Fmt::date($bill->effectiveDue()) }}</div>
                        </div>
                        <strong class="text-navy tabular-nums md:text-right">{{ Fmt::rp($bill->remaining()) }}</strong>
                        <a href="{{ route('owner.billing', ['tab' => 'semua', 'q' => $bill->number, 'pilih' => $bill->id]) }}#tagihan-{{ $bill->id }}" class="inline-flex items-center justify-center rounded-lg bg-brand-50 px-3 py-2 font-semibold text-brand-700 hover:underline">Buka tagihan →</a>
                    </div>
                @empty
                    <p class="p-4 text-sm text-emerald-800">Tidak ada tunggakan atau tagihan jatuh tempo dalam 3 hari ke depan.</p>
                @endforelse
            </div>
            <div class="flex flex-wrap gap-x-5 gap-y-1">
                @foreach (array_slice($queue, 3) as [$label, $n, $tone, $url])
                    <a href="{{ $url }}" class="flex min-h-11 items-center gap-2 text-sm font-medium text-slate-700 hover:underline">
                        {{ $label }} <span class="rounded-md px-2 py-0.5 font-semibold {{ $n ? 'bg-amber-100 text-amber-900' : 'bg-slate-200' }}">{{ $n }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Header & Filter Periode Bulan --}}
        <div class="flex flex-col justify-between gap-4 xl:flex-row xl:items-end">
            <x-owner.header title="Keuangan bulanan" />

            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('owner.dashboard') }}" class="flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white p-1.5 shadow-2xs">
                    <select name="month" onchange="this.form.submit()" aria-label="Pilih bulan" class="rounded-lg border-0 bg-transparent py-1.5 pl-2.5 pr-7 text-xs font-semibold text-navy focus:ring-2 focus:ring-brand/20">
                        @foreach ($months as $mNum => $mName)
                            <option value="{{ $mNum }}" @selected($selectedMonth === $mNum)>{{ $mName }}</option>
                        @endforeach
                    </select>
                    <select name="year" onchange="this.form.submit()" aria-label="Pilih tahun" class="rounded-lg border-0 bg-transparent py-1.5 pl-2 pr-7 text-xs font-semibold text-navy focus:ring-2 focus:ring-brand/20">
                        @foreach ($years as $yNum)
                            <option value="{{ $yNum }}" @selected($selectedYear === $yNum)>{{ $yNum }}</option>
                        @endforeach
                    </select>
                    @unless ($isCurrentMonth)
                        <a href="{{ route('owner.dashboard') }}" class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-200 hover:text-navy">
                            Bulan Ini
                        </a>
                    @endunless
                </form>

                <a href="{{ route('owner.finance', ['bulan' => sprintf('%04d-%02d', $selectedYear, $selectedMonth)]) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-navy transition hover:bg-slate-50">
                    <span>Cashflow</span>
                </a>
                <a href="{{ route('owner.reports', ['bulan' => sprintf('%04d-%02d', $selectedYear, $selectedMonth)]) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-navy px-3.5 py-2.5 text-xs font-semibold text-white transition hover:bg-navy-800">
                    <span>Laporan &amp; Excel</span>
                </a>
            </div>
        </div>

        {{-- 2. POSISI KEUANGAN BULANAN (EXECUTIVE FINANCIAL SUMMARY) --}}
        <section class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xs font-semibold tracking-wider text-slate-600 uppercase">Posisi Keuangan · {{ $monthLabel }}</h2>
                <span class="text-xs font-medium {{ $netMonth >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                    Arus bersih periode ini: <strong class="tabular-nums">{{ $netMonth >= 0 ? '+' : '-' }}{{ Fmt::rp(abs($netMonth)) }}</strong>
                </span>
            </div>

            <div class="grid grid-cols-1 gap-3.5 lg:grid-cols-12">
                {{-- Kartu Utama: Saldo Kas Akhir Periode --}}
                <div class="flex flex-col justify-between rounded-2xl bg-gradient-to-br from-navy via-[#173661] to-[#0d6e68] p-5 text-white shadow-xs lg:col-span-4">
                    <div>
                        <span class="text-xs font-medium text-white/75">Saldo Kas Akhir · {{ $monthLabel }}</span>
                        <div class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums sm:text-3xl">{{ Fmt::rp($st['closing']) }}</div>
                        <div class="mt-1 text-[11px] text-white/70">Saldo awal periode: {{ Fmt::rp($st['opening']) }}</div>
                    </div>
                    <div class="mt-4 flex items-center justify-between border-t border-white/15 pt-3 text-xs text-white/80">
                        <span>Dana Titipan Deposit</span>
                        <span class="font-semibold text-white tabular-nums">{{ Fmt::rp($depositHeld) }}</span>
                    </div>
                </div>

                {{-- 4 Kartu Metrik Akuntansi --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 lg:col-span-8">
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">Uang Masuk</span>
                        </div>
                        <div class="mt-2 text-lg font-bold text-navy tabular-nums sm:text-xl">{{ Fmt::rp($t['in']) }}</div>
                        <p class="mt-1 text-[11px] text-slate-600">Total uang diterima pada {{ $monthLabel }}</p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">Uang Keluar</span>
                        </div>
                        <div class="mt-2 text-lg font-bold text-navy tabular-nums sm:text-xl">{{ Fmt::rp($t['out']) }}</div>
                        <p class="mt-1 text-[11px] text-slate-600">Biaya operasional &amp; pengembalian</p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">Pendapatan Sewa</span>
                        </div>
                        <div class="mt-2 text-lg font-bold text-brand-700 tabular-nums sm:text-xl">{{ Fmt::rp($t['rent']) }}</div>
                        <p class="mt-1 text-[11px] text-slate-600">Pendapatan bersih di luar deposit</p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-slate-500">Titipan Deposit</span>
                        </div>
                        <div class="mt-2 text-lg font-bold text-navy tabular-nums sm:text-xl">{{ Fmt::rp($depositHeld) }}</div>
                        <p class="mt-1 text-[11px] text-slate-600">Bukan pendapatan (hak penghuni)</p>
                    </div>
                </div>
            </div>
        </section>

        <details class="rounded-xl border border-slate-200 bg-white p-4">
            <summary class="cursor-pointer py-2 font-semibold text-navy">Grafik dan rekap mingguan · {{ $monthLabel }}</summary>
        {{-- 3. GRAFIK NAIK-TURUN & REKAP PER MINGGU --}}
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Grafik Tren Arus Kas Mingguan --}}
            <x-owner.card :title="'Grafik Cashflow · ' . $monthLabel" note="Perbandingan tren kas masuk dan kas keluar per pekan." class="lg:col-span-6">
                <div class="space-y-4 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-4">
                            <span class="inline-flex items-center gap-1.5 font-medium text-slate-700">
                                <span class="h-2.5 w-2.5 rounded-full bg-brand"></span>Kas Masuk
                            </span>
                            <span class="inline-flex items-center gap-1.5 font-medium text-slate-700">
                                <span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span>Kas Keluar
                            </span>
                        </div>
                        <span class="text-[11px] text-slate-400">Skala puncak: {{ Fmt::rp($maxVal) }}</span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-100 bg-slate-50/50 pt-3 pb-1">
                        <svg viewBox="0 0 {{ $chartW }} {{ $chartH + 22 }}" class="h-44 w-full overflow-visible">
                            <defs>
                                <linearGradient id="cashInFill" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#0f9d94" stop-opacity="0.22" />
                                    <stop offset="100%" stop-color="#0f9d94" stop-opacity="0.0" />
                                </linearGradient>
                            </defs>

                            @foreach ([0, 0.5, 1] as $step)
                                @php $gy = $padY + ($usableH * $step); @endphp
                                <line x1="{{ $padX }}" y1="{{ $gy }}" x2="{{ $chartW - $padX }}" y2="{{ $gy }}" stroke="#e2e8f0" stroke-dasharray="3 3" stroke-width="1" />
                            @endforeach

                            <polygon points="{{ $inArea }}" fill="url(#cashInFill)" />
                            <polyline fill="none" stroke="#0f9d94" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $inLine }}" />
                            <polyline fill="none" stroke="#f43f5e" stroke-width="2" stroke-dasharray="4 3" stroke-linecap="round" stroke-linejoin="round" points="{{ $outLine }}" />

                            @foreach ($inCoords as $idx => $pt)
                                @php $outPt = $outCoords[$idx]; @endphp
                                <circle cx="{{ $outPt['x'] }}" cy="{{ $outPt['y'] }}" r="3" fill="#fff" stroke="#f43f5e" stroke-width="2" />
                                <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="4" fill="#fff" stroke="#0f9d94" stroke-width="2.5" />
                                <text x="{{ $pt['x'] }}" y="{{ $chartH + 14 }}" text-anchor="middle" class="fill-slate-500 text-[10px] font-medium">
                                    Mgg {{ $idx + 1 }}
                                </text>
                            @endforeach
                        </svg>
                    </div>
                </div>
            </x-owner.card>

            {{-- Tabel Rekap Per Minggu --}}
            <x-owner.card :title="'Rekap Per Minggu · ' . $monthLabel" note="Ringkasan kas masuk, keluar, dan selisih bersih tiap pekan." class="lg:col-span-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Periode</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Kas Masuk</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Kas Keluar</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Selisih Bersih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 tabular-nums">
                            @foreach ($weeks as $wNum => $w)
                                <tr class="transition hover:bg-slate-50/60">
                                    <td class="px-4 py-2.5">
                                        <div class="font-semibold text-navy">{{ $w['label'] }}</div>
                                        <div class="text-[11px] text-slate-400">{{ ($wNum - 1) * 7 >= $daysInMonth ? '—' : ((($wNum - 1) * 7) + 1) . '–' . min($wNum * 7, $daysInMonth) }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-medium text-emerald-700">{{ Fmt::rp($w['in']) }}</td>
                                    <td class="px-4 py-2.5 text-right font-medium text-red-600">{{ Fmt::rp($w['out']) }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold {{ $w['net'] >= 0 ? 'text-navy' : 'text-red-600' }}">
                                        {{ $w['net'] >= 0 ? '+' : '-' }}{{ Fmt::rp(abs($w['net'])) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-owner.card>
        </section>

        </details>
        @include('owner._monitoring')
        {{-- 5. OKUPANSI KAMAR & MUTASI TRANSAKSI TERBARU --}}
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <x-owner.card title="Status kamar" class="lg:col-span-4">
                <div class="space-y-4 p-5 text-sm">
                    <div class="flex items-baseline justify-between">
                        <div>
                            <span class="text-3xl font-bold text-navy tabular-nums">{{ $occPct }}%</span>
                            <span class="ml-1 text-xs text-slate-500">terisi</span>
                        </div>
                        <span class="text-xs font-medium text-slate-500">{{ $rooms['occupied'] ?? 0 }} dari {{ $rooms->sum() }} kamar</span>
                    </div>

                    <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-brand transition-all" style="width: {{ $occPct }}%"></div>
                    </div>

                    <div class="space-y-2.5 border-t border-slate-100 pt-3">
                        @foreach (['available' => 'Tersedia', 'reserved' => 'Dipesan', 'occupied' => 'Terisi', 'maintenance' => 'Dalam Perbaikan'] as $k => $label)
                            <div class="flex items-center justify-between">
                                <x-owner.badge :label="$label" />
                                <span class="font-semibold text-navy tabular-nums">{{ $rooms[$k] ?? 0 }} kamar</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-1">
                        <a href="{{ route('owner.rooms') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 hover:text-brand hover:underline">
                            <span>Lihat denah kamar →</span>
                        </a>
                    </div>
                </div>
            </x-owner.card>

            <x-owner.card :title="'Riwayat transaksi · ' . $monthLabel" note="Catatan cashflow terkini pada periode terpilih." class="lg:col-span-8">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($recent as $e)
                                <tr class="transition hover:bg-slate-50/60">
                                    <td class="whitespace-nowrap px-4 py-3 text-xs font-medium text-slate-500">{{ Fmt::date($e['date'], 'j M') }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-800">{{ $e['desc'] }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums {{ $e['out'] ? 'text-red-600' : 'text-emerald-600' }}">
                                        {{ $e['out'] ? '-' . Fmt::rp($e['out']) : '+' . Fmt::rp($e['in']) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="px-4 py-8 text-center text-sm text-slate-500">Belum ada transaksi tercatat pada {{ $monthLabel }}.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-owner.card>
        </section>
    </div>
</x-owner.layout>