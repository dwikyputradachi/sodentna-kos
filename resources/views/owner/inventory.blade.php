@php
    use App\Support\Owner\Fmt;
    $input = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800';
    $primary = 'rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy';
    $secondary = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-navy hover:bg-slate-50';
    $dialog = 'm-auto w-11/12 max-w-md rounded-xl border border-slate-200 p-5 text-slate-800 shadow-xl backdrop:bg-slate-900/50 max-h-[90dvh] overflow-y-auto';
    $today = now('Asia/Jakarta')->toDateString();
@endphp
<x-owner.layout title="Persediaan Barang" active="inventory">
    <x-owner.header title="Persediaan Barang">
        <button type="button" onclick="document.getElementById('new-item').showModal()" class="{{ $primary }}">+ Tambah Barang</button>
    </x-owner.header>
    @if (session('ok'))<p role="status" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('ok') }}</p>@endif
    @if ($errors->any() && !old('_modal'))<div role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    <section class="rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-3 py-3 sm:px-4">
            <div class="flex items-center gap-4 text-sm">
                <span><strong class="text-navy">{{ $count }}</strong> jenis barang</span>
                <span class="{{ $empty ? 'text-red-700' : 'text-slate-500' }}"><strong>{{ $empty }}</strong> Stok habis</span>
            </div>
            <form action="{{ route('owner.inventory') }}" method="GET" class="flex items-center gap-2 text-sm">
                @if ($q)<input type="hidden" name="q" value="{{ $q }}">@endif
                @if ($direction !== 'semua')<input type="hidden" name="jenis" value="{{ $direction }}">@endif
                @if ($archived)<input type="hidden" name="arsip" value="1">@endif
                <label for="inventory-month" class="text-slate-500">Bulan</label>
                <input id="inventory-month" type="month" name="bulan" value="{{ $month }}" max="{{ now('Asia/Jakarta')->format('Y-m') }}" class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm text-navy" onchange="this.form.requestSubmit()">
                <noscript><button class="{{ $secondary }}">Tampilkan</button></noscript>
            </form>
        </div>
        <div class="flex items-baseline justify-between gap-2 px-3 py-3 sm:px-4">
            <span class="text-sm font-medium text-slate-600">Pengeluaran barang</span>
            <span class="text-lg font-bold tabular-nums text-navy">{{ Fmt::rp($spent) }}</span>
        </div>
    </section>

    <div class="rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 p-3">
            <h2 class="font-semibold text-navy">{{ $archived ? 'Barang arsip lama' : 'Daftar barang' }}</h2>
            <form method="GET" action="{{ route('owner.inventory') }}" class="flex w-full gap-1.5 sm:w-auto">
                <input type="hidden" name="bulan" value="{{ $month }}">
                @if ($direction !== 'semua')<input type="hidden" name="jenis" value="{{ $direction }}">@endif
                @if ($archived)<input type="hidden" name="arsip" value="1">@endif
                <input name="q" type="search" value="{{ $q }}" placeholder="Cari barang" aria-label="Cari nama barang" class="{{ $input }}">
                <button class="{{ $secondary }}">Cari</button>
                @if ($q)<a class="flex items-center px-2 text-sm text-brand-700" href="{{ route('owner.inventory', ['bulan'=>$month, 'arsip'=>$archived ? 1 : null]) }}">Reset</a>@endif
            </form>
        </div>
        <div class="hidden grid-cols-[minmax(0,1.5fr)_minmax(0,0.65fr)_minmax(0,0.85fr)_minmax(0,0.85fr)_auto] gap-3 bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-600 lg:grid">
            <span>Barang</span><span>Stok</span><span>Harga / unit</span><span>Belanja</span><span class="min-w-[180px]">Tindakan</span>
        </div>
        @forelse ($items as $item)
            <article id="barang-{{ $item->id }}" class="border-t border-slate-100">
                <div class="grid grid-cols-3 items-center gap-x-3 gap-y-2 px-3 py-3 hover:bg-slate-50/50 sm:px-4 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,0.65fr)_minmax(0,0.85fr)_minmax(0,0.85fr)_auto]">
                    <button type="button" aria-controls="history-{{ $item->id }}" aria-expanded="{{ $selected === $item->id ? 'true' : 'false' }}" aria-label="Riwayat {{ $item->name }}" onclick="toggleInventoryHistory(this)" class="col-span-3 flex min-w-0 items-center gap-2 text-left text-sm font-semibold text-navy hover:text-brand-700 lg:col-span-1">
                        <svg class="inventory-chevron h-4 w-4 shrink-0 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/></svg>
                        <span class="break-words">{{ $item->name }}</span>
                    </button>
                    <div class="text-sm"><span class="block text-xs text-slate-500 lg:hidden">Stok</span><strong class="{{ $item->stock <= 0 ? 'text-red-700' : 'text-navy' }}">{{ $item->stock }} {{ $item->unit }}</strong></div>
                    <div class="text-sm tabular-nums"><span class="block text-xs text-slate-500 lg:hidden">Harga / unit</span>{{ Fmt::rp($item->last_cost) }}</div>
                    <div class="text-sm tabular-nums"><span class="block text-xs text-slate-500 lg:hidden">Belanja</span>{{ Fmt::rp($costs[$item->id] ?? 0) }}</div>
                    <div class="col-span-3 flex flex-wrap items-center gap-1.5 lg:col-span-1 lg:min-w-[180px] lg:justify-end">
                        @if (!$archived)
                            <button type="button" onclick="document.getElementById('add-{{ $item->id }}').showModal()" class="rounded-lg bg-brand-700 px-2.5 py-2 text-xs font-semibold text-white hover:bg-navy">+ Masuk</button>
                            <button type="button" onclick="document.getElementById('out-{{ $item->id }}').showModal()" @disabled($item->stock <= 0) class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs font-semibold text-navy hover:bg-slate-50 disabled:opacity-40">− Keluar</button>
                        @else
                            <form method="POST" action="{{ route('owner.inventory.restore', $item) }}">@csrf<button class="{{ $secondary }}">Aktifkan kembali</button></form>
                        @endif
                        <details class="relative ml-auto lg:ml-0" data-item-menu>
                            <summary aria-label="Tindakan lain untuk {{ $item->name }}" class="flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-lg border border-slate-200 text-lg font-semibold text-slate-600 hover:bg-slate-100 [&::-webkit-details-marker]:hidden">···</summary>
                            <div class="absolute right-0 z-20 mt-1 w-36 rounded-lg border border-slate-200 bg-white p-1 shadow-lg">
                                @if (!$archived)
                                    <button type="button" onclick="this.closest('details').open=false; document.getElementById('edit-{{ $item->id }}').showModal()" class="block w-full rounded px-3 py-2 text-left text-sm hover:bg-slate-100">Ubah nama</button>
                                @endif
                                <button type="button" onclick="this.closest('details').open=false; document.getElementById('delete-{{ $item->id }}').showModal()" class="block w-full rounded px-3 py-2 text-left text-sm font-semibold text-red-700 hover:bg-red-50">Hapus barang</button>
                            </div>
                        </details>
                    </div>
                </div>
                <div id="history-{{ $item->id }}" @if ($selected !== $item->id) hidden @endif class="border-t border-slate-100 bg-slate-50 p-2 sm:p-3">
                    @include('owner._inventory-history', ['moves' => $item->movements, 'item' => $item])
                    @if ($item->movements_count > 10)<a href="{{ route('owner.inventory.show', $item) }}" class="mt-2 inline-block px-2 text-sm font-semibold text-brand-700">Seluruh riwayat →</a>@endif
                </div>
            </article>
        @empty
            <p class="p-5 text-center text-sm text-slate-500">Tidak ada barang.</p>
        @endforelse
        @if ($items->hasPages())<div class="p-3">{{ $items->links() }}</div>@endif
    </div>

    <section id="riwayat-barang" class="rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-3 py-3 sm:px-4">
            <div class="flex w-full items-center justify-between gap-2 sm:w-auto">
                <h2 class="font-semibold text-navy">Riwayat masuk &amp; keluar</h2>
                <a href="{{ route('owner.reports', ['bulan' => $month]) }}" class="text-xs font-semibold text-brand-700 sm:ml-3">Laporan →</a>
            </div>
            <div class="inline-flex gap-1 rounded-lg bg-slate-100 p-1 text-xs">
                @foreach (['semua' => 'Semua', 'masuk' => 'Masuk', 'keluar' => 'Keluar'] as $key => $label)
                    <a href="{{ route('owner.inventory', ['bulan'=>$month, 'q'=>$q ?: null, 'arsip'=>$archived ? 1 : null, 'jenis'=>$key === 'semua' ? null : $key]) }}#riwayat-barang" @if($direction === $key) aria-current="page" @endif class="rounded-md px-3 py-2 font-medium {{ $direction === $key ? 'bg-white text-navy shadow-sm' : 'text-slate-600 hover:text-navy' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        @include('owner._inventory-history', ['moves' => $history, 'item' => null])
        @if ($history->hasPages())<div class="p-3">{{ $history->fragment('riwayat-barang')->links() }}</div>@endif
    </section>
    @if ($archivedCount || $archived)
        <a class="text-xs font-medium text-slate-500 hover:text-brand-700" href="{{ route('owner.inventory', ['bulan'=>$month, 'arsip'=>!$archived ? 1 : null]) }}">{{ $archived ? '← Daftar barang aktif' : 'Barang arsip lama ('.$archivedCount.')' }}</a>
    @endif

    <dialog id="new-item" class="{{ $dialog }}" aria-labelledby="new-title">
        <div class="mb-4 flex items-center justify-between gap-2"><h2 id="new-title" class="text-lg font-semibold">Tambah Barang</h2><button type="button" onclick="this.closest('dialog').close()" class="{{ $secondary }}">Tutup</button></div>
        <form method="POST" action="{{ route('owner.inventory.store') }}" class="space-y-3" data-stock-form>
            @csrf
            <input type="hidden" name="bulan" value="{{ $month }}">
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
                <div class="mb-3 flex justify-between gap-2"><h2 id="{{ $add }}-title" class="text-lg font-semibold">Barang Masuk</h2><button type="button" onclick="this.closest('dialog').close()" class="{{ $secondary }}">Tutup</button></div>
                <p class="mb-3 text-sm">{{ $item->name }} · Tersisa {{ $item->stock }} {{ $item->unit }}</p>
                <form method="POST" action="{{ route('owner.inventory.in', $item) }}" class="space-y-3" data-stock-form>
                    @csrf
                    <input type="hidden" name="bulan" value="{{ $month }}">
                    <input type="hidden" name="_modal" value="{{ $add }}">@if ($errors->any() && old('_modal') === $add)<div role="alert" class="rounded-lg bg-red-50 p-2 text-sm text-red-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif<input type="hidden" name="rid" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <label class="block text-sm font-semibold">Jumlah ditambah ({{ $item->unit }})<input name="qty" type="number" min="1" max="100000" required value="{{ old('_modal') === $add ? old('qty', 1) : 1 }}" class="{{ $input }}" data-qty></label>
                    <label class="block text-sm font-semibold">Harga satuan (Rp)<input name="unit_cost" type="number" min="0" max="1000000000" required value="{{ old('_modal') === $add ? old('unit_cost', $item->last_cost) : $item->last_cost }}" class="{{ $input }}" data-price></label>
                    <label class="block text-sm font-semibold">Tanggal pembelian / masuk<input name="spent_on" type="date" max="{{ $today }}" required value="{{ old('_modal') === $add ? old('spent_on', $today) : $today }}" class="{{ $input }}"></label>
                    <label class="block text-sm font-semibold">Jenis penambahan<select name="as_expense" class="{{ $input }}" data-source><option value="1" @selected(old('_modal') === $add && old('as_expense') == 1)>Pembelian baru (masuk Buku Kas)</option><option value="0" @selected(old('_modal') === $add && old('as_expense') === '0')>Stok lama / koreksi tambah (tanpa kas)</option></select></label>
                    <div data-purchase>
                        <label class="block text-sm font-semibold">Metode bayar<select name="method" class="{{ $input }}"><option value="cash">Tunai</option><option value="transfer" @selected(old('_modal') === $add && old('method') === 'transfer')>Transfer</option></select></label>
                        <p class="mt-2 rounded-lg bg-emerald-50 p-3 text-sm">Total pembelian: <strong data-total>Rp 0</strong></p>
                    </div>
                    <button class="w-full {{ $primary }}">Simpan</button>
                </form>
            </dialog>
            <dialog id="{{ $out }}" class="{{ $dialog }}" aria-labelledby="{{ $out }}-title">
                <div class="mb-3 flex justify-between gap-2"><h2 id="{{ $out }}-title" class="text-lg font-semibold">Barang Keluar</h2><button type="button" onclick="this.closest('dialog').close()" class="{{ $secondary }}">Tutup</button></div>
                <p class="mb-3 text-sm">{{ $item->name }} · Tersisa {{ $item->stock }} {{ $item->unit }}</p>
                <form method="POST" action="{{ route('owner.inventory.out', $item) }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="bulan" value="{{ $month }}">
                    <input type="hidden" name="_modal" value="{{ $out }}">@if ($errors->any() && old('_modal') === $out)<div role="alert" class="rounded-lg bg-red-50 p-2 text-sm text-red-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif<input type="hidden" name="rid" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <label class="block text-sm font-semibold">Jumlah keluar ({{ $item->unit }})<input name="qty" type="number" required min="1" max="{{ max(1, $item->stock) }}" value="{{ old('_modal') === $out ? old('qty', 1) : 1 }}" class="{{ $input }}"></label>
                    <label class="block text-sm font-semibold">Tanggal keluar<input name="moved_on" type="date" required max="{{ $today }}" value="{{ old('_modal') === $out ? old('moved_on', $today) : $today }}" class="{{ $input }}"></label>
                    <label class="block text-sm font-semibold">Untuk kamar<select name="room_id" class="{{ $input }}"><option value="">Umum / Kos</option>@foreach ($rooms as $room)<option value="{{ $room->id }}" @selected(old('_modal') === $out && old('room_id') == $room->id)>Kamar {{ $room->code }}</option>@endforeach</select></label>
                    <label class="block text-sm font-semibold">Alasan<select name="reason" class="{{ $input }}">@foreach ($reasons as $reason)<option @selected(old('_modal') === $out && old('reason') === $reason)>{{ $reason }}</option>@endforeach</select></label>
                    <label class="block text-sm font-semibold">Catatan (opsional)<input name="note" maxlength="80" value="{{ old('_modal') === $out ? old('note') : '' }}" class="{{ $input }}"></label>
                    <button class="w-full {{ $primary }}" @disabled($item->stock <= 0)>Simpan</button>
                </form>
            </dialog>
            <dialog id="{{ $edit }}" class="{{ $dialog }}" aria-labelledby="{{ $edit }}-title">
                <div class="mb-3 flex justify-between gap-2"><h2 id="{{ $edit }}-title" class="text-lg font-semibold">Ubah nama barang</h2><button type="button" onclick="this.closest('dialog').close()" class="{{ $secondary }}">Tutup</button></div>
                <form method="POST" action="{{ route('owner.inventory.update', $item) }}" class="space-y-3">@csrf @method('PUT') <input type="hidden" name="bulan" value="{{ $month }}">
                    <input type="hidden" name="_modal" value="{{ $edit }}">@if ($errors->any() && old('_modal') === $edit)<div role="alert" class="rounded-lg bg-red-50 p-2 text-sm text-red-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
                    <label class="block text-sm font-semibold">Nama barang<input name="name" maxlength="80" required value="{{ old('_modal') === $edit ? old('name', $item->name) : $item->name }}" class="{{ $input }}"></label>
                    <button class="w-full {{ $primary }}">Simpan</button>
                </form>
            </dialog>
        @endforeach
    @endif
    @foreach ($items as $item)
        <dialog id="delete-{{ $item->id }}" class="{{ $dialog }}" aria-labelledby="delete-title-{{ $item->id }}">
            <h2 id="delete-title-{{ $item->id }}" class="text-lg font-semibold">Hapus {{ $item->name }}?</h2>
            <p class="my-3 text-sm text-slate-600">Barang dan sisa stok ({{ $item->stock }} {{ $item->unit }}) dihapus dari daftar. Riwayat pembelian, pemakaian dan Buku Kas tetap tersimpan.</p>
            <form method="POST" action="{{ route('owner.inventory.destroy', $item) }}" class="flex justify-end gap-2">@csrf @method('DELETE') <input type="hidden" name="bulan" value="{{ $month }}">
                <button type="button" onclick="this.closest('dialog').close()" class="{{ $secondary }}">Batal</button>
                <button class="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white">Hapus barang</button>
            </form>
        </dialog>
    @endforeach
    <style>[aria-expanded="true"] > .inventory-chevron { transform: rotate(90deg); }</style>
    <script>
        document.addEventListener('click', event => {
            document.querySelectorAll('[data-item-menu][open]').forEach(menu => { if (!menu.contains(event.target)) menu.open = false; });
        });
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
