@php
    use App\Http\Controllers\Owner\ExtraController;
    use App\Support\Owner\Billing;
    use App\Support\Owner\Fmt;
    use App\Support\Site\DemoSite;

    $waLink = 'https://wa.me/' . Billing::phone(DemoSite::WA) . '?text=' . rawurlencode('Halo Pengelola, saya tertarik dengan Kos Sodentna Kartini 6 dan ingin bertanya seputar ketersediaan kamar.');
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=1.1038092203240129,103.95077725246963';
    $media = ExtraController::currentMedia();
    $heroPhoto = $media['photo_hero'] ?? $media['photo_main'] ?? null;
@endphp

<x-site.layout title="Beranda" active="home">
    <div class="mx-auto max-w-5xl divide-y divide-slate-200/80">

        {{-- 1. HERO SECTION --}}
        <section class="grid items-center gap-8 pb-12 lg:grid-cols-12 lg:gap-12">
            <div class="space-y-6 lg:col-span-6">
                <div class="inline-flex items-center gap-2 rounded-full bg-brand-50 px-3.5 py-1.5 text-xs font-semibold text-brand-700">
                    <span class="h-2 w-2 rounded-full {{ $free > 0 ? 'bg-brand animate-pulse' : 'bg-amber-500' }}"></span>
                    <span>
                        {{ $free > 0 ? $free . ' kamar tersedia saat ini' : 'Kamar saat ini penuh · Cek jadwal tersedia' }}
                    </span>
                </div>

                <div class="space-y-3">
                    <h1 class="text-3xl font-bold tracking-tight text-navy sm:text-4xl lg:leading-[1.18]">
                        Kos nyaman di Sekupang, siap ditempati.
                    </h1>
                    <p class="max-w-xl text-base leading-relaxed text-slate-600">
                        Hunian terawat di Jl. Kartini VI dengan AC, kamar mandi dalam, Wi-Fi, CCTV, dan area parkir. Cek ketersediaan kamar, ajukan sewa, dan pantau tagihan dari satu tempat.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('site.rooms') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-700">
                        <span>Cek Ketersediaan Kamar</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                    <a href="{{ route('site.apply') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-navy transition hover:bg-slate-50">
                        Ajukan Sewa
                    </a>
                </div>

                <div class="grid grid-cols-3 gap-4 border-t border-slate-200/80 pt-5">
                    <div>
                        <p class="text-sm font-semibold text-navy">Sewa jelas</p>
                        <p class="mt-0.5 text-xs text-slate-500">Bulanan &amp; harian</p>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-navy">Deposit sekali</p>
                        <p class="mt-0.5 text-xs text-slate-500">Kembali utuh saat keluar</p>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-navy">Langsung pemilik</p>
                        <p class="mt-0.5 text-xs text-slate-500">Tanpa perantara</p>
                    </div>
                </div>
            </div>

            <div class="min-w-0 lg:col-span-6">
                <div class="relative flex w-full flex-col justify-between overflow-hidden rounded-2xl bg-gradient-to-br from-navy via-[#17355e] to-brand p-5 text-white shadow-sm sm:p-7"
                    style="aspect-ratio: 4 / 3; min-height: clamp(260px, 29vw, 400px);">
                    @if ($heroPhoto)
                        <img src="{{ $heroPhoto }}" alt="Kos Sodentna" fetchpriority="high" class="absolute inset-0 h-full w-full object-cover">
                        <div class="absolute inset-0" style="background: linear-gradient(to top, rgba(18, 41, 74, .88), rgba(18, 41, 74, .10) 50%, rgba(18, 41, 74, .52));"></div>
                    @endif

                    <div class="relative flex items-center justify-between gap-2 text-xs font-medium">
                        <span class="rounded-full bg-white/15 px-3 py-1 backdrop-blur-sm">Kos Campur · Terawat</span>
                        <span class="rounded-full bg-emerald-400/20 px-3 py-1 text-emerald-100 backdrop-blur-sm">{{ $free }} Kosong</span>
                    </div>

                    <div class="relative space-y-1">
                        <p class="text-lg font-bold">Kos Sodentna</p>
                        <p class="text-sm leading-relaxed text-white/85">
                            {{ DemoSite::ADDRESS }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. PILIHAN KAMAR --}}
        <section class="space-y-6 py-12">
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                <div>
                    <h2 class="text-xl font-bold tracking-tight text-navy">Pilihan Kamar</h2>
                    <p class="mt-1 text-sm text-slate-500">Tarif transparan sesuai jumlah penghuni. Deposit Rp 500.000 dibayar sekali saat masuk.</p>
                </div>
                <a href="{{ route('site.rooms') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:text-brand">
                    <span>Lihat denah lantai</span>
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                @foreach ($types as $slug => $t)
                    <a href="{{ route('site.room', $slug) }}" class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 transition hover:border-brand">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h3 class="text-lg font-bold text-navy group-hover:text-brand-700">{{ $t['name'] }}</h3>
                                    <p class="mt-0.5 text-xs text-slate-500">Ukuran {{ $t['size'] }} · Maks. {{ $t['cap'] }} orang</p>
                                </div>

                                @if (($t['cap'] ?? 1) >= 2)
                                    <span class="rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                        Maks. 2 penghuni
                                    </span>
                                @else
                                    <span class="rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                        1 Penghuni
                                    </span>
                                @endif
                            </div>

                            <div>
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-2xl font-bold tracking-tight text-navy">{{ $t['price'] }}</span>
                                    <span class="text-sm text-slate-500">/ bulan</span>
                                </div>
                                @if (!empty($t['daily']))
                                    <p class="mt-1 text-xs text-slate-600">
                                        Tersedia sewa harian: <span class="font-semibold text-navy">{{ Fmt::rp($t['daily']) }} / hari</span> (maks. 1 orang)
                                    </p>
                                @endif
                            </div>

                            <p class="text-sm leading-relaxed text-slate-600">{{ $t['note'] }}</p>
                        </div>

                        <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs">
                            <span class="text-slate-500">Termasuk listrik &amp; kamar mandi dalam</span>
                            <span class="inline-flex items-center gap-1 font-semibold text-brand-700">
                                Detail kamar →
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- 3. FASILITAS & LOKASI (TANPA CARD BERLAPIS) --}}
        <section class="grid gap-10 py-12 lg:grid-cols-12">
            {{-- Fasilitas --}}
            <div class="space-y-4 lg:col-span-7">
                <div>
                    <h2 class="text-xl font-bold tracking-tight text-navy">Fasilitas Kamar &amp; Bersama</h2>
                    <p class="mt-1 text-sm text-slate-500">Kelengkapan standar untuk kenyamanan tinggal harian maupun bulanan.</p>
                </div>

                <ul class="grid grid-cols-2 gap-x-6 gap-y-3 pt-1 text-sm text-slate-700 sm:grid-cols-3">
                    @foreach (DemoSite::facilities() as $f)
                        <li class="flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-brand" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>{{ $f }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Lokasi --}}
            <div class="space-y-4 lg:col-span-5 lg:border-l lg:border-slate-200/80 lg:pl-10">
                <div class="space-y-1.5">
                    <span class="text-xs font-semibold tracking-wider text-brand-700 uppercase">Lokasi Properti</span>
                    <h2 class="text-xl font-bold text-navy">Jl. Kartini VI No. A4</h2>
                    <p class="text-sm leading-relaxed text-slate-600">
                        Sungai Harapan, Kec. Sekupang, Kota Batam. Lingkungan tenang dengan akses mudah ke area perkantoran dan Pelabuhan Sekupang.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-navy transition hover:bg-slate-50">
                        <svg class="h-4 w-4 text-brand" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                        </svg>
                        <span>Buka di Google Maps</span>
                    </a>
                    <a href="{{ route('site.about') }}" class="text-xs font-semibold text-brand-700 hover:underline">
                        Lihat peta &amp; info lengkap →
                    </a>
                </div>
            </div>
        </section>

        {{-- 4. ALUR PENGAJUAN SEWA (6 LANGKAH RINGKAS TANPA CARD) --}}
        <section class="space-y-6 py-12">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-navy">Alur Sewa Kamar Kos</h2>
                <p class="mt-1 text-sm text-slate-500">Proses pengajuan sewa.</p>
            </div>

            @php
                $steps = [
                    ['no' => '1', 'title' => 'Cek ketersediaan', 'desc' => 'Pilih kamar yang tersedia di denah lantai sesuai durasi sewa.'],
                    ['no' => '2', 'title' => 'Isi formulir & biodata', 'desc' => 'Lengkapi data diri, kontak darurat, dan setujui tata tertib kos.'],
                    ['no' => '3', 'title' => 'Pemilik tinjau', 'desc' => 'Pengelola memverifikasi pengajuan dan mengonfirmasi ketersediaan.'],
                    ['no' => '4', 'title' => 'Bayar & unggah bukti', 'desc' => 'Lakukan pembayaran sewa awal + deposit lalu unggah bukti transfer.'],
                    ['no' => '5', 'title' => 'Verifikasi & kuitansi', 'desc' => 'Pemilik memverifikasi pembayaran, akun aktif, dan kuitansi terbit.'],
                    ['no' => '6', 'title' => 'Pindah masuk', 'desc' => 'Penghuni siap menempati kamar sesuai tanggal mulai sewa.'],
                ];
            @endphp

            <ol class="grid gap-x-8 gap-y-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($steps as $step)
                    <li class="flex items-start gap-3.5">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">
                            {{ $step['no'] }}
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-navy">{{ $step['title'] }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $step['desc'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- 5. BANNER BANTUAN WHATSAPP --}}
        <section class="flex flex-col items-start justify-between gap-4 py-12 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-lg font-bold text-navy">Ada pertanyaan atau ingin jadwal survei kamar?</h2>
                <p class="mt-0.5 text-sm text-slate-600">Hubungi Pengelola langsung via WhatsApp untuk konfirmasi jadwal kunjungan.</p>
            </div>
            <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-brand px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                </svg>
                <span>Hubungi via WhatsApp</span>
            </a>
        </section>

    </div>
</x-site.layout>