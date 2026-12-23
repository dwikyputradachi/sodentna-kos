@php
    use App\Support\Owner\Fmt;
    $input = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800';
    $primary = 'rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy';
    $secondary = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-navy hover:bg-slate-50';
    $dialog = 'm-auto w-11/12 max-w-md rounded-xl border border-slate-200 p-5 text-slate-800 shadow-xl backdrop:bg-slate-900/50 max-h-[90dvh] overflow-y-auto';
    $today = now('Asia/Jakarta')->toDateString();
@endphp
<x-owner.layout title="Persediaan Barang" active="inventory">
    <x-owner.header title="Persediaan Barang" subtitle="Catat pembelian dan pemakaian barang kos." />
    @if (session('ok'))<p role="status" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('ok') }}</p>@endif
    @if ($errors->any())<div role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <div class="grid grid-cols-2 gap-3">
        <x-owner.stat label="Jenis barang aktif" :value="$count.' barang'" />
        <x-owner.stat label="Stok habis" :value="$empty.' barang'" />
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('owner.inventory') }}" class="flex w-full gap-2 sm:w-auto">
            @if ($archived)<input type="hidden" name="arsip" value="1">@endif
            <input name="q" type="search" value="{{ $q }}" placeholder="Cari nama barang" aria-label="Cari nama barang" class="{{ $input }}">
            <button class="{{ $secondary }}">Cari</button>
        </form>
        <button type="button" onclick="document.getElementById('new-item').showModal()" class="{{ $primary }}">+ Tambah Barang</button>
    </div>
    <div class="flex gap-4 border-b border-slate-200 text-sm font-semibold">
        <a href="{{ route('owner.inventory') }}" class="pb-2 {{ !$archived ? 'border-b-2 border-brand-700 text-brand-700' : 'text-slate-500' }}">Barang aktif</a>
        <a href="{{ route('owner.inventory', ['arsip' => 1]) }}" class="pb-2 {{ $archived ? 'border-b-2 border-brand-700 text-brand-700' : 'text-slate-500' }}">Barang diarsipkan</a>
    </div>
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="hidden grid-cols-[2fr_1fr_1fr_2fr] gap-3 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-600 lg:grid">
            <span>Nama barang</span><span>Sisa stok</span><span>Harga satuan terakhir</span><span>Tindakan</span>
        </div>
        @forelse ($items as $item)
            <article id="barang-{{ $item->id }}" class="border-t border-slate-100">
                <div class="grid items-center gap-3 p-4 lg:grid-cols-[2fr_1fr_1fr_2fr]">
                    <button type="button" aria-controls="history-{{ $item->id }}" aria-expanded="{{ $selected === $item->id ? 'true' : 'false' }}" onclick="toggleInventoryHistory(this)" class="flex items-start gap-2 text-left font-semibold text-navy hover:text-brand-700">
                        <span aria-hidden="true">▾</span><span class="min-w-0 break-words">{{ $item->name }}<span class="block text-xs font-normal text-brand-700">Lihat riwayat ({{ $item->movements_count }})</span></span>
                    </button>
                    <div class="flex justify-between gap-2 text-sm lg:block"><span class="text-slate-500 lg:hidden">Sisa stok</span><strong class="{{ $item->stock <= 0 ? 'text-red-700' : 'text-navy' }}">{{ $item->stock }} {{ $item->unit }}{{ $item->stock <= 0 ? ' · Habis' : '' }}</strong></div>
                    <div class="flex justify-between gap-2 text-sm lg:block"><span class="text-slate-500 lg:hidden">Harga / {{ $item->unit }}</span><span>{{ Fmt::rp($item->last_cost) }}</span></div>
                    <div class="flex flex-wrap gap-2">
                        @if (!$archived)
                            <button type="button" onclick="document.getElementById('add-{{ $item->id }}').showModal()" class="{{ $primary }}">+ Tambah Stok</button>
                            <button type="button" onclick="document.getElementById('out-{{ $item->id }}').showModal()" class="{{ $secondary }}">− Kurangi</button>
                            <button type="button" onclick="document.getElementById('edit-{{ $item->id }}').showModal()" class="px-2 py-2 text-xs font-semibold text-slate-600">Ubah nama</button>
                            <button type="button" onclick="document.getElementById('archive-{{ $item->id }}').showModal()" class="px-2 py-2 text-xs font-semibold text-red-700">Arsipkan</button>
                        @else
                            <form method="POST" action="{{ route('owner.inventory.restore', $item) }}">@csrf<button class="{{ $secondary }}">Aktifkan kembali</button></form>
                        @endif
                    </div>
                </div>
                <div id="history-{{ $item->id }}" @if ($selected !== $item->id) hidden @endif class="border-t border-slate-100 bg-slate-50 p-3">
                    <h3 class="mb-2 text-sm font-semibold">Riwayat {{ $item->name }}</h3>
                    @include('owner._inventory-history', ['moves' => $item->movements])
                    @if ($item->movements_count > 15)<a href="{{ route('owner.inventory.show', $item) }}" class="mt-3 inline-block text-sm font-semibold text-brand-700">Lihat seluruh riwayat</a>@endif
                </div>
            </article>
        @empty
            <p class="p-6 text-center text-sm text-slate-600">Belum ada barang {{ $archived ? 'diarsipkan' : 'aktif' }}.</p>
        @endforelse
        @if ($items->hasPages())<div class="p-3">{{ $items->links() }}</div>@endif
    </section>

    <dialog id="new-item" class="{{ $dialog }}" aria-labelledby="new-title">
        <div class="mb-4 flex items-center justify-between gap-2"><h2 id="new-title" class="text-lg font-semibold">Tambah Barang</h2><button type="button" onclick="this.closest('dialog').close()" class="{{ $secondary }}">Tutup</button></div>
        <form method="POST" action="{{ route('owner.inventory.store') }}" class="space-y-3" data-stock-form>
            @csrf
            <input type="hidden" name="_modal" value="new-item">@if ($errors->any() && old('_modal') === 'new-item')<div role="alert" class="rounded-lg bg-red-50 p-2 text-sm text-red-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
            <input type="hidden" name="rid" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <label class="block text-sm font-semibold">Nama barang<input name="name" required maxlength="80" value="{{ old('_modal') === 'new-item' ? old('name') : '' }}" class="{{ $input }}" placeholder="Nama perlengkapan"></label>
            <div class="grid grid-cols-2 gap-2">
                <label class="text-sm font-semibold">Jumlah sekarang<input type="number" name="initial" min="0" max="100000" required value="{{ old('_modal') === 'new-item' ? old('initial', 0) : 0 }}" class="{{ $input }}" data-qty></label>
                <label class="text-sm font-semibold">Satuan<input name="unit" maxlength="20" value="{{ old('_modal') === 'new-item' ? old('unit', 'pcs') : 'pcs' }}" class="{{ $input }}"></label>
            </div>
            <label class="block text-sm font-semibold">Harga satuan (Rp)<input type="number" name="unit_cost" min="0" max="1000000000" required value="{{ old('_modal') === 'new-item' ? old('unit_cost', 0) : 0 }}" class="{{ $input }}" data-price></label>
            <label class="block text-sm font-semibold">Asal barang<select name="source" class="{{ $input }}" data-source>
                <option value="existing" @selected(old('_modal') === 'new-item' && old('source') === 'existing')>Stok lama / sudah ada</option><option value="purchase" @selected(old('_modal') === 'new-item' && old('source') === 'purchase')>Pembelian baru</option>
            </select></label>
            <label class="block text-sm font-semibold">Tanggal<input type="date" name="spent_on" max="{{ $today }}" required value="{{ old('_modal') === 'new-item' ? old('spent_on', $today) : $today }}" class="{{ $input }}"></label>
            <div data-purchase hidden>
                <label class="block text-sm font-semibold">Metode bayar<select name="method" class="{{ $input }}"><option value="cash">Tunai</option><option value="transfer" @selected(old('_modal') === 'new-item' && old('method') === 'transfer')>Transfer</option></select></label>
                <p class="mt-2 rounded-lg bg-emerald-50 p-3 text-sm">Pengeluaran kas: <strong data-total>Rp 0</strong></p>
            </div>
            <button class="w-full {{ $primary }}">Simpan Barang</button>
        </form>
    </dialog>
    @if (!$archived)
        @foreach ($items as $item)
            @php $add = 'add-'.$item->id; $out = 'out-'.$item->id; $edit = 'edit-'.$item->id; @endphp
            <dialog id="{{ $add }}" class="{{ $dialog }}" aria-labelledby="{{ $add }}-title">
                <div class="mb-3 flex justify-between gap-2"><h2 id="{{ $add }}-title" class="text-lg font-semibold">Tambah Stok</h2><button type="button" onclick="this.closest('dialog').close()" class="{{ $secondary }}">Tutup</button></div>
                <p class="mb-3 text-sm">{{ $item->name }} · Tersisa {{ $item->stock }} {{ $item->unit }}</p>
                <form method="POST" action="{{ route('owner.inventory.in', $item) }}" class="space-y-3" data-stock-form>
                    @csrf
                    <input type="hidden" name="_modal" value="{{ $add }}">@if ($errors->any() && old('_modal') === $add)<div role="alert" class="rounded-lg bg-red-50 p-2 text-sm text-red-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif<input type="hidden" name="rid" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <label class="block text-sm font-semibold">Jumlah ditambah ({{ $item->unit }})<input name="qty" type="number" min="1" max="100000" required value="{{ old('_modal') === $add ? old('qty', 1) : 1 }}" class="{{ $input }}" data-qty></label>
                    <label class="block text-sm font-semibold">Harga satuan (Rp)<input name="unit_cost" type="number" min="0" max="1000000000" required value="{{ old('_modal') === $add ? old('unit_cost', $item->last_cost) : $item->last_cost }}" class="{{ $input }}" data-price></label>
                    <label class="block text-sm font-semibold">Tanggal pembelian / masuk<input name="spent_on" type="date" max="{{ $today }}" required value="{{ old('_modal') === $add ? old('spent_on', $today) : $today }}" class="{{ $input }}"></label>
                    <label class="block text-sm font-semibold">Jenis penambahan<select name="as_expense" class="{{ $input }}" data-source><option value="1" @selected(old('_modal') === $add && old('as_expense') == 1)>Pembelian baru (masuk Buku Kas)</option><option value="0" @selected(old('_modal') === $add && old('as_expense') === '0')>Stok lama / koreksi tambah (tanpa kas)</option></select></label>
                    <div data-purchase>
                        <label class="block text-sm font-semibold">Metode bayar<select name="method" class="{{ $input }}"><option value="cash">Tunai</option><option value="transfer" @selected(old('_modal') === $add && old('method') === 'transfer')>Transfer</option></select></label>
                        <p class="mt-2 rounded-lg bg-emerald-50 p-3 text-sm">Total pembelian: <strong data-total>Rp 0</strong></p>
                    </div>
                    <button class="w-full {{ $primary }}">Simpan Penambahan</button>
                </form>
            </dialog>
            <dialog id="{{ $out }}" class="{{ $dialog }}" aria-labelledby="{{ $out }}-title">
                <div class="mb-3 flex justify-between gap-2"><h2 id="{{ $out }}-title" class="text-lg font-semibold">Kurangi Stok</h2><button type="button" onclick="this.closest('dialog').close()" class="{{ $secondary }}">Tutup</button></div>
                <p class="mb-3 text-sm">{{ $item->name }} · Tersisa {{ $item->stock }} {{ $item->unit }}</p>
                <form method="POST" action="{{ route('owner.inventory.out', $item) }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="_modal" value="{{ $out }}">@if ($errors->any() && old('_modal') === $out)<div role="alert" class="rounded-lg bg-red-50 p-2 text-sm text-red-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif<input type="hidden" name="rid" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <label class="block text-sm font-semibold">Jumlah keluar ({{ $item->unit }})<input name="qty" type="number" required min="1" max="{{ max(1, $item->stock) }}" value="{{ old('_modal') === $out ? old('qty', 1) : 1 }}" class="{{ $input }}"></label>
                    <label class="block text-sm font-semibold">Tanggal keluar<input name="moved_on" type="date" required max="{{ $today }}" value="{{ old('_modal') === $out ? old('moved_on', $today) : $today }}" class="{{ $input }}"></label>
                    <label class="block text-sm font-semibold">Untuk kamar<select name="room_id" class="{{ $input }}"><option value="">Umum / Kos</option>@foreach ($rooms as $room)<option value="{{ $room->id }}" @selected(old('_modal') === $out && old('room_id') == $room->id)>Kamar {{ $room->code }}</option>@endforeach</select></label>
                    <label class="block text-sm font-semibold">Alasan<select name="reason" class="{{ $input }}">@foreach ($reasons as $reason)<option @selected(old('_modal') === $out && old('reason') === $reason)>{{ $reason }}</option>@endforeach</select></label>
                    <label class="block text-sm font-semibold">Catatan (opsional)<input name="note" maxlength="80" value="{{ old('_modal') === $out ? old('note') : '' }}" class="{{ $input }}"></label>
                    <p class="text-xs text-slate-500">Pemakaian barang tidak mengurangi kas lagi.</p>
                    <button class="w-full {{ $primary }}" @disabled($item->stock <= 0)>Simpan Pengurangan</button>
                </form>
            </dialog>
            <dialog id="{{ $edit }}" class="{{ $dialog }}" aria-labelledby="{{ $edit }}-title">
                <div class="mb-3 flex justify-between gap-2"><h2 id="{{ $edit }}-title" class="text-lg font-semibold">Ubah nama barang</h2><button type="button" onclick="this.closest('dialog').close()" class="{{ $secondary }}">Tutup</button></div>
                <form method="POST" action="{{ route('owner.inventory.update', $item) }}" class="space-y-3">@csrf @method('PUT')
                    <input type="hidden" name="_modal" value="{{ $edit }}">@if ($errors->any() && old('_modal') === $edit)<div role="alert" class="rounded-lg bg-red-50 p-2 text-sm text-red-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
                    <label class="block text-sm font-semibold">Nama barang<input name="name" maxlength="80" required value="{{ old('_modal') === $edit ? old('name', $item->name) : $item->name }}" class="{{ $input }}"></label>
                    <button class="w-full {{ $primary }}">Simpan</button>
                </form>
            </dialog>
            <dialog id="archive-{{ $item->id }}" class="{{ $dialog }}">
                <h2 class="text-lg font-semibold">Arsipkan {{ $item->name }}?</h2>
                <p class="my-3 text-sm">Barang akan disembunyikan dari daftar aktif. Riwayat dan sisa stok {{ $item->stock }} {{ $item->unit }} tetap tersimpan. Tidak ada perubahan pada Buku Kas.</p>
                <form method="POST" action="{{ route('owner.inventory.archive', $item) }}" class="flex justify-end gap-2">@csrf @method('DELETE')
                    <button type="button" onclick="this.closest('dialog').close()" class="{{ $secondary }}">Batal</button><button class="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white">Arsipkan</button>
                </form>
            </dialog>
        @endforeach
    @endif
    <script>
        function toggleInventoryHistory(button) {
            const row = document.getElementById(button.getAttribute('aria-controls'));
            row.hidden = !row.hidden;
            button.setAttribute('aria-expanded', String(!row.hidden));
        }
        document.querySelectorAll('[data-stock-form]').forEach(form => {
            const refresh = () => {
                const purchase = ['purchase', '1'].includes(form.querySelector('[data-source]').value);
                form.querySelector('[data-purchase]').hidden = !purchase;
                form.querySelector('[data-total]').textContent = 'Rp ' + (Number(form.querySelector('[data-qty]').value || 0) * Number(form.querySelector('[data-price]').value || 0)).toLocaleString('id-ID');
            };
            form.addEventListener('input', refresh);
            form.addEventListener('change', refresh);
            refresh();
        });
        @if ($errors->any() && old('_modal'))
            document.getElementById({{ \Illuminate\Support\Js::from(old('_modal')) }})?.showModal();
        @endif
    </script>
</x-owner.layout>
