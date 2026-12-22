@php
    use App\Support\Owner\Fmt;
    $t = $st['totals'];
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $tabs = [
        'semua' => 'Semua',
        'masuk' => 'Uang Masuk',
        'keluar' => 'Uang Keluar',
    ];
@endphp

<x-owner.layout title="Keuangan" active="finance">
    <x-owner.header title="Buku Kas" :subtitle="'Saldo awal: ' . Fmt::rp($st['opening'])">
        <a
            href="{{ route('owner.reports', request()->only(['bulan', 'tahun'])) }}"
            class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50"
        >
            Laporan & Excel
        </a>
    </x-owner.header>

    @if (session('ok'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('ok') }}</div>
    @endif
    @if (session('err'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ session('err') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc space-y-0.5 pl-5">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('owner._period', ['route' => 'owner.finance', 'p' => $p])

    {{-- Ringkasan Kas --}}
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border-2 border-brand/30 bg-brand-50/40 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-600">Saldo akhir kas</p>
            <p class="mt-1 text-2xl font-bold tracking-tight text-navy">{{ Fmt::rp($st['closing']) }}</p>
            <div class="mt-2 flex flex-wrap gap-x-3 border-t border-brand/15 pt-2 text-xs text-slate-600">
                <span>Tunai <strong class="text-slate-800">{{ Fmt::rp($t['cash']) }}</strong></span>
                <span>•</span>
                <span>Transfer <strong class="text-slate-800">{{ Fmt::rp($t['transfer']) }}</strong></span>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Pendapatan Sewa</p>
            <p class="mt-1 text-xl font-bold text-emerald-600">+ {{ Fmt::rp($t['rent']) }}</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Pengeluaran</p>
            <p class="mt-1 text-xl font-bold text-red-600">− {{ Fmt::rp($t['expense']) }}</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Keuntungan Bersih</p>
            <p class="mt-1 text-xl font-bold text-navy">{{ Fmt::rp($t['operating']) }}</p>
        </div>
    </div>

    {{-- Ringkasan Deposit --}}
    <div class="grid grid-cols-3 gap-3 rounded-xl border border-amber-200/80 bg-amber-50/50 px-4 py-3 text-sm">
        <div>
            <span class="block text-xs text-amber-800">Deposit Masuk</span>
            <span class="font-semibold text-amber-950">{{ Fmt::rp($t['deposit']) }}</span>
        </div>
        <div>
            <span class="block text-xs text-amber-800">Deposit Keluar</span>
            <span class="font-semibold text-amber-950">{{ Fmt::rp($t['refund']) }}</span>
        </div>
        <div>
            <span class="block text-xs text-amber-800">Deposit Dipegang</span>
            <span class="font-bold text-amber-950">{{ Fmt::rp($depositHeld) }}</span>
        </div>
    </div>

    {{-- Form Pengeluaran & Saldo Awal --}}
    <div class="grid gap-4 lg:grid-cols-2">
        <details id="pengeluaran" class="group rounded-xl border border-slate-200 bg-white shadow-sm" @if (request()->query('catat') === 'biaya' || session('open_form') || $errors->any()) open @endif>
            <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-sm font-semibold text-navy hover:bg-slate-50/70">
                <span>+ Catat Pengeluaran</span>
                <span class="text-xs font-normal text-slate-400 group-open:hidden">Buka</span>
                <span class="hidden text-xs font-normal text-slate-400 group-open:inline">Tutup</span>
            </summary>

            <form method="POST" action="{{ route('owner.expenses.store') }}" enctype="multipart/form-data" class="grid gap-3 border-t border-slate-100 p-4 text-sm sm:grid-cols-2">
                @csrf
                <input type="hidden" name="rid" value="{{ $rid }}">

                <label>
                    <span class="mb-1 block text-xs font-medium text-slate-700">Tanggal</span>
                    <input type="date" name="spent_on" value="{{ old('spent_on', now('Asia/Jakarta')->toDateString()) }}" required class="{{ $in }}">
                </label>

                <label>
                    <span class="mb-1 block text-xs font-medium text-slate-700">Kategori</span>
                    <select name="category" class="{{ $in }}">
                        @foreach ($categories as $c)
                            <option @selected(old('category') === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span class="mb-1 block text-xs font-medium text-slate-700">Jumlah (Rp)</span>
                    <input type="number" name="amount" min="1" inputmode="numeric" value="{{ old('amount') }}" required class="{{ $in }}">
                </label>

                <label>
                    <span class="mb-1 block text-xs font-medium text-slate-700">Metode</span>
                    <select name="method" class="{{ $in }}">
                        <option value="cash">Tunai</option>
                        <option value="transfer">Transfer</option>
                    </select>
                </label>

                <label class="sm:col-span-2">
                    <span class="mb-1 block text-xs font-medium text-slate-700">Keterangan</span>
                    <input name="description" maxlength="200" value="{{ old('description') }}" placeholder="mis. Ganti keran kamar mandi" class="{{ $in }}">
                </label>

                <label>
                    <span class="mb-1 block text-xs font-medium text-slate-700">Kamar (opsional)</span>
                    <select name="room_id" class="{{ $in }}">
                        <option value="">—</option>
                        @foreach ($rooms as $rm)
                            <option value="{{ $rm->id }}">{{ $rm->code }}</option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span class="mb-1 block text-xs font-medium text-slate-700">Foto Struk (opsional)</span>
                    <input type="file" name="photo" accept="image/jpeg,image/png,application/pdf" class="block w-full text-xs text-slate-500 file:mr-2 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-medium file:text-brand-700">
                </label>

                <div class="flex flex-wrap gap-2 pt-1 sm:col-span-2">
                    <button class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-700">Simpan</button>
                    <button name="again" value="1" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Simpan & Tambah Lagi</button>
                </div>
            </form>
        </details>

        <details class="group rounded-xl border border-slate-200 bg-white shadow-sm">
            <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-sm font-semibold text-navy hover:bg-slate-50/70">
                <div>
                    <span>Saldo Awal Kas</span>
                    @if ($opening['date'])
                        <span class="ml-1.5 text-xs font-normal text-slate-500">· {{ Fmt::rp($opening['balance']) }} ({{ Fmt::date(\Carbon\Carbon::parse($opening['date'])) }})</span>
                    @endif
                </div>
                <span class="text-xs font-normal text-slate-400 group-open:hidden">Ubah</span>
                <span class="hidden text-xs font-normal text-slate-400 group-open:inline">Tutup</span>
            </summary>

            <form method="POST" action="{{ route('owner.finance.opening') }}" class="grid gap-3 border-t border-slate-100 p-4 text-sm sm:grid-cols-2" onsubmit="return confirm('Simpan saldo awal? Transaksi sebelum tanggal ini tidak ikut dihitung.')">
                @csrf
                @method('PUT')

                <label>
                    <span class="mb-1 block text-xs font-medium text-slate-700">Saldo Kas (Rp)</span>
                    <input type="number" name="opening_balance" min="0" value="{{ $opening['balance'] }}" required class="{{ $in }}">
                </label>

                <label>
                    <span class="mb-1 block text-xs font-medium text-slate-700">Pada Tanggal</span>
                    <input type="date" name="opening_date" value="{{ $opening['date'] }}" required class="{{ $in }}">
                </label>

                <div class="sm:col-span-2">
                    <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Simpan Saldo Awal</button>
                </div>
            </form>
        </details>
    </div>

    {{-- Filter & Pencarian Mutasi --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100/80 p-1 text-xs font-medium">
            @foreach ($tabs as $k => $l)
                <a
                    href="{{ route('owner.finance', array_merge(request()->only(['bulan', 'tahun']), ['tab' => $k, 'q' => $q ?: null])) }}"
                    class="rounded-md px-3 py-1.5 transition {{ $tab === $k ? 'bg-white text-navy shadow-sm' : 'text-slate-600 hover:text-navy' }}"
                >
                    {{ $l }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('owner.finance') }}" class="flex w-full gap-2 sm:w-auto">
            @foreach (request()->only(['bulan', 'tahun']) as $k => $v)
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endforeach
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input
                type="search"
                name="q"
                value="{{ $q }}"
                placeholder="Cari keterangan, kategori, nomor..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm sm:w-64"
            >
            <button class="rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Cari</button>
        </form>
    </div>

    {{-- Tabel Mutasi Kas --}}
    <div x-data="{
        voidModal: false, voidUrl: '', voidTitle: '', voidNote: '',
        editPayModal: false, payUrl: '', payTitle: '', payDate: '', payRent: 0, payDeposit: 0, payMethod: 'transfer', payNote: '',
        editExpModal: false, expUrl: '', expDate: '', expCat: '', expAmount: 0, expMethod: 'cash', expDesc: '', expRoom: ''
    }">
        <x-owner.card title="Mutasi Kas">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Tanggal</th>
                            <th class="px-4 py-3 text-left font-semibold">Keterangan</th>
                            <th class="px-4 py-3 text-left font-semibold">Metode</th>
                            <th class="px-4 py-3 text-right font-semibold">Masuk</th>
                            <th class="px-4 py-3 text-right font-semibold">Keluar</th>
                            <th class="px-4 py-3 text-right font-semibold">Saldo</th>
                            <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        <tr class="bg-slate-50/50 text-slate-600">
                            <td class="whitespace-nowrap px-4 py-2.5 text-xs">{{ Fmt::date($p['from']) }}</td>
                            <td class="px-4 py-2.5 font-medium" colspan="4">Saldo awal periode</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right font-semibold text-slate-800">{{ Fmt::rp($st['opening']) }}</td>
                            <td></td>
                        </tr>

                        @forelse ($rows as $e)
                            <tr class="align-top transition hover:bg-slate-50/60 {{ $e['void'] ? 'bg-slate-50/40 text-slate-400' : '' }}">
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{{ Fmt::date($e['date'], 'j M Y') }}</td>

                                <td class="px-4 py-3">
                                    <div class="font-medium {{ $e['void'] ? 'line-through' : 'text-slate-800' }}">{{ $e['desc'] }}</div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs">
                                        @if ($e['void'])
                                            <span class="rounded bg-red-50 px-1.5 py-0.5 text-red-600">Dibatalkan: {{ $e['void_reason'] }}</span>
                                        @else
                                            <span class="text-slate-400">{{ $e['category'] }}</span>
                                            @if ($e['ref'])
                                                <span class="text-slate-300">•</span>
                                                @if ($e['url'])
                                                    <a href="{{ $e['url'] }}" target="_blank" class="font-medium text-brand-700 hover:underline">{{ $e['ref'] }}</a>
                                                @else
                                                    <span class="text-slate-500">{{ $e['ref'] }}</span>
                                                @endif
                                            @endif
                                        @endif
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                    @if ($e['method'] === 'cash')
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 font-medium text-slate-700">Tunai</span>
                                    @elseif ($e['method'])
                                        <span class="rounded-md bg-blue-50 px-2 py-0.5 font-medium text-blue-700">Transfer</span>
                                    @else
                                        —
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 text-right font-medium {{ $e['void'] ? '' : 'text-emerald-600' }}">
                                    {{ $e['in'] ? '+ ' . Fmt::rp($e['in']) : '—' }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 text-right font-medium {{ $e['void'] ? '' : 'text-red-600' }}">
                                    {{ $e['out'] ? '− ' . Fmt::rp($e['out']) : '—' }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold {{ $e['void'] ? '' : 'text-slate-800' }}">
                                    {{ $e['void'] ? '—' : Fmt::rp($e['balance']) }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    @if (! $e['void'] && $e['payment_id'])
                                        <div class="flex items-center justify-end gap-2.5">
                                            <button
                                                type="button"
                                                @click="
                                                    editPayModal = true;
                                                    payUrl = '{{ route('owner.payments.update', $e['payment_id']) }}';
                                                    payTitle = @js($e['desc']);
                                                    payDate = '{{ $e['raw_date'] ?? '' }}';
                                                    payRent = {{ (int) ($e['raw_rent'] ?? 0) }};
                                                    payDeposit = {{ (int) ($e['raw_deposit'] ?? 0) }};
                                                    payMethod = '{{ $e['method'] ?? 'transfer' }}';
                                                    payNote = @js($e['raw_note'] ?? '');
                                                "
                                                class="text-xs font-semibold text-brand-700 transition hover:underline"
                                            >
                                                Edit
                                            </button>
                                            <span class="text-slate-200">|</span>
                                            <button
                                                type="button"
                                                @click="voidModal = true; voidUrl = '{{ route('owner.payments.void', $e['payment_id']) }}'; voidTitle = 'Batalkan Pembayaran'; voidNote = 'Tagihan terkait akan kembali berstatus belum lunas.'"
                                                class="text-xs font-medium text-slate-400 transition hover:text-red-600"
                                            >
                                                Batalkan
                                            </button>
                                        </div>
                                    @elseif (! $e['void'] && $e['expense_id'])
                                        <div class="flex items-center justify-end gap-2.5">
                                            @if ($e['has_photo'] ?? false)
                                                <a href="{{ route('owner.expenses.file', $e['expense_id']) }}" target="_blank" class="text-xs font-medium text-slate-600 hover:underline">Foto Struk</a>
                                                <span class="text-slate-200">|</span>
                                            @endif
                                            <button
                                                type="button"
                                                @click="
                                                    editExpModal = true;
                                                    expUrl = '{{ route('owner.expenses.update', $e['expense_id']) }}';
                                                    expDate = '{{ $e['raw_date'] ?? '' }}';
                                                    expCat = @js($e['category']);
                                                    expAmount = {{ (int) ($e['raw_amount'] ?? $e['out']) }};
                                                    expMethod = '{{ $e['method'] ?? 'cash' }}';
                                                    expDesc = @js($e['raw_desc'] ?? '');
                                                    expRoom = '{{ $e['raw_room_id'] ?? '' }}';
                                                "
                                                class="text-xs font-semibold text-brand-700 transition hover:underline"
                                            >
                                                Edit
                                            </button>
                                            <span class="text-slate-200">|</span>
                                            <button
                                                type="button"
                                                @click="voidModal = true; voidUrl = '{{ route('owner.expenses.void', $e['expense_id']) }}'; voidTitle = 'Batalkan Pengeluaran'; voidNote = 'Transaksi pengeluaran ini akan ditandai batal dan saldo kas disesuaikan kembali.'"
                                                class="text-xs font-medium text-slate-400 transition hover:text-red-600"
                                            >
                                                Batalkan
                                            </button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada transaksi pada periode ini.</td>
                            </tr>
                        @endforelse

                        <tr class="border-t-2 border-slate-200 bg-slate-50 font-semibold">
                            <td class="px-4 py-3 text-slate-700" colspan="3">Total periode</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-emerald-600">+ {{ Fmt::rp($t['in']) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-red-600">− {{ Fmt::rp($t['out']) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-base text-navy">{{ Fmt::rp($st['closing']) }}</td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-owner.card>

        {{-- Modal Edit Pembayaran Masuk --}}
        <div
            x-show="editPayModal"
            x-cloak
            @keydown.escape.window="editPayModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-2xs"
        >
            <div @click.outside="editPayModal = false" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-navy">Edit Pembayaran Masuk</h3>
                        <p class="mt-0.5 text-xs text-slate-500" x-text="payTitle"></p>
                    </div>
                    <button type="button" @click="editPayModal = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-navy">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" :action="payUrl" class="mt-4 grid gap-3.5 text-sm sm:grid-cols-2">
                    @csrf
                    @method('PUT')

                    <label>
                        <span class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Bayar</span>
                        <input type="date" name="paid_on" x-model="payDate" required class="{{ $in }}">
                    </label>

                    <label>
                        <span class="mb-1 block text-xs font-semibold text-slate-700">Metode Pembayaran</span>
                        <select name="method" x-model="payMethod" class="{{ $in }}">
                            <option value="transfer">Transfer</option>
                            <option value="cash">Tunai</option>
                        </select>
                    </label>

                    <label>
                        <span class="mb-1 block text-xs font-semibold text-slate-700">Nominal Sewa (Rp)</span>
                        <input type="number" name="rent_amount" min="0" x-model="payRent" required class="{{ $in }}">
                    </label>

                    <label>
                        <span class="mb-1 block text-xs font-semibold text-slate-700">Nominal Deposit (Rp)</span>
                        <input type="number" name="deposit_amount" min="0" x-model="payDeposit" required class="{{ $in }}">
                    </label>

                    <label class="sm:col-span-2">
                        <span class="mb-1 block text-xs font-semibold text-slate-700">Catatan (opsional)</span>
                        <input name="note" maxlength="200" x-model="payNote" placeholder="Catatan pembayaran" class="{{ $in }}">
                    </label>

                    <div class="flex items-center justify-end gap-2 pt-2 sm:col-span-2">
                        <button type="button" @click="editPayModal = false" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Batal
                        </button>
                        <button class="rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-brand-700">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Pengeluaran --}}
        <div
            x-show="editExpModal"
            x-cloak
            @keydown.escape.window="editExpModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-2xs"
        >
            <div @click.outside="editExpModal = false" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-navy">Edit Pengeluaran</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Perbarui detail transaksi pengeluaran kas.</p>
                    </div>
                    <button type="button" @click="editExpModal = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-navy">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" :action="expUrl" enctype="multipart/form-data" class="mt-4 grid gap-3.5 text-sm sm:grid-cols-2">
                    @csrf
                    @method('PUT')

                    <label>
                        <span class="mb-1 block text-xs font-semibold text-slate-700">Tanggal</span>
                        <input type="date" name="spent_on" x-model="expDate" required class="{{ $in }}">
                    </label>

                    <label>
                        <span class="mb-1 block text-xs font-semibold text-slate-700">Kategori</span>
                        <select name="category" x-model="expCat" class="{{ $in }}">
                            @foreach ($categories as $c)
                                <option value="{{ $c }}">{{ $c }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label>
                        <span class="mb-1 block text-xs font-semibold text-slate-700">Jumlah (Rp)</span>
                        <input type="number" name="amount" min="1" x-model="expAmount" required class="{{ $in }}">
                    </label>

                    <label>
                        <span class="mb-1 block text-xs font-semibold text-slate-700">Metode</span>
                        <select name="method" x-model="expMethod" class="{{ $in }}">
                            <option value="cash">Tunai</option>
                            <option value="transfer">Transfer</option>
                        </select>
                    </label>

                    <label class="sm:col-span-2">
                        <span class="mb-1 block text-xs font-semibold text-slate-700">Keterangan</span>
                        <input name="description" maxlength="200" x-model="expDesc" class="{{ $in }}">
                    </label>

                    <label>
                        <span class="mb-1 block text-xs font-semibold text-slate-700">Kamar (opsional)</span>
                        <select name="room_id" x-model="expRoom" class="{{ $in }}">
                            <option value="">—</option>
                            @foreach ($rooms as $rm)
                                <option value="{{ $rm->id }}">{{ $rm->code }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label>
                        <span class="mb-1 block text-xs font-semibold text-slate-700">Ganti Foto Struk</span>
                        <input type="file" name="photo" accept="image/jpeg,image/png,application/pdf" class="block w-full text-xs text-slate-500 file:mr-2 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-medium file:text-brand-700">
                    </label>

                    <div class="flex items-center justify-end gap-2 pt-2 sm:col-span-2">
                        <button type="button" @click="editExpModal = false" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Batal
                        </button>
                        <button class="rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-brand-700">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Konfirmasi Pembatalan --}}
        <div
            x-show="voidModal"
            x-cloak
            @keydown.escape.window="voidModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-2xs"
        >
            <div @click.outside="voidModal = false" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-navy" x-text="voidTitle"></h3>
                        <p class="mt-1 text-xs text-slate-500" x-text="voidNote"></p>
                    </div>
                    <button type="button" @click="voidModal = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-navy">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" :action="voidUrl" class="mt-4 space-y-4">
                    @csrf
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-slate-700">Alasan pembatalan <span class="text-red-500">*</span></span>
                        <input name="reason" required maxlength="200" placeholder="Mis. Salah nominal atau transaksi percobaan" class="{{ $in }}">
                    </label>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button type="button" @click="voidModal = false" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Tutup
                        </button>
                        <button class="rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-red-700">
                            Ya, Batalkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-owner.layout>