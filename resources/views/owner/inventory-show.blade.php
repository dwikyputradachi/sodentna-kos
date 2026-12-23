<x-owner.layout :title="$item->name" active="inventory">
    <a href="{{ route('owner.inventory', ['arsip' => ! $item->is_active ? 1 : null]) }}" class="text-sm font-semibold text-brand-700">← Kembali ke Persediaan Barang</a>
    <x-owner.header :title="$item->name" :subtitle="'Sisa stok: '.$item->stock.' '.$item->unit.(!$item->is_active ? ' · Diarsipkan' : '')" />
    <x-owner.card title="Riwayat keluar-masuk barang">
        @include('owner._inventory-history', ['item' => $item, 'moves' => $moves])
        <div class="p-3">{{ $moves->links() }}</div>
    </x-owner.card>
</x-owner.layout>
