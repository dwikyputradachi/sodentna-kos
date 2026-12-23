@php use App\Support\Owner\Fmt; @endphp
<div class="overflow-x-auto">
    <table class="w-full min-w-[580px] text-sm">
        <thead class="bg-slate-100 text-left text-xs text-slate-600"><tr>
            @foreach (['Tanggal', 'Masuk', 'Keluar', 'Sisa saat dicatat', 'Harga satuan', 'Keterangan', 'Dicatat oleh'] as $h)
                <th class="px-3 py-2 font-semibold">{{ $h }}</th>
            @endforeach
        </tr></thead>
        <tbody class="divide-y divide-slate-200 bg-white">
            @forelse ($moves as $m)
                <tr>
                    <td class="whitespace-nowrap px-3 py-2">{{ Fmt::date($m->moved_on) }}</td>
                    <td class="px-3 py-2 font-semibold text-emerald-700">{{ $m->delta > 0 ? '+'.$m->delta : '—' }}</td>
                    <td class="px-3 py-2 font-semibold text-red-700">{{ $m->delta < 0 ? abs($m->delta) : '—' }}</td>
                    <td class="px-3 py-2">{{ $m->stock_after }} {{ $item->unit }}</td>
                    <td class="whitespace-nowrap px-3 py-2">{{ $m->unit_cost !== null ? Fmt::rp($m->unit_cost) : '—' }}</td>
                    <td class="px-3 py-2">{{ $m->reason }}{{ $m->room ? ' · Kamar '.$m->room->code : '' }}
                        @if ($m->record)<a href="{{ route('owner.maintenance.show', $m->record) }}" class="font-medium text-brand-700">{{ $m->record->code() }}</a>@endif
                    </td>
                    <td class="px-3 py-2">{{ $m->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-4 text-center text-slate-500">Belum ada riwayat barang ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
