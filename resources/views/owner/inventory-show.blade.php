@php
    use App\Support\Owner\Fmt;

    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'mb-1 block text-xs font-semibold text-slate-700';
@endphp

<x-owner.layout :title="$item->name" active="inventory">
    <div class="space-y-6">
        {{-- Breadcrumb & Header --}}
        <div>
            <a href="{{ route('owner.inventory') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                <span>Kembali ke Persediaan Barang</span>
            </a>

            <div class="mt-2">
                <x-owner.header
                    :title="$item->name"
                    :subtitle="'Sisa stok: ' . $item->stock . ' ' . $item->unit . ' · Batas minimum: ' . $item->min_stock . ($item->location ? ' · Lokasi: ' . $item->location : '')"
                >
                    <x-owner.badge :label="$item->status()" />
                </x-owner.header>
            </div>
        </div>

        {{-- Notifikasi --}}
        @if (session('ok'))
            <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                <span>{{ session('ok') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
            </div>
        @endif

        {{-- 3 Kartu Aksi Utama --}}
        <div class="grid gap-5 lg:grid-cols-3">
            {{-- 1. Beli / Tambah Stok --}}
            <x-owner.card title="Beli / tambah stok" note="Otomatis masuk pengeluaran Keuangan jika dicentang.">
                <form method="POST" action="{{ route('owner.inventory.in', $item) }}" class="space-y-3 p-5 text-sm">
                    @csrf
                    <input type="hidden" name="rid" value="{{ $rid }}">

                    <div class="grid grid-cols-2 gap-3">
                        <label>
                            <span class="{{ $lbl }}">Jumlah ({{ $item->unit }})</span>
                            <input type="number" id="show-qty" name="qty" min="1" value="1" required oninput="calcShowTotal()" class="{{ $in }}">
                        </label>
                        <label>
                            <span class="{{ $lbl }}">Harga satuan (Rp)</span>
                            <input type="number" id="show-unit" min="0" value="{{ $item->last_cost }}" placeholder="0" oninput="calcShowTotal()" class="{{ $in }}">
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <label>
                            <span class="{{ $lbl }}">Total harga (Rp)</span>
                            <input type="number" id="show-total" name="total_cost" min="0" value="{{ $item->last_cost }}" class="{{ $in }} font-semibold text-navy">
                        </label>
                        <label>
                            <span class="{{ $lbl }}">Metode bayar</span>
                            <select name="method" class="{{ $in }}">
                                <option value="cash">Tunai</option>
                                <option value="transfer">Transfer</option>
                            </select>
                        </label>
                    </div>

                    <label class="block">
                        <span class="{{ $lbl }}">Tanggal pembelian</span>
                        <input type="date" name="spent_on" value="{{ now('Asia/Jakarta')->toDateString() }}" required class="{{ $in }}">
                    </label>

                    <label class="flex items-center gap-2 pt-1 text-xs font-medium text-slate-700">
                        <input type="checkbox" name="as_expense" value="1" checked class="rounded border-slate-300 text-brand focus:ring-brand">
                        <span>Catat otomatis sebagai pengeluaran di Keuangan</span>
                    </label>

                    <button class="w-full rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                        + Tambah Stok
                    </button>
                </form>
            </x-owner.card>

            {{-- 2. Pakai / Kurangi Stok --}}
            <x-owner.card title="Pakai / kurangi stok" note="Untuk pemakaian langsung di luar tiket pemeliharaan.">
                <form method="POST" action="{{ route('owner.inventory.out', $item) }}" class="space-y-3 p-5 text-sm">
                    @csrf
                    <input type="hidden" name="rid" value="{{ $rid }}x">

                    <div class="grid grid-cols-2 gap-3">
                        <label>
                            <span class="{{ $lbl }}">Jumlah dipakai</span>
                            <input type="number" name="qty" min="1" value="1" required class="{{ $in }}">
                        </label>
                        <label>
                            <span class="{{ $lbl }}">Untuk kamar</span>
                            <select name="room_id" class="{{ $in }}">
                                <option value="">Umum / Kos</option>
                                @foreach ($rooms as $rm)
                                    <option value="{{ $rm->id }}">Kamar {{ $rm->code }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <label class="block">
                        <span class="{{ $lbl }}">Keterangan / alasan</span>
                        <select name="reason" class="{{ $in }}">
                            @foreach ($reasons as $rs)
                                <option>{{ $rs }}</option>
                            @endforeach
                        </select>
                    </label>

                    <button class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-navy transition hover:border-brand hover:bg-slate-50">
                        Kurangi Stok
                    </button>
                </form>
            </x-owner.card>

            {{-- 3. Koreksi Stok & Ubah Info Barang --}}
            <x-owner.card title="Koreksi fisik & pengaturan">
                <div class="space-y-4 p-5 text-sm">
                    <form method="POST" action="{{ route('owner.inventory.adjust', $item) }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="rid" value="{{ $rid }}y">
                        <div class="grid grid-cols-2 gap-2.5">
                            <label>
                                <span class="{{ $lbl }}">Stok fisik asli</span>
                                <input type="number" name="counted" min="0" value="{{ $item->stock }}" required class="{{ $in }}">
                            </label>
                            <label>
                                <span class="{{ $lbl }}">Alasan koreksi</span>
                                <input name="reason" required maxlength="120" placeholder="Hitung ulang" class="{{ $in }}">
                            </label>
                        </div>
                        <button class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-navy transition hover:bg-slate-50">
                            Sesuaikan Jumlah Stok
                        </button>
                    </form>

                    <form method="POST" action="{{ route('owner.inventory.update', $item) }}" class="space-y-3 border-t border-slate-100 pt-4">
                        @csrf
                        @method('PUT')
                        <div class="text-xs font-semibold text-slate-500">Pengaturan barang</div>
                        <div class="grid grid-cols-3 gap-2">
                            <label>
                                <span class="{{ $lbl }}">Satuan</span>
                                <input name="unit" value="{{ $item->unit }}" class="{{ $in }}">
                            </label>
                            <label>
                                <span class="{{ $lbl }}">Minimum</span>
                                <input type="number" name="min_stock" min="0" value="{{ $item->min_stock }}" class="{{ $in }}">
                            </label>
                            <label>
                                <span class="{{ $lbl }}">Lokasi</span>
                                <input name="location" value="{{ $item->location }}" class="{{ $in }}">
                            </label>
                        </div>
                        <button class="w-full rounded-lg bg-navy px-3 py-2 text-xs font-semibold text-white transition hover:bg-navy-800">
                            Simpan Pengaturan Barang
                        </button>
                    </form>
                </div>
            </x-owner.card>
        </div>

        {{-- Riwayat Mutasi Barang Ini --}}
        <x-owner.card title="Riwayat keluar-masuk barang ini">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Waktu</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Perubahan</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Sisa Stok</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Keterangan</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($moves as $m)
                            <tr class="hover:bg-slate-50/60">
                                <td class="whitespace-nowrap px-4 py-2.5 text-xs text-slate-500">
                                    {{ Fmt::date($m->created_at->copy()->timezone('Asia/Jakarta'), 'j M Y H:i') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-2.5 font-semibold tabular-nums {{ $m->delta > 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                    {{ $m->delta > 0 ? '+' : '' }}{{ $m->delta }} {{ $item->unit }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-2.5 font-medium text-navy tabular-nums">
                                    {{ $m->stock_after }} {{ $item->unit }}
                                </td>
                                <td class="px-4 py-2.5 text-xs text-slate-600">
                                    {{ $m->reason }}
                                    @if ($m->room) · Kamar {{ $m->room->code }} @endif
                                    @if ($m->record) · <a href="{{ route('owner.maintenance.show', $m->record) }}" class="font-semibold text-brand-700 hover:underline">{{ $m->record->code() }}</a> @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-2.5 text-xs text-slate-500">{{ $m->user->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-sm text-slate-500">Belum ada riwayat keluar-masuk untuk barang ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>
    </div>

    <script>
        function calcShowTotal() {
            const qty = parseInt(document.getElementById('show-qty')?.value || '0', 10);
            const unit = parseInt(document.getElementById('show-unit')?.value || '0', 10);
            const totalEl = document.getElementById('show-total');
            if (totalEl && !isNaN(qty) && !isNaN(unit)) {
                totalEl.value = qty * unit;
            }
        }
    </script>
</x-owner.layout>