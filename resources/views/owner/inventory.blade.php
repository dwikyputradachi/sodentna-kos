@php use App\Support\Owner\Fmt; $in = 'w-full rounded-md border border-slate-300 px-2.5 py-2 text-base sm:text-sm focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand'; @endphp
<x-owner.layout title="Persediaan Barang" active="inventory">
    <x-owner.header title="Persediaan Barang" subtitle="Stok perlengkapan dan penggantian (lampu, keran, cat, dll). Berbeda dari catatan pemeliharaan." />

    @if (session('ok'))<div class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="rounded-md bg-red-50 p-3 text-sm text-red-700"><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <div class="grid grid-cols-3 gap-3">
        <x-owner.stat label="Jenis barang" :value="$items->count()" />
        <x-owner.stat label="Menipis / habis" :value="$low" hint="Segera beli lagi" />
        <x-owner.stat label="Perkiraan nilai stok" :value="Fmt::rp($value)" />
    </div>

    <details class="rounded-lg border border-slate-200 bg-white" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-navy">+ Barang baru</summary>
        <form method="POST" action="{{ route('owner.inventory.store') }}" class="grid gap-3 border-t border-slate-100 p-4 text-sm sm:grid-cols-5">@csrf
            <label class="sm:col-span-2"><span class="mb-1 block font-medium">Nama barang</span><input name="name" required maxlength="80" value="{{ old('name') }}" placeholder="Lampu LED 12W" class="{{ $in }}"></label>
            <label><span class="mb-1 block font-medium">Satuan</span><input name="unit" required maxlength="20" value="{{ old('unit', 'pcs') }}" class="{{ $in }}"></label>
            <label><span class="mb-1 block font-medium">Stok awal</span><input type="number" name="initial" min="0" value="{{ old('initial', 0) }}" class="{{ $in }}"></label>
            <label><span class="mb-1 block font-medium">Batas minimum</span><input type="number" name="min_stock" min="0" value="{{ old('min_stock', 0) }}" class="{{ $in }}"></label>
            <label class="sm:col-span-2"><span class="mb-1 block font-medium">Lokasi simpan</span><input name="location" maxlength="60" value="{{ old('location') }}" placeholder="Gudang" class="{{ $in }}"></label>
            <div class="sm:col-span-5"><button class="rounded-md bg-brand px-4 py-2.5 font-medium text-white hover:bg-brand-700">Simpan barang</button></div>
        </form>
    </details>

    <form method="GET" action="{{ route('owner.inventory') }}" class="flex gap-2">
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari barang" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-base sm:w-72 sm:text-sm"><button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium">Cari</button>
    </form>

    <x-owner.card title="Daftar barang">
        <table class="w-full text-sm">
            <thead class="bg-slate-50"><tr>@foreach (['Barang', 'Stok', 'Minimum', 'Harga beli terakhir', 'Lokasi', 'Status'] as $h)<th class="px-4 py-2 text-left text-xs font-medium text-slate-500">{{ $h }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($items as $i)
                <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-medium"><a href="{{ route('owner.inventory.show', $i) }}" class="text-brand-700">{{ $i->name }}</a></td>
                    <td class="px-4 py-3">{{ $i->stock }} {{ $i->unit }}</td><td class="px-4 py-3 text-slate-500">{{ $i->min_stock }}</td>
                    <td class="px-4 py-3">{{ $i->last_cost ? Fmt::rp($i->last_cost) : '—' }}</td><td class="px-4 py-3 text-slate-500">{{ $i->location ?: '—' }}</td>
                    <td class="px-4 py-3"><x-owner.badge :label="$i->status()" /></td></tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada barang.</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-owner.card>

    <x-owner.card title="Mutasi stok terbaru">
        <table class="w-full text-sm"><tbody class="divide-y divide-slate-100">
            @forelse ($moves as $m)
                <tr><td class="px-4 py-2 text-slate-500">{{ Fmt::date($m->created_at->copy()->timezone('Asia/Jakarta')) }}</td><td class="px-4 py-2">{{ $m->item->name }}</td>
                    <td class="px-4 py-2 font-medium {{ $m->delta > 0 ? 'text-emerald-600' : 'text-red-600' }}">{{ $m->delta > 0 ? '+' : '' }}{{ $m->delta }}</td><td class="px-4 py-2 text-slate-500">{{ $m->reason }}@if ($m->room) · kamar {{ $m->room->code }}@endif</td></tr>
            @empty
                <tr><td class="px-4 py-6 text-center text-slate-500">Belum ada mutasi.</td></tr>
            @endforelse
        </tbody></table>
    </x-owner.card>
</x-owner.layout>
