@php use App\Support\Owner\Fmt; $in = 'w-full rounded-md border border-slate-300 px-2.5 py-2 text-sm focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand'; @endphp
<x-owner.layout :title="$item->name" active="inventory">
    <a href="{{ route('owner.inventory') }}" class="text-sm text-brand-700">Kembali ke Persediaan Barang</a>
    <x-owner.header :title="$item->name" :subtitle="'Stok ' . $item->stock . ' ' . $item->unit . ' · minimum ' . $item->min_stock . ($item->location ? ' · ' . $item->location : '')"><x-owner.badge :label="$item->status()" /></x-owner.header>

    @if (session('ok'))<div class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="rounded-md bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <div class="grid gap-4 lg:grid-cols-3">
        <x-owner.card title="Beli / tambah stok">
            <form method="POST" action="{{ route('owner.inventory.in', $item) }}" class="space-y-2 p-4 text-sm">@csrf
                <input type="hidden" name="rid" value="{{ $rid }}">
                <div class="grid grid-cols-2 gap-2"><label><span class="mb-1 block font-medium">Jumlah</span><input type="number" name="qty" min="1" required class="{{ $in }}"></label>
                    <label><span class="mb-1 block font-medium">Total harga (Rp)</span><input type="number" name="total_cost" min="0" class="{{ $in }}"></label>
                    <label><span class="mb-1 block font-medium">Dibayar</span><select name="method" class="{{ $in }}"><option value="cash">Tunai</option><option value="transfer">Transfer</option></select></label>
                    <label><span class="mb-1 block font-medium">Tanggal</span><input type="date" name="spent_on" value="{{ now('Asia/Jakarta')->toDateString() }}" required class="{{ $in }}"></label></div>
                <label class="flex items-center gap-2"><input type="checkbox" name="as_expense" value="1" checked> Catat sebagai pengeluaran (Keuangan)</label>
                <button class="rounded-md bg-brand px-4 py-2 font-medium text-white">Tambah stok</button>
            </form>
        </x-owner.card>
        <x-owner.card title="Pakai / kurangi stok">
            <form method="POST" action="{{ route('owner.inventory.out', $item) }}" class="space-y-2 p-4 text-sm">@csrf
                <input type="hidden" name="rid" value="{{ $rid }}x">
                <div class="grid grid-cols-2 gap-2"><label><span class="mb-1 block font-medium">Jumlah</span><input type="number" name="qty" min="1" required class="{{ $in }}"></label>
                    <label><span class="mb-1 block font-medium">Kamar</span><select name="room_id" class="{{ $in }}"><option value="">—</option>@foreach ($rooms as $rm)<option value="{{ $rm->id }}">{{ $rm->code }}</option>@endforeach</select></label></div>
                <label class="block"><span class="mb-1 block font-medium">Alasan</span><select name="reason" class="{{ $in }}">@foreach ($reasons as $rs)<option>{{ $rs }}</option>@endforeach</select></label>
                <button class="rounded-md border border-slate-300 px-4 py-2 font-medium">Kurangi stok</button>
            </form>
        </x-owner.card>
        <x-owner.card title="Hitung ulang stok" note="Koreksi bila hasil hitung fisik berbeda.">
            <form method="POST" action="{{ route('owner.inventory.adjust', $item) }}" class="space-y-2 p-4 text-sm">@csrf
                <input type="hidden" name="rid" value="{{ $rid }}y">
                <label class="block"><span class="mb-1 block font-medium">Jumlah sebenarnya</span><input type="number" name="counted" min="0" required class="{{ $in }}"></label>
                <label class="block"><span class="mb-1 block font-medium">Alasan</span><input name="reason" required maxlength="120" placeholder="mis. Hitung bulanan" class="{{ $in }}"></label>
                <button class="rounded-md border border-slate-300 px-4 py-2 font-medium">Sesuaikan</button>
            </form>
            <form method="POST" action="{{ route('owner.inventory.update', $item) }}" class="grid grid-cols-3 gap-2 border-t border-slate-100 p-4 text-xs">@csrf @method('PUT')
                <label>Satuan<input name="unit" value="{{ $item->unit }}" class="{{ $in }}"></label><label>Minimum<input type="number" name="min_stock" min="0" value="{{ $item->min_stock }}" class="{{ $in }}"></label><label>Lokasi<input name="location" value="{{ $item->location }}" class="{{ $in }}"></label>
                <div class="col-span-3"><button class="rounded-md border border-slate-300 px-3 py-1.5 font-medium">Simpan data</button></div>
            </form>
        </x-owner.card>
    </div>

    <x-owner.card title="Riwayat mutasi">
        <table class="w-full text-sm">
            <thead class="bg-slate-50"><tr>@foreach (['Tanggal', 'Perubahan', 'Stok setelah', 'Keterangan', 'Oleh'] as $h)<th class="px-4 py-2 text-left text-xs font-medium text-slate-500">{{ $h }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($moves as $m)
                <tr><td class="whitespace-nowrap px-4 py-2 text-slate-500">{{ Fmt::date($m->created_at->copy()->timezone('Asia/Jakarta'), 'j M Y H:i') }}</td>
                    <td class="px-4 py-2 font-medium {{ $m->delta > 0 ? 'text-emerald-600' : 'text-red-600' }}">{{ $m->delta > 0 ? '+' : '' }}{{ $m->delta }}</td><td class="px-4 py-2">{{ $m->stock_after }}</td>
                    <td class="px-4 py-2 text-slate-500">{{ $m->reason }}@if ($m->room) · kamar {{ $m->room->code }}@endif @if ($m->record) · <a href="{{ route('owner.maintenance.show', $m->record) }}" class="text-brand-700">{{ $m->record->code() }}</a>@endif</td>
                    <td class="px-4 py-2 text-slate-500">{{ $m->user->name ?? '—' }}</td></tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada mutasi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-owner.card>
</x-owner.layout>
