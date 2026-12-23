<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead><tr class="border-b border-slate-200 bg-slate-50 text-left">@foreach (['Barang', 'Masuk', 'Keluar', 'Dipakai'] as $h)<th class="p-2">{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($stockSummary as $row)
                <tr class="border-b border-slate-100"><td class="p-2">{{ $row['name'] }} ({{ $row['unit'] }})</td><td class="p-2">{{ $row['in'] }}</td><td class="p-2">{{ $row['out'] }}</td><td class="p-2">{{ $row['used'] }}</td></tr>
            @empty
                <tr><td colspan="4" class="p-3 text-slate-500">Belum ada mutasi barang pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="p-2 text-xs text-slate-600">Keluar termasuk koreksi stok. Dipakai hanya catatan pemakaian fisik, bukan pengeluaran kas baru.</p>
</div>
@if ($stockMoves->isNotEmpty())
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-slate-200 text-left">@foreach (['Tanggal', 'Barang', 'Masuk', 'Keluar', 'Keterangan'] as $h)<th class="p-2">{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($stockMoves as $m)
                    <tr class="border-b border-slate-100"><td class="p-2">{{ \App\Support\Owner\Fmt::date($m->moved_on) }}</td><td class="p-2">{{ $m->displayName() }}</td><td class="p-2">{{ max(0, $m->delta) }}</td><td class="p-2">{{ max(0, -$m->delta) }}</td><td class="p-2">{{ $m->reason }}{{ $m->room ? ' · Kamar '.$m->room->code : '' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
