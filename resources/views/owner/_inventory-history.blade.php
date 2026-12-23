@php use App\Support\Owner\Fmt; @endphp
<div class="overflow-hidden">
    <div class="hidden grid-cols-[minmax(0,1fr)_minmax(0,2fr)_minmax(0,0.9fr)_minmax(0,0.8fr)_minmax(0,1fr)] gap-2 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-600 md:grid">
        <span>Tanggal</span><span>{{ $item ? 'Keterangan' : 'Barang / keterangan' }}</span><span>Masuk / keluar</span><span>Sisa</span><span class="text-right">Kas keluar</span>
    </div>
    <div class="divide-y divide-slate-100 bg-white">
        @forelse ($moves as $m)
            <div class="grid grid-cols-2 gap-x-2 gap-y-1 px-3 py-2.5 text-sm md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_minmax(0,0.9fr)_minmax(0,0.8fr)_minmax(0,1fr)] md:items-center">
                <span class="text-xs text-slate-500 md:text-sm">{{ $m->moved_on ? Fmt::date($m->moved_on) : '—' }}</span>
                <div class="order-first col-span-2 min-w-0 md:order-none md:col-span-1">
                    @unless ($item)<div class="break-words font-semibold text-navy">{{ $m->displayName() }} @if (!$m->inventory_item_id)<span class="text-xs font-normal text-slate-400">(dihapus)</span>@endif</div>@endunless
                    <div class="break-words text-xs text-slate-600">{{ $m->reason }}{{ $m->room ? ' · Kamar '.$m->room->code : '' }}
                        @if ($m->record)<a href="{{ route('owner.maintenance.show', $m->record) }}" class="font-medium text-brand-700">{{ $m->record->code() }}</a>@endif
                    </div>
                    @if ($m->unit_cost !== null)<span class="text-[11px] text-slate-500">{{ Fmt::rp($m->unit_cost) }}/{{ $m->displayUnit() }}</span>@endif
                </div>
                <span class="text-right font-semibold tabular-nums md:text-left {{ $m->delta > 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ $m->delta > 0 ? '+' : '−' }}{{ abs($m->delta) }} {{ $m->displayUnit() }}</span>
                <span class="text-xs text-slate-600 md:text-sm"><span class="md:hidden">Sisa: </span>{{ $m->stock_after }} {{ $m->displayUnit() }}</span>
                <span class="text-right text-xs font-medium tabular-nums text-navy md:text-sm"><span class="md:hidden">Kas: </span>{{ (int) $m->cash_spent > 0 ? Fmt::rp($m->cash_spent) : '—' }}</span>
            </div>
        @empty
            <p class="p-4 text-center text-sm text-slate-500">Belum ada riwayat.</p>
        @endforelse
    </div>
</div>
