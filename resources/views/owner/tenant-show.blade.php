@php
    use App\Models\MaintenanceRecord;
    use App\Support\InvoiceState;
    use App\Support\Owner\Billing;
    use App\Support\Owner\Fmt;

    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'mb-1.5 block text-xs font-semibold text-slate-700';

    $rows = [
        ['WhatsApp', $t->phone],
        ['Tempat, tanggal lahir', $t->birth_place ? $t->birth_place . ', ' . Fmt::date($t->birth_date) : '—'],
        ['Nomor identitas', $t->maskedId()],
        ['Pekerjaan', $t->job ?: '—'],
        ['Instansi', $t->institution ?: '—'],
        ['Alamat asal', $t->address ?: '—'],
        ['Kontak darurat', $t->emergency_name ? $t->emergency_name . ' (' . $t->emergency_relation . ') · ' . $t->emergency_phone : '—'],
    ];

    $account = $t->user
        ? ($t->user->password_changed_at ? 'Kata sandi sudah diganti penghuni' : ($t->user->password ? 'Memakai kata sandi dari pengelola' : 'Belum punya kata sandi'))
        : 'Belum dibuat';
@endphp

<x-owner.layout :title="$t->name" active="tenants">
    <div class="space-y-6">
        {{-- Breadcrumb & Header --}}
        <div>
            <a href="{{ route('owner.tenants') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                <span>Kembali ke Daftar Penghuni</span>
            </a>

            <div class="mt-2">
                <x-owner.header :title="$t->name" :subtitle="$current ? 'Kamar ' . $current->room->code . ' · ' . $current->room->floor->name : 'Alumni'">
                    <x-owner.badge :label="$current ? $current->statusLabel() : 'Alumni'" />
                    @if ($current && in_array($current->status, ['active', 'pending_checkout'], true))
                        <a href="#keluar" class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 px-3 text-sm font-semibold text-amber-900">Penghuni keluar</a>
                    @endif
                    <a href="https://wa.me/{{ Billing::phone($t->phone) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-navy transition hover:border-brand hover:bg-slate-50">
                        <span>Chat WhatsApp</span>
                    </a>
                    <a href="{{ route('owner.tenants.edit', $t) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-navy px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-navy-700">
                        <span>Edit Data &amp; Berkas</span>
                    </a>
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

        {{-- Kredensial Akun Baru (jika baru dibuat/reset) --}}
        <x-owner.credentials :c="$credentials" />

        @php $lease = $current ?? $t->rentals->sortByDesc('id')->first(); @endphp
        @if ($lease && $lease->incomingHandover)
            <div class="rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm">
                <b>Sewa diteruskan dari {{ $lease->incomingHandover->predecessor->tenant->name }}</b>
                <p>Serah terima {{ Fmt::date($lease->incomingHandover->handed_over_on) }} · Deposit {{ Fmt::rp($lease->incomingHandover->deposit_amount) }}</p>
            </div>
        @endif
        @if ($lease && $lease->outgoingHandover)
            <div class="rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm">Sewa dan deposit sudah dialihkan ke <a class="font-bold underline" href="{{ route('owner.tenants.show', $lease->outgoingHandover->successor->tenant_id) }}">{{ $lease->outgoingHandover->successor->tenant->name }}</a>.
                @if ($lease->outgoingHandover->successor->application_id)
                    <a class="ml-2 font-semibold underline" href="{{ route('owner.applications.form', [$lease->outgoingHandover->successor->application_id, 'unduh' => 1]) }}">Unduh formulir pengalihan</a>
                @endif
            </div>
        @elseif ($lease && $lease->mode === 'monthly' && in_array($lease->status, ['active','pending_checkout','ended']))
            <a class="inline-flex rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-brand-700" href="{{ route('owner.rentals.handover.form', $lease) }}">Alihkan penghuni</a>
        @endif

        {{-- 1. DATA PENGHUNI & AKUN PORTAL --}}
        <div class="grid gap-5 lg:grid-cols-12">
            {{-- Biodata --}}
            <x-owner.card title="Data diri penghuni" class="lg:col-span-7">
                <dl class="divide-y divide-slate-100 px-5 py-2 text-sm">
                    @foreach ($rows as [$l, $v])
                        <div class="grid grid-cols-3 gap-2 py-2.5">
                            <dt class="text-xs font-medium text-slate-500">{{ $l }}</dt>
                            <dd class="col-span-2 font-medium text-slate-800">{{ $v }}</dd>
                        </div>
                    @endforeach
                    @if ($t->id_doc_path)
                        <div class="grid grid-cols-3 gap-2 py-2.5">
                            <dt class="text-xs font-medium text-slate-500">Foto identitas</dt>
                            <dd class="col-span-2">
                                <a href="{{ route('owner.tenants.id', $t) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 hover:underline">
                                    <span>Buka berkas KTP/identitas →</span>
                                </a>
                                @if ($t->legacy_form_path)
                                    <li class="flex items-center justify-between px-5 py-3.5">
                                        <div>
                                            <div class="font-medium text-navy">Arsip Formulir Lama</div>
                                            <div class="mt-0.5 text-xs text-slate-400">Scan berkas fisik bertanda tangan</div>
                                        </div>
                                        <a href="{{ route('owner.tenants.legacy_form', $t) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-brand-700 hover:underline">
                                            Buka Berkas →
                                        </a>
                                    </li>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            </x-owner.card>

            {{-- Akun Portal & Berkas --}}
            <div class="space-y-5 lg:col-span-5">
                <x-owner.card title="Akun portal penghuni" note="Digunakan penghuni untuk melihat tagihan, kuitansi, dan melapor kerusakan.">
                    <div class="space-y-4 p-5 text-sm">
                        <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3.5 py-2.5">
                            <span class="text-xs font-medium text-slate-500">Status akun</span>
                            <span class="text-xs font-semibold {{ str_contains($account, 'sudah diganti') ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $account }}
                            </span>
                        </div>

                        <form method="POST" action="{{ route('owner.tenants.invitation', $t) }}" @if ($t->user) onsubmit="return confirm('Buat kata sandi baru? Kata sandi lama tidak berlaku lagi.')" @endif>
                            @csrf
                            <button class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-navy transition hover:border-brand hover:bg-slate-50">
                                {{ $t->user ? 'Buat Kata Sandi Baru (Salin / Kirim WA)' : 'Buat Akun & Kata Sandi Portal' }}
                            </button>
                        </form>
                    </div>
                </x-owner.card>

                <x-owner.card title="Berkas pendaftaran" note="Formulir pendaftaran, peraturan kos, dan identitas.">
                    <ul class="divide-y divide-slate-100 text-sm">
                        <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5">
                            <div>
                                <div class="font-medium text-navy">Formulir &amp; Peraturan Kos</div>
                                @if ($application?->signature_path)
                                    <div class="mt-0.5 text-xs text-emerald-600">
                                        Bertanda tangan penghuni · {{ Fmt::date($application->consented_at->copy()->timezone('Asia/Jakarta')) }}
                                    </div>
                                @else
                                    <div class="mt-0.5 text-xs text-slate-400">Belum bertanda tangan digital (cetak untuk TTD basah)</div>
                                @endif
                            </div>
                            <a href="{{ route('owner.tenants.form', [$t, 'unduh' => 1]) }}" class="rounded-lg bg-brand-700 px-3 py-2 text-xs font-semibold text-white">Unduh PDF</a>
                            <a href="{{ route('owner.tenants.form', $t) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-100">
                                Lihat
                            </a>
                        </li>

                        @if ($t->id_doc_path)
                            <li class="flex items-center justify-between px-5 py-3.5">
                                <span class="font-medium text-navy">Foto Identitas (KTP/SIM)</span>
                                <a href="{{ route('owner.tenants.id', $t) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-brand-700 hover:underline">
                                    Buka Berkas →
                                </a>
                            </li>
                        @endif
                    </ul>
                </x-owner.card>
            </div>
        </div>

        {{-- 2. RIWAYAT SEWA --}}
        <x-owner.card title="Riwayat sewa kamar" note="Daftar kamar yang sedang dan pernah ditempati penghuni ini.">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Kamar</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Periode Sewa</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Penghuni</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Tarif</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($t->rentals as $rt)
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <a href="{{ route('owner.rooms.show', $rt->room_id) }}" class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2.5 py-0.5 font-mono text-xs font-bold text-brand-700 hover:border-brand">
                                        {{ $rt->room->code }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                    {{ Fmt::date($rt->start_date) }} – {{ $rt->end_date ? Fmt::date($rt->end_date) : 'Sekarang' }}
                                </td>
                                <td class="px-4 py-3 text-slate-700">
                                    {{ $rt->occupants }} orang{{ $rt->co_occupant_name ? ' (& ' . $rt->co_occupant_name . ')' : '' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-navy tabular-nums">
                                    {{ Fmt::rp($rt->rate) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <x-owner.badge :label="$rt->statusLabel()" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-owner.card>

        {{-- 3. TAGIHAN & RIWAYAT PEMBAYARAN --}}
        <x-owner.card id="tagihan" title="Tagihan & riwayat pembayaran" note="Seluruh riwayat tagihan sewa penghuni beserta tautan kuitansi resmi.">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Tagihan</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Jatuh Tempo</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Nominal</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Status</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Pembayaran &amp; Kuitansi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($invoices as $iv)
                            @php $st = InvoiceState::of($iv); @endphp
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="px-4 py-3">
                                    <div class="font-mono text-xs font-semibold text-navy">{{ $iv->number }}</div>
                                    <div class="text-xs text-slate-500">{{ $iv->periodLabel() }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                    {{ Fmt::date($iv->effectiveDue()) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-navy tabular-nums">
                                    {{ Fmt::rp($iv->total_amount) }}
                                    @if ($iv->status === 'unpaid' && $iv->payments->isNotEmpty())<div class="text-amber-800 text-xs">Sisa {{ Fmt::rp($iv->remaining()) }}</div>@endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <x-owner.badge :label="$st['label']" />
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    @if ($iv->status === 'unpaid')
                                        <a class="font-semibold text-brand-700 underline" href="{{ route('owner.billing', ['tab' => 'semua', 'q' => $iv->number, 'pilih' => $iv->id]) }}#tagihan-{{ $iv->id }}">{{ $iv->pendingProof ? 'Periksa transfer' : 'Buka tagihan' }}</a>
                                    @endif
                                    @foreach ($iv->payments as $pay)
                                        <div class="mt-1 font-medium">{{ Fmt::rp($pay->amount) }}</div>
                                        <span>{{ Fmt::date($pay->paid_on) }} · {{ $pay->methodLabel() }}</span>
                                        @if ($pay->proof)
                                            <a class="block py-1 text-brand-700 underline" href="{{ route('transfer.show', $pay->proof) }}" target="_blank" rel="noopener">Lihat bukti transfer</a>
                                        @endif
                                        @if ($pay->receipt)
                                            · <a href="{{ $pay->receipt->url() }}" target="_blank" rel="noopener noreferrer" class="font-mono font-semibold text-brand-700 hover:underline">{{ $pay->receipt->number }}</a> <a href="{{ route('receipt.pdf', $pay->receipt->token) }}" class="block text-brand-700 font-semibold">Unduh PDF</a>
                                        @endif
                                    @endforeach
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada tagihan tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>

        {{-- 4. RIWAYAT KERUSAKAN & PERBAIKAN --}}
        <x-owner.card title="Riwayat kerusakan & perbaikan" note="Laporan pemeliharaan yang tercatat selama penghuni menempati kamar.">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Tiket</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Tanggal</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Keterangan</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Biaya</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($records as $mr)
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <a href="{{ route('owner.maintenance.show', $mr) }}" class="font-mono text-xs font-semibold text-brand-700 hover:underline">
                                        {{ $mr->code() }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                                    {{ Fmt::date($mr->reported_on) }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-navy">{{ $mr->title }}</div>
                                    <div class="mt-0.5 text-xs text-slate-400">
                                        Kamar {{ $mr->room->code }} · {{ MaintenanceRecord::CAUSES[$mr->cause] ?? $mr->cause }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-navy tabular-nums">
                                    {{ $mr->cost ? Fmt::rp($mr->cost) : '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <x-owner.badge :label="$mr->statusLabel()" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada catatan kerusakan atau perbaikan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>

        {{-- 5. PROSES KELUAR KAMAR & DEPOSIT --}}
        @if ($current)
            <x-owner.card id="keluar" title="Deposit dan Pengembalian">
                <div class="space-y-4 p-5 text-sm">
                    <div class="space-y-2 rounded-lg bg-slate-50 p-4 text-slate-700">
                        <p class="font-semibold text-navy">{{ $t->name }} · Kamar {{ $current->room->code }} · Deposit {{ Fmt::rp(\App\Support\Finance\DepositBalance::received($current)) }}</p>
                        @php $planned = \App\Support\Finance\MaintenanceDeposit::pending($current->id); @endphp
                        @if ($planned->isNotEmpty())
                            <div class="mt-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm">
                                <p class="font-semibold">Potongan deposit dari pemeliharaan</p>
                                @foreach ($planned as $entry)
                                    <p class="flex justify-between gap-2"><a href="{{ route('owner.maintenance.show', $entry['record']) }}" class="text-brand-700 underline">{{ $entry['record']->title }}</a><strong>{{ Fmt::rp($entry['amount']) }}</strong></p>
                                @endforeach
                                <p class="mt-2">Perkiraan pengembalian deposit setelah potongan ini: <strong>{{ Fmt::rp(max(0, \App\Support\Finance\DepositBalance::received($current) - $planned->sum('amount'))) }}</strong></p>
                                <p class="text-xs text-slate-600">Potongan diselesaikan saat keluar kamar; belum mengubah kas.</p>
                            </div>
                        @endif
                        <p>Jika hanya pendamping yang keluar dan penyewa utama tetap tinggal, <a class="font-semibold text-brand-700 underline" href="{{ route('owner.tenants.edit', $t) }}">ubah jumlah penghuni</a>. Jangan akhiri sewanya.</p>
                        <p>Jika penyewa utama berganti, selesaikan sewa lama atas nama semula. Pastikan penerima deposit sudah disepakati.</p>
                        <a href="#tagihan" class="inline-block font-semibold text-brand-700 underline">Periksa tagihan terlebih dahulu</a>
                    </div>
                    @if ($checkout)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50/70 p-4">
                            <div>
                                <div class="font-semibold text-amber-900">Proses keluar kamar sedang berjalan</div>
                                <div class="text-xs text-amber-800">Lanjutkan pemeriksaan kamar dan finalisasi pengembalian deposit.</div>
                            </div>
                            <a href="{{ route('owner.checkout.show', $checkout) }}" class="rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">
                                Lanjutkan Proses Keluar →
                            </a>
                        </div>
                    @elseif (in_array($current->status, ['active', 'pending_checkout']))
                        <div>
                            <p class="mb-3 text-slate-600">Setelah proses dimulai, pembuatan tagihan bulanan berhenti sampai proses dibatalkan atau sewa berakhir.</p>
                            <form method="POST" action="{{ route('owner.checkout.start', $t) }}">
                                @csrf
                                <button class="rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                                    Hitung Pengembalian Deposit
                                </button>
                            </form>
                        </div>
                    @endif

                    {{-- Opsi Darurat: Akhiri Cepat --}}
                    <details class="rounded-xl border border-slate-200 bg-slate-50/50">
                        <summary class="cursor-pointer px-4 py-2.5 text-xs font-medium text-slate-500 hover:text-slate-700">
                            Akhiri sewa cepat tanpa pemeriksaan &amp; deposit (tidak disarankan)
                        </summary>
                        <form method="POST" action="{{ route('owner.tenants.end', $t) }}" onsubmit="return confirm('Akhiri sewa {{ $t->name }} tanpa menyelesaikan deposit?')" class="grid gap-3.5 border-t border-slate-200 bg-white p-4 sm:grid-cols-3">
                            @csrf
                            <label class="block">
                                <span class="{{ $lbl }}">Tanggal keluar</span>
                                <input type="date" name="end_date" value="{{ old('end_date', now('Asia/Jakarta')->toDateString()) }}" required class="{{ $in }}">
                            </label>
                            <label class="block">
                                <span class="{{ $lbl }}">Status kamar setelahnya</span>
                                <select name="room_status" class="{{ $in }}">
                                    <option value="available">Tersedia</option>
                                    <option value="maintenance">Dalam Perbaikan</option>
                                </select>
                            </label>
                            <label class="block">
                                <span class="{{ $lbl }}">Catatan</span>
                                <input name="note" maxlength="200" placeholder="Mis. Pindah mendadak" class="{{ $in }}">
                            </label>
                            <div class="flex flex-wrap items-center gap-3 sm:col-span-3">
                                <button class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                                    Akhiri Sewa Sekarang
                                </button>
                                <span class="text-xs text-slate-400">Deposit akan tercatat sebagai "Belum diselesaikan".</span>
                            </div>
                        </form>
                    </details>
                </div>
            </x-owner.card>
        @endif
    </div>
</x-owner.layout>