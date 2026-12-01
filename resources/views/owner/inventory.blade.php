@php
    use App\Support\Owner\Fmt;

    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
@endphp

<x-owner.layout title="Persediaan Barang" active="inventory">
    <div class="space-y-6">
        {{-- Header --}}
        <x-owner.header title="Persediaan Barang" subtitle="Catat stok perlengkapan kos, restok pembelian, dan pantau pengeluaran persediaan." />

        {{-- Notifikasi --}}
        @if (session('ok'))
            <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                <span>{{ session('ok') }}</span>
            </div>
        @endif

        @if (session('err'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('err') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- Ringkasan Statistik --}}
        <div class="grid gap-3 sm:grid-cols-3">
            <x-owner.stat label="Jenis barang" :value="$items->count() . ' item'" />
            <x-owner.stat label="Stok menipis / habis" :value="$low . ' item'" :hint="$low > 0 ? 'Perlu segera dibeli ulang' : 'Semua stok aman'" />
            <x-owner.stat label="Perkiraan nilai stok" :value="Fmt::rp($value)" />
        </div>

        {{-- Baris Cari & Tambah Barang Baru --}}
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <form method="GET" action="{{ route('owner.inventory') }}" class="flex w-full gap-2 sm:w-auto">
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama barang..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-72 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-navy transition hover:bg-slate-50">Cari</button>
                @if ($q !== '')
                    <a href="{{ route('owner.inventory') }}" class="rounded-lg px-3 py-2 text-xs font-medium text-slate-500 hover:text-navy">Reset</a>
                @endif
            </form>

            <button type="button" onclick="document.getElementById('box-new-item').classList.toggle('hidden')" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                <span>+ Tambah Barang Baru</span>
            </button>
        </div>

        {{-- Form Tambah Barang Baru --}}
        <div id="box-new-item" class="{{ $errors->any() ? '' : 'hidden' }} rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-sm font-bold text-navy">Tambah Jenis Barang Baru</h2>
                <button type="button" onclick="document.getElementById('box-new-item').classList.add('hidden')" class="text-xs text-slate-400 hover:text-slate-600">Tutup ✕</button>
            </div>

            <form method="POST" action="{{ route('owner.inventory.store') }}" class="grid gap-3.5 text-sm sm:grid-cols-5">
                @csrf
                <label class="sm:col-span-2">
                    <span class="mb-1 block text-xs font-semibold text-slate-700">Nama barang <span class="text-red-500">*</span></span>
                    <input name="name" required maxlength="80" value="{{ old('name') }}" placeholder="Mis. Lampu LED Philips 12W" class="{{ $in }}">
                </label>

                <label>
                    <span class="mb-1 block text-xs font-semibold text-slate-700">Satuan <span class="text-red-500">*</span></span>
                    <input name="unit" required maxlength="20" value="{{ old('unit', 'pcs') }}" placeholder="pcs / unit" class="{{ $in }}">
                </label>

                <label>
                    <span class="mb-1 block text-xs font-semibold text-slate-700">Stok awal</span>
                    <input type="number" name="initial" min="0" value="{{ old('initial', 0) }}" class="{{ $in }}">
                </label>

                <label>
                    <span class="mb-1 block text-xs font-semibold text-slate-700">Batas minimum</span>
                    <input type="number" name="min_stock" min="0" value="{{ old('min_stock', 2) }}" class="{{ $in }}">
                </label>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 sm:col-span-5">
                    <label class="flex items-center gap-2 text-xs text-slate-600">
                        <span>Lokasi simpan:</span>
                        <input name="location" maxlength="60" value="{{ old('location', 'Gudang') }}" placeholder="Gudang" class="w-44 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    </label>
                    <button class="rounded-lg bg-brand px-5 py-2 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                        Simpan Barang
                    </button>
                </div>
            </form>
        </div>

        {{-- Daftar Barang + Restok Cepat 1 Klik --}}
        <x-owner.card title="Daftar persediaan barang" note="Klik '+ Restok' untuk langsung mencatat pembelian barang baru (otomatis masuk pengeluaran Keuangan).">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Nama Barang</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Sisa Stok</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Harga Satuan Terakhir</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Status</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($items as $i)
                            @php $isLow = $i->stock <= $i->min_stock; @endphp
                            <tr class="transition {{ $isLow ? 'bg-red-50/40 hover:bg-red-50/70' : 'hover:bg-slate-50/60' }}">
                                <td class="px-4 py-3">
                                    <a href="{{ route('owner.inventory.show', $i) }}" class="font-semibold text-navy hover:text-brand-700">
                                        {{ $i->name }}
                                    </a>
                                    <div class="text-[11px] text-slate-400">
                                        {{ $i->location ? 'Lokasi: ' . $i->location . ' · ' : '' }}Min: {{ $i->min_stock }} {{ $i->unit }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold tabular-nums {{ $isLow ? 'text-red-700' : 'text-slate-800' }}">
                                    {{ $i->stock }} {{ $i->unit }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700 tabular-nums">
                                    {{ $i->last_cost ? Fmt::rp($i->last_cost) : '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <x-owner.badge :label="$i->status()" />
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" onclick="document.getElementById('restock-{{ $i->id }}').classList.toggle('hidden')" class="rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-100">
                                            + Restok
                                        </button>
                                        <a href="{{ route('owner.inventory.show', $i) }}" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:border-slate-300 hover:text-navy">
                                            Kelola
                                        </a>
                                    </div>
                                </td>
                            </tr>

                            {{-- Baris Form Restok Cepat (Hitung Otomatis & Masuk Keuangan) --}}
                            <tr id="restock-{{ $i->id }}" class="hidden bg-emerald-50/60">
                                <td colspan="5" class="px-4 py-3.5">
                                    <form method="POST" action="{{ route('owner.inventory.in', $i) }}" class="flex flex-wrap items-end gap-3 text-xs">
                                        @csrf
                                        <input type="hidden" name="as_expense" value="1">
                                        <input type="hidden" name="spent_on" value="{{ now('Asia/Jakarta')->toDateString() }}">

                                        <div class="w-full font-semibold text-emerald-900 sm:w-auto sm:pb-2">
                                            Beli Stok {{ $i->name }}:
                                        </div>

                                        <label>
                                            <span class="mb-1 block text-slate-600">Jumlah ({{ $i->unit }})</span>
                                            <input type="number" id="qty-{{ $i->id }}" name="qty" min="1" value="1" required oninput="calcRestock({{ $i->id }})" class="w-20 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                                        </label>

                                        <label>
                                            <span class="mb-1 block text-slate-600">Harga satuan (Rp)</span>
                                            <input type="number" id="unit-{{ $i->id }}" min="0" value="{{ $i->last_cost }}" placeholder="0" oninput="calcRestock({{ $i->id }})" class="w-32 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                                        </label>

                                        <label>
                                            <span class="mb-1 block font-semibold text-emerald-900">Total bayar (Rp)</span>
                                            <input type="number" id="total-{{ $i->id }}" name="total_cost" min="0" value="{{ $i->last_cost }}" placeholder="0" required class="w-36 rounded-lg border border-emerald-400 bg-white px-2.5 py-1.5 text-sm font-semibold text-navy">
                                        </label>

                                        <label>
                                            <span class="mb-1 block text-slate-600">Metode</span>
                                            <select name="method" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                                                <option value="cash">Tunai</option>
                                                <option value="transfer">Transfer</option>
                                            </select>
                                        </label>

                                        <button class="rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white transition hover:bg-emerald-700">
                                            Simpan &amp; Catat Pengeluaran
                                        </button>
                                        <button type="button" onclick="document.getElementById('restock-{{ $i->id }}').classList.add('hidden')" class="px-2 py-2 text-slate-500 hover:text-navy">
                                            Batal
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada data barang persediaan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>

        {{-- Riwayat Keluar Masuk Barang --}}
        <x-owner.card title="Riwayat keluar-masuk barang terbaru">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($moves as $m)
                            <tr class="hover:bg-slate-50/60">
                                <td class="whitespace-nowrap px-4 py-2.5 text-xs text-slate-500">
                                    {{ Fmt::date($m->created_at->copy()->timezone('Asia/Jakarta')) }}
                                </td>
                                <td class="px-4 py-2.5 font-medium text-navy">{{ $m->item->name }}</td>
                                <td class="whitespace-nowrap px-4 py-2.5 font-semibold tabular-nums {{ $m->delta > 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                    {{ $m->delta > 0 ? '+' : '' }}{{ $m->delta }} {{ $m->item->unit }}
                                </td>
                                <td class="px-4 py-2.5 text-xs text-slate-500">
                                    {{ $m->reason }}@if ($m->room) · Kamar {{ $m->room->code }}@endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-sm text-slate-500">Belum ada riwayat keluar-masuk barang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>
    </div>

    <script>
        function calcRestock(id) {
            const qty = parseInt(document.getElementById('qty-' + id)?.value || '0', 10);
            const unit = parseInt(document.getElementById('unit-' + id)?.value || '0', 10);
            const totalEl = document.getElementById('total-' + id);
            if (totalEl && !isNaN(qty) && !isNaN(unit)) {
                totalEl.value = qty * unit;
            }
        }
    </script>
</x-owner.layout>