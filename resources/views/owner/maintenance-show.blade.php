@php
    use App\Support\Owner\Fmt;

    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $canDelete = ! $rec->charge_deposit && ($rec->cost ?? 0) === 0 && $used->isEmpty() && $expenses->where('status', '!=', 'void')->isEmpty();
@endphp

<x-owner.layout :title="$rec->code()" active="maintenance">
    <div class="space-y-6">
        {{-- Breadcrumb & Header --}}
        <div>
            <a href="{{ route('owner.maintenance') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                <span>Kembali ke Daftar Pemeliharaan</span>
            </a>

            <div class="mt-2">
                <x-owner.header :title="$rec->title" :subtitle="$rec->code() . ' · Kamar ' . $rec->room->code . ' · ' . $rec->category">
                    <x-owner.badge :label="$rec->statusLabel()" />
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

        @if (session('err'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('err') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
            </div>
        @endif

        <div class="grid gap-5 lg:grid-cols-2">
            {{-- 1. RINCIAN KELUHAN --}}
            <x-owner.card title="Rincian keluhan">
                <dl class="divide-y divide-slate-100 px-5 py-2 text-sm">
                    <div class="grid grid-cols-3 gap-2 py-2.5">
                        <dt class="text-xs font-medium text-slate-500">Dilaporkan</dt>
                        <dd class="col-span-2 font-medium text-slate-800">
                            {{ Fmt::date($rec->reported_on) }} · {{ $rec->reported_by_type === 'tenant' ? 'Penghuni' : 'Pengelola' }}
                        </dd>
                    </div>

                    <div class="grid grid-cols-3 gap-2 py-2.5">
                        <dt class="text-xs font-medium text-slate-500">Penghuni</dt>
                        <dd class="col-span-2 font-medium text-slate-800">
                            @if ($rec->rental)
                                <a href="{{ route('owner.tenants.show', $rec->rental->tenant_id) }}" class="text-brand-700 hover:underline">
                                    {{ $rec->rental->tenant->name }}
                                </a>
                            @else
                                <span class="text-slate-400">Kamar kosong</span>
                            @endif
                        </dd>
                    </div>

                    <div class="grid grid-cols-3 gap-2 py-2.5">
                        <dt class="text-xs font-medium text-slate-500">Keterangan</dt>
                        <dd class="col-span-2 leading-relaxed text-slate-700">{{ $rec->description ?: '—' }}</dd>
                    </div>

                    <div class="grid grid-cols-3 gap-2 py-2.5">
                        <dt class="text-xs font-medium text-slate-500">Foto keluhan</dt>
                        <dd class="col-span-2 flex flex-wrap gap-2">
                            @forelse (($rec->photos ?? []) as $i => $p)
                                <a href="{{ route('owner.maintenance.photo', [$rec, $i]) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-brand-700 transition hover:bg-slate-50">
                                    Lihat Foto {{ $i + 1 }} →
                                </a>
                            @empty
                                <span class="text-xs text-slate-400">Tidak ada foto dilampirkan.</span>
                            @endforelse
                        </dd>
                    </div>

                    @if ($rec->started_on || $rec->completed_on)
                        <div class="grid grid-cols-3 gap-2 py-2.5">
                            <dt class="text-xs font-medium text-slate-500">Waktu pengerjaan</dt>
                            <dd class="col-span-2 text-xs text-slate-600">
                                Mulai: <strong>{{ $rec->started_on ? Fmt::date($rec->started_on) : '—' }}</strong>
                                @if ($rec->completed_on)
                                    · Selesai: <strong class="text-emerald-700">{{ Fmt::date($rec->completed_on) }}</strong>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            </x-owner.card>

            {{-- 2. TINDAKAN & BARANG / JASA --}}
            <x-owner.card title="Tindakan perbaikan" note="Ambil dari stok gudang atau tulis sendiri barang/jasa yang digunakan.">
                <div class="space-y-5 p-5 text-sm">
                    @if ($rec->status === 'reported')
                        <form method="POST" action="{{ route('owner.maintenance.transition', [$rec, 'start']) }}" class="space-y-4" id="approve-maint-form">
                            @csrf
                            <input type="hidden" name="rid" value="{{ $rid }}">

                            {{-- Pilihan Mode: Stok Gudang vs Input Manual / Jasa --}}
                            <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                                <label class="cursor-pointer">
                                    <input type="radio" name="source" value="stock" class="peer sr-only" @checked(old('source', 'stock') === 'stock') onchange="toggleMaintSource('stock')">
                                    <span class="block rounded-lg py-2 text-center text-slate-600 transition peer-checked:bg-white peer-checked:text-navy peer-checked:shadow-2xs">
                                        Dari Stok Gudang
                                    </span>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="source" value="manual" class="peer sr-only" @checked(old('source') === 'manual') onchange="toggleMaintSource('manual')">
                                    <span class="block rounded-lg py-2 text-center text-slate-600 transition peer-checked:bg-white peer-checked:text-navy peer-checked:shadow-2xs">
                                        Beli barang / jasa
                                    </span>
                                </label>
                            </div>

                            {{-- PANEL A: AMBIL DARI STOK --}}
                            <div id="panel-stock" class="grid gap-3 sm:grid-cols-3 {{ old('source') === 'manual' ? 'hidden' : '' }}">
                                <label class="sm:col-span-2">
                                    <span class="mb-1.5 block text-xs font-semibold text-slate-700">Barang dari stok (opsional)</span>
                                    <select name="item_id" class="{{ $in }}">
                                        <option value="">— Tanpa ambil barang stok —</option>
                                        @foreach ($items as $it)
                                            <option value="{{ $it->id }}" data-price="{{ $it->last_cost }}" @selected(old('item_id') == $it->id)>
                                                {{ $it->name }} (Stok: {{ $it->stock }} {{ $it->unit }}{{ $it->last_cost ? ' · ' . Fmt::rp($it->last_cost) : '' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </label>

                                <label>
                                    <span class="mb-1.5 block text-xs font-semibold text-slate-700">Jumlah</span>
                                    <input type="number" name="qty" min="1" value="{{ old('qty', 1) }}" class="{{ $in }}">
                                </label>
                            </div>

                            {{-- PANEL B: TULIS SENDIRI BARANG / JASA --}}
                            <div id="panel-manual" class="space-y-3 {{ old('source') === 'manual' ? '' : 'hidden' }}">
                                <label class="block">
                                    <span class="mb-1.5 block text-xs font-semibold text-slate-700">Nama barang / jasa servis</span>
                                    <input type="text" name="manual_name" value="{{ old('manual_name') }}" maxlength="100" placeholder="Mis. Jasa servis AC / Beli keran air" class="{{ $in }}">
                                </label>

                                <div class="grid gap-3 sm:grid-cols-3">
                                    <label>
                                        <span class="mb-1.5 block text-xs font-semibold text-slate-700">Jumlah</span>
                                        <input type="number" name="manual_qty" min="1" value="{{ old('manual_qty', 1) }}" class="{{ $in }}">
                                    </label>
                                    <label>
                                        <span class="mb-1.5 block text-xs font-semibold text-slate-700">Unit / Satuan</span>
                                        <input type="text" name="manual_unit" value="{{ old('manual_unit', 'unit') }}" maxlength="20" placeholder="unit / pcs / kali" class="{{ $in }}">
                                    </label>
                                    <label>
                                        <span class="mb-1.5 block text-xs font-semibold text-slate-700">Harga satuan (Rp)</span>
                                        <input type="number" name="manual_price" min="0" value="{{ old('manual_price') }}" placeholder="50000" class="{{ $in }}">
                                    </label>
                                </div>
                                <p class="text-[11px] text-slate-400">Total biaya otomatis dicatat sebagai pengeluaran perbaikan di menu Keuangan.</p>
                            </div>

                            <fieldset class="space-y-2 rounded-lg border border-slate-200 p-3">
                                <legend class="px-1 font-semibold">Siapa menanggung biaya?</legend>
                                <label class="flex items-center gap-2"><input type="radio" name="charge_deposit" value="0" @checked(!old('charge_deposit'))> Ditanggung kos (deposit tetap utuh)</label>
                                @if ($rec->rental && in_array($rec->rental->status, ['active', 'pending_checkout'], true))
                                    <label class="flex items-center gap-2"><input type="radio" name="charge_deposit" value="1" @checked(old('charge_deposit'))> Potong deposit penghuni</label>
                                    <p class="text-xs text-slate-600">Perkiraan biaya barang/jasa: <strong id="maint-estimate">Rp 0</strong>. Potongan mengikuti harga saat barang dipakai.</p>
                                @else
                                    <p class="text-xs text-slate-500">Tidak ada sewa aktif untuk dipotong depositnya.</p>
                                @endif
                            </fieldset>
                            <div class="pt-1">
                                <button class="rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                                    Setujui &amp; Mulai Dikerjakan
                                </button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('owner.maintenance.transition', [$rec, 'cancel']) }}" onsubmit="return confirm('Tolak / batalkan pengajuan perbaikan ini?')" class="border-t border-slate-100 pt-3">
                            @csrf
                            <button class="text-xs font-medium text-red-600 hover:underline">Tolak / Batalkan Pengajuan</button>
                        </form>

                    @elseif ($rec->status === 'in_progress')
                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-xs text-amber-900">
                            Perbaikan sedang dikerjakan. Klik tombol di bawah jika pekerjaan sudah beres.
                        </div>

                        <form method="POST" action="{{ route('owner.maintenance.transition', [$rec, 'complete']) }}" onsubmit="return confirm('Tandai perbaikan ini sudah selesai?')">
                            @csrf
                            <button class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-emerald-700 sm:w-auto">
                                ✓ Tandai Perbaikan Selesai
                            </button>
                        </form>

                        @if ($items->isNotEmpty())
                            <details class="border-t border-slate-100 pt-3">
                                <summary class="cursor-pointer text-xs font-semibold text-slate-600 hover:text-navy">+ Ambil barang tambahan dari stok</summary>
                                <form method="POST" action="{{ route('owner.maintenance.use', $rec) }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                                    @csrf
                                    <input type="hidden" name="rid" value="{{ $rid }}">
                                    <label class="sm:col-span-2">
                                        <select name="item_id" required class="{{ $in }}">
                                            @foreach ($items as $it)
                                                <option value="{{ $it->id }}">
                                                    {{ $it->name }} (Stok: {{ $it->stock }} {{ $it->unit }}{{ $it->last_cost ? ' · ' . Fmt::rp($it->last_cost) : '' }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <div class="flex gap-2">
                                        <input type="number" name="qty" min="1" value="1" required class="{{ $in }}">
                                        <button class="shrink-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-navy hover:bg-slate-50">Pakai</button>
                                    </div>
                                </form>
                            </details>
                        @endif

                    @else
                        <div class="rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600">
                            Tiket perbaikan ini telah berstatus <strong>{{ $rec->statusLabel() }}</strong>.
                        </div>
                    @endif

                    @if ($rec->charge_deposit !== null)
                        <div class="rounded-lg bg-slate-50 p-3 text-sm">
                            <strong>{{ $rec->charge_deposit ? 'Dibebankan ke deposit' : 'Ditanggung kos' }}</strong>
                            @if ($rec->charge_deposit)
                                <p>{{ Fmt::rp(\App\Support\Finance\MaintenanceDeposit::amount($rec)) }} · {{ $rec->status === 'cancelled' ? 'Tiket dibatalkan; tidak dipotong' : 'Diperhitungkan saat checkout' }}</p>
                            @endif
                        </div>
                    @endif
                    {{-- Ringkasan Barang Stok / Jasa Manual yang Digunakan --}}
                    @if ($used->isNotEmpty() || $rec->vendor || $rec->cost > 0)
                        <div class="space-y-2 border-t border-slate-100 pt-4">
                            <div class="text-xs font-semibold text-navy">Rincian barang / jasa digunakan:</div>

                            @if ($rec->vendor || $rec->cost > 0)
                                <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-xs">
                                    <span class="font-medium text-slate-800">{{ $rec->vendor ?: 'Jasa / pembelian perbaikan' }}</span>
                                    @if ($rec->cost > 0)
                                        <span class="font-semibold text-navy">{{ Fmt::rp($rec->cost) }}</span>
                                    @endif
                                </div>
                            @endif

                            @if ($used->isNotEmpty())
                                <table class="w-full text-xs">
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($used as $u)
                                            <tr>
                                                <td class="py-1.5 font-medium text-slate-800">{{ $u->displayName() }}</td>
                                                <td class="py-1.5 text-slate-500">
                                                    {{ $u->unit_cost !== null ? Fmt::rp($u->unit_cost) . ' / ' . $u->displayUnit() : '' }}
                                                </td>
                                                <td class="py-1.5 text-right font-semibold text-navy">
                                                    {{ abs($u->delta) }} {{ $u->displayUnit() }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    @endif
                </div>
            </x-owner.card>
        </div>

        {{-- 3. HAPUS TIKET PEMELIHARAAN --}}
        <x-owner.card title="Hapus tiket pemeliharaan" note="Menghapus tiket beserta foto lampirannya dari riwayat kamar.">
            <div class="flex flex-wrap items-center justify-between gap-4 p-5 text-sm">
                @if ($canDelete)
                    <p class="text-xs text-slate-600">Tiket <strong>{{ $rec->code() }}</strong> tidak memiliki transaksi biaya aktif atau pemakaian stok barang dan aman dihapus permanen.</p>
                    <form method="POST" action="{{ route('owner.maintenance.destroy', $rec) }}" onsubmit="return confirm('Hapus tiket pemeliharaan {{ $rec->code() }} secara permanen?')">
                        @csrf
                        @method('DELETE')
                        <button class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                            Hapus Tiket {{ $rec->code() }}
                        </button>
                    </form>
                @else
                    <p class="text-xs text-slate-500">Tiket ini tidak dapat dihapus karena memiliki catatan biaya aktif di Keuangan atau riwayat pemakaian stok persediaan.</p>
                @endif
            </div>
        </x-owner.card>
    </div>

    <script>
        const approveForm = document.getElementById('approve-maint-form');
        function updateMaintEstimate() {
            if (!approveForm) return;
            const dst = document.getElementById('maint-estimate');
            if (!dst) return;
            const manual = approveForm.querySelector('[name=source]:checked')?.value === 'manual';
            const amount = manual
                ? Number(approveForm.elements.manual_price.value || 0) * Number(approveForm.elements.manual_qty.value || 0)
                : Number(approveForm.elements.item_id.selectedOptions[0]?.dataset.price || 0) * Number(approveForm.elements.qty.value || 0);
            dst.textContent = 'Rp ' + amount.toLocaleString('id-ID');
        }
        approveForm?.addEventListener('input', updateMaintEstimate);
        approveForm?.addEventListener('change', updateMaintEstimate);
        updateMaintEstimate();
        function toggleMaintSource(mode) {
            document.getElementById('panel-stock')?.classList.toggle('hidden', mode !== 'stock');
            document.getElementById('panel-manual')?.classList.toggle('hidden', mode !== 'manual');
        }
    </script>
</x-owner.layout>