@php
    use App\Support\Owner\Fmt;
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-base text-slate-800 placeholder:text-slate-400 transition sm:text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'mb-1.5 block text-xs font-semibold text-slate-700';
    $draft = $c->status === 'draft';
    $ended = $rental->status === 'ended';
@endphp

<x-owner.layout :title="'Keluar — ' . $rental->tenant->name" active="tenants">
    <div class="space-y-6">
        <div>
            <a href="{{ route('owner.tenants.show', $rental->tenant_id) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                <span>Kembali ke {{ $rental->tenant->name }}</span>
            </a>

            <div class="mt-2">
                <x-owner.header :title="'Keluar kamar & deposit'" :subtitle="$rental->tenant->name . ' · Kamar ' . $rental->room->code . ' · Deposit awal ' . Fmt::rp($calc['deposit'])">
                    <x-owner.badge :label="$draft ? 'Proses Keluar' : 'Selesai'" />
                </x-owner.header>
            </div>
        </div>

        @if ($draft)
            <nav aria-label="Langkah keluar kamar" class="grid grid-cols-2 gap-2 rounded-xl border border-slate-200 bg-white p-3 text-sm font-semibold text-brand-700 lg:grid-cols-4">
                @foreach (['periksa' => 'Periksa kamar', 'kerusakan' => 'Cek kerusakan', 'hitung' => 'Cek deposit', 'selesai' => 'Selesaikan'] as $id => $step)
                    <a href="#{{ $id }}" class="flex min-h-11 items-center gap-2 rounded-lg px-2 hover:bg-brand-50">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-brand-50">{{ $loop->iteration }}</span>{{ $step }}
                    </a>
                @endforeach
            </nav>
        @endif
        @if (session('ok'))
            <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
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

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- KOLOM UTAMA (KIRI) --}}
            <div class="space-y-6 lg:col-span-7">
                @if ($draft)
                    {{-- 1. PEMERIKSAAN KAMAR --}}
                    <x-owner.card id="periksa" title="1. Pemeriksaan fisik kamar">
                        <form method="POST" action="{{ route('owner.checkout.inspection', $c) }}" enctype="multipart/form-data" class="space-y-4 p-5 text-sm">
                            @csrf
                            @method('PUT')

                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="block">
                                    <span class="{{ $lbl }}">Tanggal pemeriksaan</span>
                                    <input type="date" name="inspection_date" value="{{ old('inspection_date', $c->inspection_date?->toDateString()) }}" max="{{ $today }}" class="{{ $in }}">
                                </label>

                                <label class="block">
                                    <span class="{{ $lbl }}">Tambah foto kondisi <span class="font-normal text-slate-400">(opsional)</span></span>
                                    <input type="file" name="photo" accept="image/jpeg,image/png" class="block w-full rounded-lg border border-slate-300 bg-white text-xs text-slate-600 file:mr-2.5 file:border-0 file:border-r file:border-slate-200 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                                </label>
                            </div>

                            <label class="block">
                                <span class="{{ $lbl }}">Catatan kondisi kamar</span>
                                <textarea name="condition_notes" rows="3" maxlength="2000" class="{{ $in }}" placeholder="Mis. Kamar bersih dan rapi; ditemukan bekas paku di dinding">{{ old('condition_notes', $c->condition_notes) }}</textarea>
                            </label>

                            @if ($c->photos)
                                <div class="flex flex-wrap items-center gap-2 rounded-lg bg-slate-50 p-3">
                                    <span class="text-xs font-medium text-slate-500">Foto terlampir:</span>
                                    @foreach ($c->photos as $i => $p)
                                        <a href="{{ route('owner.checkout.photo', [$c, $i]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-brand-700 hover:border-brand">
                                            <span>Foto {{ $i + 1 }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif

                            <div>
                                <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-navy transition hover:bg-slate-50">Simpan Pemeriksaan</button>
                            </div>
                        </form>
                    </x-owner.card>

                    {{-- 2. KERUSAKAN YANG DIBEBANKAN --}}
                    <x-owner.card id="kerusakan" title="2. Kerusakan yang dibebankan ke penghuni" note="Hanya kerusakan akibat kelalaian penghuni (bukan keausan pemakaian wajar).">
                        <div class="divide-y divide-slate-100">
                            @foreach ($planned as $entry)
                                <div class="flex justify-between gap-3 px-5 py-3 text-sm">
                                    <span>{{ $entry['record']->title }} · {{ $entry['record']->code() }}<span class="block text-xs text-slate-500">Potongan otomatis dari tiket pemeliharaan</span></span>
                                    <strong class="text-red-700">{{ Fmt::rp($entry['amount']) }}</strong>
                                </div>
                            @endforeach
                            @forelse ($c->damages->whereNotIn('maintenance_record_id', $planned->pluck('record.id')) as $dm)
                                <div class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                                    <span class="font-medium text-navy">{{ $dm->description }}</span>
                                    <div class="flex shrink-0 items-center gap-4">
                                        <span class="font-semibold text-red-600 tabular-nums">{{ Fmt::rp($dm->cost) }}</span>
                                        <form method="POST" action="{{ route('owner.checkout.damage.remove', [$c, $dm]) }}" onsubmit="return confirm('Hapus item kerusakan ini dari perhitungan?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-xs font-medium text-slate-400 transition hover:text-red-600">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div class="px-5 py-6 text-center text-xs text-slate-500">
                                    @if ($planned->isEmpty()) Belum ada item kerusakan. Deposit akan dikembalikan utuh 100%. @else Tidak ada tambahan kerusakan manual. @endif
                                </div>
                            @endforelse
                        </div>

                        {{-- Tambah Manual --}}
                        <form method="POST" action="{{ route('owner.checkout.damage.add', $c) }}" class="border-t border-slate-100 bg-slate-50/50 p-5 text-sm">
                            @csrf
                            <div class="mb-2 text-xs font-semibold text-navy">Tambah item kerusakan manual</div>
                            <div class="grid gap-2.5 sm:grid-cols-12">
                                <input name="description" required maxlength="160" placeholder="Mis. Kaca jendela pecah" class="{{ $in }} sm:col-span-7">
                                <input type="number" name="cost" required min="1" placeholder="Biaya (Rp)" class="{{ $in }} sm:col-span-3">
                                <button class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-navy transition hover:bg-slate-100 sm:col-span-2">+ Tambah</button>
                            </div>
                        </form>

                        {{-- Impor dari Tiket Pemeliharaan --}}
                        @if ($tickets->isNotEmpty())
                            <form method="POST" action="{{ route('owner.checkout.damage.tickets', $c) }}" class="space-y-3 border-t border-slate-200/80 bg-amber-50/40 p-5 text-sm">
                                @csrf
                                <div>
                                    <div class="text-xs font-semibold text-navy">Impor dari tiket pemeliharaan (kelalaian penghuni)</div>
                                    <p class="text-xs text-slate-500">Centang tiket perbaikan yang biayanya dibebankan ke deposit.</p>
                                </div>
                                <div class="space-y-2">
                                    @foreach ($tickets as $t)
                                        <label class="flex cursor-pointer items-center justify-between gap-2 rounded-lg border border-amber-200/80 bg-white px-3 py-2 text-xs">
                                            <span class="flex items-center gap-2">
                                                <input type="checkbox" name="tickets[]" value="{{ $t->id }}" checked class="rounded border-slate-300 text-brand accent-brand">
                                                <span class="font-mono text-slate-500">{{ $t->code() }}</span>
                                                <span class="font-medium text-navy">{{ $t->title }}</span>
                                            </span>
                                            <span class="font-semibold text-navy tabular-nums">{{ Fmt::rp($t->cost) }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-navy transition hover:bg-slate-50">Masukkan Tiket Terpilih</button>
                            </form>
                        @endif
                    </x-owner.card>

                    {{-- 4. SELESAIKAN PROSES KELUAR --}}
                    <x-owner.card id="selesai" title="4. Selesaikan proses keluar & buat kuitansi">
                        @unless ($ended)
                            <div class="mx-5 mt-4 space-y-2 rounded-lg bg-slate-50 p-4 text-sm">
                                <p>Isi tanggal serah terima kunci meskipun berbeda dari tanggal jatuh tempo. Tagihan yang belum dibayar dan jatuh tempo setelah tanggal keluar akan dibatalkan.</p>
                                <p>Periksa sisa sewa sesuai kesepakatan. Perhitungan deposit di sini hanya memotong biaya kerusakan.</p>
                            </div>
                        @endunless
                        @if ($arrears->isNotEmpty())
                            <div class="mx-5 mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-800">
                                <div class="font-semibold">Perhatian: Ada tagihan sewa belum dibayar hingga tanggal keluar</div>
                                <ul class="mt-1.5 list-disc space-y-0.5 pl-4">
                                    @foreach ($arrears as $iv)
                                        <li><a class="underline" href="{{ route('owner.billing', ['tab' => 'semua', 'q' => $iv->number, 'pilih' => $iv->id]) }}#tagihan-{{ $iv->id }}">{{ $iv->number }} · {{ $iv->periodLabel() }} · {{ Fmt::rp($iv->total_amount) }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('owner.checkout.finalize', $c) }}" data-konfirmasi="Selesaikan proses untuk {{ $rental->tenant->name }}, kamar {{ $rental->room->code }}? Deposit dikembalikan {{ Fmt::rp($calc['refund']) }}. Setelah disimpan, penyelesaian ini tidak dapat diubah." onsubmit="return confirm(this.dataset.konfirmasi)" class="space-y-4 p-5 text-sm">
                            @csrf
                            <div class="grid gap-4 sm:grid-cols-2">
                                @unless ($ended)
                                    <label class="block">
                                        <span class="{{ $lbl }}">Tanggal keluar kamar</span>
                                        <input type="date" name="end_date" value="{{ old('end_date', $c->planned_end->toDateString()) }}" required class="{{ $in }}">
                                    </label>
                                    <label class="block">
                                        <span class="{{ $lbl }}">Status kamar setelahnya</span>
                                        <select name="room_status" class="{{ $in }}">
                                            <option value="available">Tersedia (siap huni)</option>
                                            <option value="maintenance" @selected(old('room_status') === 'maintenance')>Dalam Perbaikan</option>
                                        </select>
                                    </label>
                                @else
                                    <input type="hidden" name="end_date" value="{{ $rental->end_date->toDateString() }}">
                                    <input type="hidden" name="room_status" value="available">
                                    <div class="rounded-lg bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600 sm:col-span-2">
                                        Penghuni sudah keluar pada <strong>{{ Fmt::date($rental->end_date) }}</strong>; proses ini hanya menyelesaikan perhitungan deposit.
                                    </div>
                                @endunless

                                <label class="block">
                                    <span class="{{ $lbl }}">Tanggal penyelesaian / pengembalian</span>
                                    <input type="date" name="settled_on" value="{{ old('settled_on', $today) }}" max="{{ $today }}" required class="{{ $in }}">
                                </label>

                                @if ($calc['refund'] > 0)
                                    <label class="block">
                                        <span class="{{ $lbl }}">Metode pengembalian</span>
                                        <select name="method" class="{{ $in }}">
                                            <option value="cash">Tunai</option>
                                            <option value="transfer" @selected(old('method') === 'transfer')>Transfer Bank</option>
                                        </select>
                                    </label>
                                @endif
                            </div>

                            @if ($arrears->isNotEmpty())
                                <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-red-200/80 bg-red-50/40 p-3 text-xs text-red-900">
                                    <input type="checkbox" name="ack_arrears" value="1" class="mt-0.5 rounded border-red-300 text-red-600">
                                    <span>Saya sudah memeriksa daftar tunggakan tagihan di atas dan tetap ingin menyelesaikan proses keluar ini.</span>
                                </label>
                            @endif

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                <strong class="text-base text-navy">Pengembalian {{ Fmt::rp($calc['refund']) }} untuk {{ $rental->tenant->name }}</strong>
                                <button class="rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-2xs transition hover:bg-brand-700">Selesaikan &amp; Buat Kuitansi</button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('owner.checkout.cancel', $c) }}" onsubmit="return confirm('Batalkan proses keluar? Data pemeriksaan dan rincian kerusakan akan dihapus.')" class="border-t border-slate-100 px-5 py-3">
                            @csrf
                            <button class="text-xs font-medium text-red-600 hover:underline">Batalkan proses keluar</button>
                        </form>
                    </x-owner.card>

                @elseif ($s)
                    {{-- JIKA SUDAH SELESAI: KARTU KUITANSI PENGEMBALIAN DEPOSIT --}}
                    <x-owner.card title="Langkah berikutnya">
                        <div class="space-y-3 p-5 text-sm">
                            <p>Kamar {{ $rental->room->code }} saat ini <strong>{{ $rental->room->statusLabel() }}</strong>. Riwayat penyewa lama tetap tersimpan.</p>
                            @if ($rental->room->status === 'available')
                                <p>Periksa pengajuan dan pesanan lebih dahulu. Jika pengganti belum terdaftar dan kamar siap, tambahkan penghuni baru.</p>
                                <div class="flex flex-wrap gap-2">
                                    <a class="inline-flex items-center rounded-lg border px-3 font-semibold text-navy" href="{{ route('owner.applications') }}">Pengajuan Sewa</a>
                                    <a class="inline-flex items-center rounded-lg border px-3 font-semibold text-navy" href="{{ route('owner.tenants', ['tab'=>'dipesan']) }}">Cek pesanan</a>
                                    <a class="inline-flex items-center rounded-lg bg-brand-700 px-3 font-semibold text-white" href="{{ route('owner.tenants.create', ['kamar' => $rental->room_id]) }}">Tambah penghuni baru</a>
                                </div>
                            @endif
                            <a class="inline-block font-semibold text-brand-700 underline" href="{{ route('owner.rooms.show', $rental->room_id) }}">Lihat kondisi kamar</a>
                        </div>
                    </x-owner.card>
                    <x-owner.card title="Kuitansi pengembalian deposit">
                        <div class="space-y-4 p-5 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4">
                                <div>
                                    <div class="text-xs text-emerald-700">Nomor Kuitansi Resmi</div>
                                    <div class="font-mono text-base font-bold text-navy">{{ $s->number }}</div>
                                    <div class="mt-0.5 text-xs text-slate-600">
                                        Diselesaikan pada {{ Fmt::date($s->settled_on) }}{{ $s->method ? ' · Metode ' . ($s->method === 'cash' ? 'Tunai' : 'Transfer') : '' }}
                                    </div>
                                </div>
                                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Tercatat</span>
                            </div>

                            @if ($c->condition_notes)
                                <div class="rounded-lg bg-slate-50 p-3.5 text-xs text-slate-600">
                                    <span class="font-semibold text-navy">Catatan kondisi kamar:</span> {{ $c->condition_notes }}
                                </div>
                            @endif

                            <div class="flex flex-wrap gap-2.5 pt-1">
                                <a href="{{ route('receipt.deposit.pdf', $s->token) }}" class="rounded-lg bg-brand-700 px-4 py-2 text-xs font-semibold text-white">Unduh Kuitansi PDF</a>
                                <a href="{{ route('owner.checkout.pdf', $c) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-brand-700">Unduh Dokumen Keluar PDF</a>
                                <a href="{{ $s->url() }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-navy transition hover:bg-slate-50">
                                    <span>Lihat Kuitansi</span>
                                </a>
                                <form method="POST" action="{{ route('owner.checkout.send', $c) }}" target="_blank">
                                    @csrf
                                    <button class="inline-flex items-center gap-1.5 rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">
                                        <span>Kirim Kuitansi via WhatsApp</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </x-owner.card>
                @endif
            </div>

            {{-- KOLOM KANAN (STICKY): 3. RINGKASAN PERHITUNGAN DEPOSIT --}}
            <div class="lg:col-span-5">
                <div class="lg:sticky lg:top-24">
                    <x-owner.card id="hitung" :title="($draft ? '3. ' : '') . 'Perhitungan deposit'">
                        <dl class="space-y-3 p-5 text-sm">
                            <div class="flex items-center justify-between">
                                <dt class="text-slate-500">Deposit awal diterima</dt>
                                <dd class="font-semibold text-navy tabular-nums">{{ Fmt::rp($calc['deposit']) }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-slate-500">Total biaya kerusakan</dt>
                                <dd class="font-medium text-slate-700 tabular-nums">{{ Fmt::rp($calc['damage']) }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-slate-500">Potongan dari deposit</dt>
                                <dd class="font-semibold text-red-600 tabular-nums">-{{ Fmt::rp($calc['deducted']) }}</dd>
                            </div>

                            <div class="mt-2 flex items-center justify-between rounded-xl bg-brand-50/80 px-4 py-3.5 text-base font-bold text-navy">
                                <dt>Deposit dikembalikan</dt>
                                <dd class="text-lg text-brand-700 tabular-nums">{{ Fmt::rp($calc['refund']) }}</dd>
                            </div>

                            @if ($calc['shortfall'] > 0)
                                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs leading-relaxed text-amber-900">
                                    <span class="font-semibold">Kerusakan melebihi deposit sebesar {{ Fmt::rp($calc['shortfall']) }}.</span>
                                    Deposit digunakan seluruhnya; nilai kekurangan ini dicatat terpisah dan tidak ditagihkan otomatis ke sistem.
                                </div>
                            @endif
                        </dl>
                    </x-owner.card>
                </div>
            </div>
        </div>
    </div>
</x-owner.layout>