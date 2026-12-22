@php
    use App\Support\Owner\Fmt;
    use App\Support\Whatsapp\AutoMessenger;

    $automaticAllowed = AutoMessenger::automaticAllowed((int) \App\Support\CurrentProperty::id());
    $kinds = [
        'reminder' => 'Pengingat H-3',
        'due' => 'Jatuh tempo',
        'overdue' => 'Keterlambatan',
        'receipt' => 'Kuitansi',
        'credentials' => 'Akun & kata sandi',
        'broadcast' => 'Pengumuman',
        'test' => 'Pesan uji',
        'owner_digest' => 'Ringkasan untuk pemilik',
    ];
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
@endphp

<x-owner.layout title="Pengumuman & WhatsApp" active="whatsapp">
    <div class="space-y-6">
        {{-- Breadcrumb & Header --}}
        <div>
            <a href="{{ route('owner.billing') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                <span>Kembali ke Tagihan & Pembayaran</span>
            </a>

            <div class="mt-2">
                <x-owner.header title="Pengumuman & Pengiriman WhatsApp" subtitle="Kirim pengumuman ke seluruh penghuni aktif serta atur pengiriman otomatis pengingat tagihan dan kuitansi." />
            </div>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white p-4 text-sm">
            <h2 class="font-semibold text-navy">Ringkasan WA</h2>
            @if (\App\Support\Whatsapp\OwnerDigest::enabled((int) \App\Support\CurrentProperty::id()))
                <p class="mt-1">Aktif untuk pengajuan sewa dan bukti transfer baru. Paling sering satu ringkasan tiap {{ max(10, (int) config('sodentna.interval')) }} menit, pukul 08.00–20.00 WIB. Daftar tunggu hanya tampil di website.</p>
            @else
                <p class="mt-1">Tidak aktif atau konfigurasi bot belum lengkap.</p>
            @endif
            <p class="mt-1 text-slate-600">Pengaturan otomatis di bawah berlaku untuk pengingat dan kuitansi penghuni.</p>
            @if (! $automaticAllowed)
                <p class="mt-2 font-semibold text-amber-800">Semua pesan otomatis sedang dijeda melalui Pengaturan.</p>
            @endif
            @if (auth()->user()->role === \App\Models\User::OWNER)
                <a href="{{ route('owner.payment-settings') }}" class="mt-2 inline-block font-semibold text-brand-700">Atur rekening & notifikasi otomatis →</a>
            @endif
        </section>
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

        {{-- Banner Status Koneksi Bot --}}
        <div class="flex flex-col justify-between gap-3 rounded-xl border p-4 sm:flex-row sm:items-center {{ $enabled && $configured && $automaticAllowed ? 'border-emerald-200 bg-emerald-50/70 text-emerald-900' : 'border-slate-200 bg-white text-slate-700' }}">
            <div class="flex items-start gap-3">
                <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full {{ $enabled && $configured && $automaticAllowed ? 'bg-emerald-500' : ($configured ? 'bg-amber-400' : 'bg-slate-400') }}"></span>
                <div class="text-sm">
                    <div>
                        Mode pengiriman saat ini:
                        <strong class="font-semibold">{{ $enabled && $configured && $automaticAllowed ? 'Otomatis lewat Bot WhatsApp' : 'Tombol Manual' }}</strong>
                    </div>
                    @unless ($configured)
                        <p class="mt-1 text-xs text-amber-700">
                            Server bot belum terhubung. Isi <code class="rounded bg-amber-100/80 px-1 py-0.5 font-mono">WA_BOT_URL</code> dan <code class="rounded bg-amber-100/80 px-1 py-0.5 font-mono">WA_BOT_KEY</code> di file <code class="font-mono">.env</code>, lalu jalankan <code class="font-mono">php artisan config:clear</code>.
                        </p>
                    @endunless
                </div>
            </div>

            <span class="self-start rounded-full px-3 py-1 text-xs font-semibold sm:self-center {{ $enabled && $configured && $automaticAllowed ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                {{ $enabled && $configured && $automaticAllowed ? 'Bot Aktif' : 'Manual' }}
            </span>
        </div>

        {{-- Card Kirim Pengumuman Massal --}}
        <x-owner.card title="Kirim Pengumuman ke Semua Penghuni" note="Pesan akan dikirim ke seluruh penghuni aktif ({{ $activeCount ?? 0 }} nomor WhatsApp).">
            <form method="POST" action="{{ route('owner.whatsapp.broadcast') }}" class="space-y-4 p-5" onsubmit="return confirm('Kirim pengumuman ini ke {{ $activeCount ?? 0 }} penghuni aktif?')">
                @csrf

                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-slate-700">Judul Pengumuman (opsional)</span>
                    <input
                        type="text"
                        name="title"
                        maxlength="100"
                        value="{{ old('title') }}"
                        placeholder="Contoh: Info Pemadaman Air / Jadwal Kebersihan"
                        class="{{ $in }}"
                    >
                </label>

                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-slate-700">Isi Pesan <span class="text-red-500">*</span></span>
                    <textarea
                        name="message"
                        rows="4"
                        maxlength="1500"
                        required
                        placeholder="Tulis pengumuman yang ingin disampaikan ke seluruh penghuni..."
                        class="{{ $in }}"
                    >{{ old('message') }}</textarea>
                </label>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <span class="text-xs text-slate-500">Target: <strong class="text-navy">{{ $activeCount ?? 0 }}</strong> penghuni aktif</span>
                    <button
                        type="submit"
                        @disabled(! $configured || ($activeCount ?? 0) === 0)
                        class="rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Kirim ke WhatsApp Penghuni
                    </button>
                </div>
            </form>
        </x-owner.card>

        {{-- Grid Pengaturan & Uji Coba --}}
        <div class="grid gap-5 lg:grid-cols-12">
            {{-- Pengaturan Otomatis --}}
            <x-owner.card title="1. Pengaturan pengiriman otomatis" note="Berjalan pada jam operasional 08.00–20.00 WIB." class="lg:col-span-7">
                <form method="POST" action="{{ route('owner.whatsapp.update') }}" class="space-y-4 p-5 text-sm">
                    @csrf
                    @method('PUT')

                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 transition hover:border-brand/50">
                        <input type="checkbox" name="wa_auto" value="1" class="mt-0.5 rounded border-slate-300 text-brand accent-brand" @checked($enabled) @disabled(! $configured)>
                        <div>
                            <div class="font-semibold text-navy">Aktifkan pengiriman otomatis lewat bot</div>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                Sistem mengirim maksimal satu pesan per tahap tagihan, selama pengiriman otomatis tidak dijeda. Tombol manual tetap tersedia sebagai cadangan.
                            </p>
                        </div>
                    </label>

                    <div class="space-y-2.5 border-t border-slate-100 pt-4">
                        <div class="text-xs font-semibold text-navy">Jenis pesan yang dikirim otomatis:</div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach (AutoMessenger::STAGES as $k => $label)
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-50">
                                    <input type="checkbox" name="stages[]" value="{{ $k }}" class="rounded border-slate-300 text-brand accent-brand" @checked(in_array($k, $stages, true))>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="text-[11px] text-slate-400">Pengingat keterlambatan hanya dikirim pada 3 hari pertama setelah tanggal jatuh tempo.</p>
                    </div>

                    <div class="pt-1">
                        <button class="rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </x-owner.card>

            {{-- Uji Koneksi & Catatan --}}
            <div class="space-y-5 lg:col-span-5">
                <x-owner.card title="2. Kirim pesan uji" note="Pastikan server bot merespons sebelum menyalakan mode otomatis.">
                    <form method="POST" action="{{ route('owner.whatsapp.test') }}" class="space-y-3 p-5 text-sm">
                        @csrf
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-semibold text-slate-700">Nomor WhatsApp tujuan tes</span>
                            <input name="phone" type="tel" inputmode="tel" placeholder="Mis. 0812xxxxxxxx" required class="{{ $in }} tabular-nums" @disabled(! $configured)>
                        </label>
                        <button class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-navy transition hover:border-brand hover:bg-slate-50 disabled:opacity-40" @disabled(! $configured)>
                            Kirim Pesan Uji Sekarang
                        </button>
                    </form>
                </x-owner.card>

                <x-owner.card title="Catatan operasional">
                    <ul class="list-disc space-y-1.5 p-5 pl-9 text-xs leading-relaxed text-slate-600">
                        <li>Gunakan <strong class="font-semibold text-navy">nomor WhatsApp khusus bot</strong>, bukan nomor pribadi pemilik.</li>
                        <li>Jika koneksi bot terputus, status di Tagihan akan bertuliskan <em>"Gagal kirim otomatis"</em> dan Anda tetap bisa mengirim manual.</li>
                        <li>Tautan kuitansi hanya dapat dibuka penghuni dari HP jika aplikasi sudah online di domain publik.</li>
                        <li>Penjadwal otomatis dijalankan via <code class="rounded bg-slate-100 px-1 py-0.5 font-mono">php artisan schedule:run</code> tiap menit di server.</li>
                    </ul>
                </x-owner.card>
            </div>
        </div>

        {{-- Riwayat Pengiriman Terakhir --}}
        <x-owner.card title="Riwayat pengiriman terakhir" note="Catatan pesan otomatis maupun manual yang keluar dari sistem.">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Waktu</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Jenis Pesan</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Tujuan</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Saluran</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Status</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($logs as $l)
                            <tr class="transition hover:bg-slate-50/60">
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                                    {{ Fmt::date($l->created_at->copy()->timezone('Asia/Jakarta'), 'j M H:i') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-navy">
                                    {{ $kinds[$l->kind] ?? $l->kind }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @php
                                        $cleanPhone = \App\Support\Owner\Billing::phone((string) $l->to_phone);
                                        $recipientName = $tenantNames[$cleanPhone] ?? null;
                                    @endphp
                                    @if ($recipientName)
                                        <div class="font-medium text-navy">{{ $recipientName }}</div>
                                    @endif
                                    <div class="font-mono text-xs text-slate-600">{{ $l->to_phone }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                    {{ $l->channel === 'whatsapp_bot' ? 'Bot Otomatis' : 'Tombol Manual' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ match($l->status) {
                                        'sent' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                        'failed' => 'bg-red-50 text-red-700 ring-red-200',
                                        default => 'bg-slate-100 text-slate-600 ring-slate-200'
                                    } }}">
                                        {{ match($l->status) {
                                            'sent' => 'Terkirim',
                                            'failed' => 'Gagal',
                                            'sending' => 'Diproses',
                                            'uncertain' => 'Perlu dicek',
                                            default => 'Dibuka'
                                        } }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ $l->error ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada riwayat pengiriman pesan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>
    </div>
</x-owner.layout>