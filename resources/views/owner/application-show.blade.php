@php
    use App\Support\Owner\Billing;
    use App\Support\Owner\Fmt;

    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'mb-1.5 block text-xs font-semibold text-slate-700';

    $invite = $a->handoverInvitation;
    $rows = [
        ['Kamar pilihan pemohon', $a->room ? $a->room->code . ' · ' . ($a->room->floor->name ?? '') : '—'],
        ['Tipe kamar', $a->type->name],
        ['Jenis sewa', $a->mode === 'daily' ? 'Harian' : 'Bulanan'],
        ['Jumlah penghuni', $a->occupants . ' orang'],
        ['Tanggal mulai', Fmt::date($a->start_date)],
        ['Tanggal selesai', $a->end_date ? Fmt::date($a->end_date) : '—'],
        ['Metode pembayaran', $a->payment_method === 'cash' ? 'Tunai' : 'Transfer'],
        ['Tarif sesuai tipe', $a->mode === 'daily' ? Fmt::rp($a->type->daily_rate ?? 0) . ' / hari' : Fmt::rp($a->type->monthlyRate($a->occupants)) . ' / bulan'],
        ['Deposit', Fmt::rp($a->type->deposit_amount)],
    ];

    if ($invite) {
        $rows[7] = ['Sewa bulanan', Fmt::rp($invite->rate)];
        $rows[8] = ['Deposit diteruskan', Fmt::rp($invite->deposit_amount)];
        $rows[] = ['Penghuni sebelumnya', $invite->predecessor_name];
        $rows[] = ['Tagihan berikutnya', Fmt::date($invite->next_due_date)];
        $rows[] = ['Pembayaran awal baru', 'Rp0'];
    }

    $person = [
        ['Nama lengkap', $a->name . ($a->name_2 ? ' & ' . $a->name_2 : '')],
        ['Nomor WhatsApp', $a->phone],
        ['Tempat, tanggal lahir', $a->birth_place ? $a->birth_place . ', ' . Fmt::date($a->birth_date) : '—'],
        ['Nomor identitas', $a->maskedId()],
        ['Agama', $a->religion ?: '—'],
        ['Pekerjaan', $a->job ?: '—'],
        ['Instansi', $a->institution ?: '—'],
        ['Alamat asal', $a->address],
        ['Kontak darurat', $a->emergency_name . ' (' . $a->emergency_relation . ') · ' . $a->emergency_phone],
        ['Alamat kontak darurat', $a->emergency_address ?: '—'],
    ];

    $hasActiveRental = $rental && in_array($rental->status, ['reserved', 'active'], true);
@endphp

<x-owner.layout :title="'Pengajuan ' . $a->code" active="applications">
    <div class="space-y-6">
        {{-- Breadcrumb & Header --}}
        <div>
            <a href="{{ route('owner.applications') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                <span>Kembali ke Daftar Pengajuan Sewa</span>
            </a>

            <div class="mt-2">
                <x-owner.header :title="$a->name" :subtitle="'Kode pengajuan ' . $a->code">
                    <x-owner.badge :label="$a->statusLabel()" />
                    <a href="{{ route('owner.applications.form', [$a, 'unduh' => 1]) }}" class="rounded-lg bg-brand-700 px-3.5 py-2 text-xs font-semibold text-white">Unduh Formulir PDF</a>
                    <a href="{{ route('owner.applications.form', $a) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-navy transition hover:border-brand hover:bg-slate-50">
                        <span>Lihat Formulir</span>
                    </a>
                </x-owner.header>
            </div>
        </div>

        {{-- Bar Kode Pengajuan & Kirim WA --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm">
            <div class="flex items-center gap-2">
                <span class="text-xs font-medium text-slate-500">Kode Pengajuan:</span>
                <span class="rounded-md bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-navy">{{ $a->code }}</span>
                <x-copy :text="$a->code" />
            </div>

            <a
                href="https://wa.me/{{ Billing::phone($a->phone) }}?text={{ rawurlencode('Halo ' . $a->name . ', kode pengajuan sewa Kos Sodentna Anda: ' . $a->code . '. Cek status di halaman Status Pengajuan dengan kode ini dan 4 digit terakhir nomor WhatsApp Anda.') }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-100"
            >
                <span>Kirim Kode ke Pemohon via WhatsApp →</span>
            </a>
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

        {{-- Kredensial Akun (jika baru disetujui / reset) --}}
        <x-owner.credentials :c="$credentials" />

        {{-- 1. RINCIAN PERMINTAAN SEWA & DATA PEMOHON --}}
        <div class="grid gap-5 lg:grid-cols-2">
            {{-- Permintaan Sewa --}}
            <x-owner.card title="Rincian permintaan sewa">
                <dl class="divide-y divide-slate-100 px-5 py-2 text-sm">
                    @foreach ($rows as [$l, $v])
                        <div class="grid grid-cols-3 gap-2 py-2.5">
                            <dt class="text-xs font-medium text-slate-500">{{ $l }}</dt>
                            <dd class="col-span-2 font-medium text-slate-800">{{ $v }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-owner.card>

            {{-- Data Pemohon & Berkas Identitas --}}
            <x-owner.card title="Data diri pemohon">
                <dl class="divide-y divide-slate-100 px-5 py-2 text-sm">
                    @foreach ($person as [$l, $v])
                        <div class="grid grid-cols-3 gap-2 py-2.5">
                            <dt class="text-xs font-medium text-slate-500">{{ $l }}</dt>
                            <dd class="col-span-2 font-medium text-slate-800">{{ $v }}</dd>
                        </div>
                    @endforeach

                    <div class="grid grid-cols-3 gap-2 py-2.5">
                        <dt class="text-xs font-medium text-slate-500">Foto identitas</dt>
                        <dd class="col-span-2">
                            <a href="{{ route('owner.applications.id', $a) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-brand-700 hover:underline">
                                Buka berkas KTP/identitas →
                            </a>
                        </dd>
                    </div>

                    @if ($a->id_doc_2_path)
                        <div class="grid grid-cols-3 gap-2 py-2.5">
                            <dt class="text-xs font-medium text-slate-500">Identitas ke-2</dt>
                            <dd class="col-span-2">
                                <a href="{{ route('owner.applications.id2', $a) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-brand-700 hover:underline">
                                    Buka berkas ke-2 →
                                </a>
                            </dd>
                        </div>
                    @endif
                </dl>
            </x-owner.card>
        </div>

        {{-- 2. TINDAKAN BERDASARKAN STATUS PENGAJUAN --}}
        @if ($a->status === 'pending')
            <div class="grid gap-5 lg:grid-cols-2">
                {{-- Panel Setujui --}}
                @if ($invite)
                    <x-owner.card title="Setujui pengalihan">
                        <form method="POST" action="{{ route('owner.applications.approve', $a) }}" class="space-y-4 p-5 text-sm" onsubmit="return confirm('Alihkan sewa dan deposit sekarang?')">
                            @csrf
                            <div class="rounded-lg bg-teal-50 p-3 text-navy">
                                <p class="font-semibold">Kamar {{ $a->room?->code }} · {{ $invite->predecessor_name }} → {{ $a->name }}</p>
                                <p class="mt-1">Deposit {{ Fmt::rp($invite->deposit_amount) }} diteruskan. Tidak ada pembayaran awal baru.</p>
                            </div>
                            <label class="flex items-start gap-2"><input type="checkbox" name="confirm_handover" value="1" required class="mt-1 h-5 w-5">Saya telah memeriksa identitas, memastikan persetujuan penghuni lama dan baru, serta sewa dibayar sampai tagihan berikutnya.</label>
                            <button class="rounded-lg bg-brand-700 px-5 py-3 font-semibold text-white">Setujui &amp; alihkan penghuni</button>
                        </form>
                    </x-owner.card>
                @else
                <x-owner.card title="Setujui pengajuan" note="Otomatis membuat data penghuni, akun portal, dan status kamar menjadi Dipesan.">
                    @php
                        $req = $a->room;
                        $reqOk = $req && $req->status === 'available';
                    @endphp
                    <form method="POST" action="{{ route('owner.applications.approve', $a) }}" onsubmit="return confirm('Setujui pengajuan sewa ini?')" class="space-y-4 p-5 text-sm">
                        @csrf
                        @if ($reqOk)
                            <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50/60 px-4 py-3">
                                <div>
                                    <div class="text-xs text-emerald-800">Kamar pilihan tersedia</div>
                                    <div class="mt-0.5 font-bold text-navy">Kamar {{ $req->code }} <span class="font-normal text-slate-600">· {{ $req->floor->name ?? '' }}</span></div>
                                </div>
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Siap Dipesan</span>
                            </div>
                            <input type="hidden" name="room_id" value="{{ $req->id }}">
                            <button class="rounded-lg bg-brand px-5 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                                Setujui Pengajuan
                            </button>
                        @else
                            <div class="rounded-xl border border-amber-200 bg-amber-50/80 p-3.5 text-xs leading-relaxed text-amber-900">
                                Kamar pilihan awal (<strong>{{ $req->code ?? '—' }}</strong>) sudah tidak tersedia. Konfirmasi ke pemohon lalu pilih kamar pengganti di bawah, atau tolak pengajuan.
                            </div>
                            <label class="block">
                                <span class="{{ $lbl }}">Pilih kamar pengganti yang tersedia</span>
                                <select name="room_id" required class="{{ $in }}">
                                    @forelse ($rooms as $r)
                                        <option value="{{ $r->id }}">{{ $r->code }} · {{ $r->floor->name }} · {{ $r->type->name }}</option>
                                    @empty
                                        <option value="">Tidak ada kamar tersedia yang cocok</option>
                                    @endforelse
                                </select>
                            </label>
                            <button @disabled($rooms->isEmpty()) class="rounded-lg bg-brand px-5 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-40">
                                Setujui dengan Kamar Pengganti
                            </button>
                        @endif
                        <p class="text-xs text-slate-400">Pembayaran awal dicatat pada menu Tagihan &amp; Pembayaran setelah pengajuan disetujui.</p>
                    </form>
                </x-owner.card>

                @endif
                {{-- Panel Tolak --}}
                <x-owner.card title="Tolak pengajuan" note="Alasan penolakan akan ditampilkan saat pemohon mengecek status pengajuan.">
                    <form method="POST" action="{{ route('owner.applications.reject', $a) }}" onsubmit="return confirm('Tolak pengajuan ini?')" class="space-y-4 p-5 text-sm">
                        @csrf
                        <label class="block">
                            <span class="{{ $lbl }}">Alasan penolakan <span class="text-red-500">*</span></span>
                            <input name="reason" required maxlength="255" placeholder="Mis. Kamar penuh atau berkas KTP tidak terbaca" class="{{ $in }}">
                        </label>
                        <button class="rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                            Tolak Pengajuan
                        </button>
                    </form>
                </x-owner.card>
            </div>

        @elseif ($a->status === 'rejected')
            <div class="rounded-xl border border-red-200 bg-red-50/70 px-5 py-4 text-sm text-red-900">
                <div class="text-xs font-semibold tracking-wide text-red-700 uppercase">Pengajuan Ditolak</div>
                <p class="mt-1">Alasan: <strong class="font-medium">{{ $a->reject_reason }}</strong></p>
            </div>

        @else
            {{-- Status Setelah Disetujui --}}
            <x-owner.card title="Status sewa & aktivasi penghuni">
                <div class="space-y-4 p-5 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3">
                        <div>
                            <span class="text-xs text-slate-500">Kamar &amp; Tarif:</span>
                            <span class="ml-1 font-bold text-navy">Kamar {{ $a->room->code ?? '—' }}</span>
                            <span class="text-slate-400">·</span>
                            <span class="font-semibold text-navy tabular-nums">{{ $rental ? Fmt::rp($rental->rate) : '—' }}</span>
                        </div>
                        <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-navy ring-1 ring-slate-200">
                            {{ ['reserved' => 'Dipesan', 'active' => 'Aktif', 'pending_checkout' => 'Proses Keluar', 'ended' => 'Selesai'][$rental->status ?? ''] ?? '—' }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        @if ($rental && $rental->status === 'reserved')
                            <form method="POST" action="{{ route('owner.applications.checkin', $a) }}" onsubmit="return confirm('Mulai sewa? Status kamar akan berubah menjadi Terisi.')">
                                @csrf
                                <button class="rounded-lg bg-navy px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-navy-800">
                                    Mulai Sewa (Check-in)
                                </button>
                            </form>
                        @endif

                        @if ($a->tenant && $a->tenant->user)
                            <form method="POST" action="{{ route('owner.applications.invitation', $a) }}" onsubmit="return confirm('Buat kata sandi baru? Kata sandi lama tidak berlaku lagi.')">
                                @csrf
                                <button class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-navy transition hover:border-brand hover:bg-slate-50">
                                    Buat Kata Sandi Baru (Salin / Kirim WA)
                                </button>
                            </form>
                        @endif
                    </div>

                    @if ($a->tenant && $a->tenant->user)
                        <p class="text-xs text-slate-500">
                            Status akun portal:
                            <span class="font-semibold {{ $a->tenant->user->password_changed_at ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $a->tenant->user->password_changed_at ? 'Kata sandi sudah diganti penghuni' : 'Masih memakai kata sandi bawaan pengelola' }}
                            </span>
                        </p>
                    @endif
                </div>
            </x-owner.card>
        @endif

        @if (!$invite)
        {{-- 3. HAPUS RIWAYAT PENGAJUAN --}}
        <x-owner.card title="Hapus riwayat pengajuan" note="Menghapus data pengajuan beserta berkas identitas yang diunggah pada pengajuan ini secara permanen.">
            <div class="flex flex-wrap items-center justify-between gap-4 p-5 text-sm">
                @if (! $hasActiveRental)
                    <p class="text-xs text-slate-600">Data pengajuan <strong>{{ $a->code }}</strong> dapat dihapus permanen karena tidak sedang memiliki sewa aktif.</p>
                    <form method="POST" action="{{ route('owner.applications.destroy', $a) }}" onsubmit="return confirm('Hapus riwayat pengajuan {{ $a->code }} ({{ $a->name }}) secara permanen?')">
                        @csrf
                        @method('DELETE')
                        <button class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                            Hapus Riwayat Pengajuan
                        </button>
                    </form>
                @else
                    <p class="text-xs text-slate-500">Pengajuan ini tidak dapat dihapus karena status sewanya masih Dipesan atau Aktif.</p>
                @endif
            </div>
        </x-owner.card>
        @endif
    </div>
</x-owner.layout>