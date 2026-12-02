@php
    use App\Http\Controllers\Owner\ExtraController;
    use App\Support\Owner\Billing;
    use App\Support\Site\DemoSite;

    $waLink = 'https://wa.me/' . Billing::phone(DemoSite::WA) . '?text=' . rawurlencode('Halo Bu Hesty, saya tertarik dengan Kos Sodentna Kartini 6 dan ingin survei / tanya ketersediaan kamar.');

    $media = ExtraController::currentMedia();
    $tourVideo = $media['tour_video'] ?? null;
    $photoMain = $media['photo_main'] ?? null;
    $photoBath = $media['photo_bath'] ?? null;
    $photoHall = $media['photo_hall'] ?? null;
    $morePhotos = $media['more'] ?? [];

    $allPhotos = [];
    if ($photoMain) {
        $allPhotos[] = ['url' => $photoMain, 'caption' => 'Interior Kamar Kos Sodentna'];
    }
    if ($photoBath) {
        $allPhotos[] = ['url' => $photoBath, 'caption' => 'Kamar Mandi Dalam'];
    }
    if ($photoHall) {
        $allPhotos[] = ['url' => $photoHall, 'caption' => 'Bangunan & Area Parkir'];
    }
    foreach ($morePhotos as $idx => $mp) {
        $allPhotos[] = ['url' => $mp['url'], 'caption' => 'Foto Fasilitas & Area Kos #' . ($idx + 1)];
    }
@endphp

<x-site.layout title="Tentang Kos" active="about">
    <div class="mx-auto max-w-5xl divide-y divide-slate-200/80 px-1 sm:px-2">

        {{-- 1. HERO & VIDEO / GALERI TUR KAMAR --}}
        <section class="space-y-8 pb-12">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <span class="rounded-full bg-brand-50 px-3.5 py-1 font-semibold text-brand-700">Kos Campur Eksklusif · Sekupang</span>
                    <span class="text-slate-500">Dikelola Langsung oleh Pemilik · Bebas Biaya Listrik</span>
                </div>

                <h1 class="text-3xl leading-tight font-bold tracking-tight text-navy sm:text-4xl">
                    Ngekos Tenang, Bersih &amp; Estetik Tanpa Pusing Tagihan Tambahan.
                </h1>

                <p class="max-w-3xl text-base leading-relaxed text-slate-600 sm:text-lg">
                    “Kost Sodentna bukan sekadar tempat tidur, tapi ruang istirahat yang tenang dengan desain modern industrial, pencahayaan alami maksimal, dan kamar mandi dalam untuk privasi penuh. Cocok untuk mahasiswa maupun pekerja di Sekupang yang butuh hunian rapi dan siap huni.”
                </p>
            </div>

            {{-- Galeri 3 Slot (4:3 Terkunci) + Lightbox Fullscreen + Tombol "+X Foto Lainnya" --}}
            <div
                x-data="{ open: false, active: 0, photos: @js($allPhotos) }"
                @keydown.escape.window="open = false"
                @keydown.arrow-left.window="if (open && photos.length > 1) active = (active - 1 + photos.length) % photos.length"
                @keydown.arrow-right.window="if (open && photos.length > 1) active = (active + 1) % photos.length"
            >
                <div class="grid gap-3.5 sm:grid-cols-3">
                    {{-- Slot 1: Video Tur Kamar / Foto Utama --}}
                    <div class="group relative aspect-[4/3] overflow-hidden rounded-xl bg-slate-900">
                        @if ($tourVideo)
                            <video src="{{ $tourVideo }}" controls playsinline preload="metadata" poster="{{ $photoMain ?? '' }}" class="h-full w-full object-cover"></video>
                        @elseif ($photoMain)
                            <button type="button" @click="active = 0; open = true" class="relative block h-full w-full text-left focus:outline-none">
                                <img src="{{ $photoMain }}" alt="Interior Kamar Kos Sodentna" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                                <span class="absolute right-2.5 bottom-2.5 rounded-lg bg-black/60 px-2.5 py-1 text-[11px] font-medium text-white backdrop-blur-xs">
                                    Lihat Penuh
                                </span>
                            </button>
                        @else
                            <div class="flex h-full w-full flex-col justify-between bg-gradient-to-br from-navy via-[#1a3863] to-brand p-4 text-white">
                                <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-1 text-[11px] font-medium">
                                    <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    <span>Video Tur / Kamar</span>
                                </span>
                                <div>
                                    <div class="text-sm font-bold">Kamar 3 × 4 m · Full AC</div>
                                    <p class="mt-0.5 text-[11px] text-white/80">Unggah di menu Pengaturan</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Slot 2: Foto Kamar Mandi Dalam --}}
                    <div class="group relative aspect-[4/3] overflow-hidden rounded-xl bg-slate-100">
                        @if ($photoBath)
                            @php $bathIdx = $photoMain ? 1 : 0; @endphp
                            <button type="button" @click="active = {{ $bathIdx }}; open = true" class="relative block h-full w-full text-left focus:outline-none">
                                <img src="{{ $photoBath }}" alt="Kamar Mandi Dalam Kos Sodentna" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                                <span class="absolute right-2.5 bottom-2.5 rounded-lg bg-black/60 px-2.5 py-1 text-[11px] font-medium text-white backdrop-blur-xs">
                                    Lihat Penuh
                                </span>
                            </button>
                        @else
                            <div class="flex h-full flex-col justify-end p-4 text-navy">
                                <span class="text-[11px] font-medium text-slate-500">Privasi Penuh</span>
                                <span class="text-sm font-bold">Kamar Mandi Dalam</span>
                            </div>
                        @endif
                    </div>

                    {{-- Slot 3: Foto Bangunan + Overlay "+X Foto Lainnya" jika ada galeri tambahan --}}
                    <div class="group relative aspect-[4/3] overflow-hidden rounded-xl bg-slate-100">
                        @php
                            $hallIdx = ($photoMain ? 1 : 0) + ($photoBath ? 1 : 0);
                            $moreStartIdx = $hallIdx + ($photoHall ? 1 : 0);
                            $displaySlot3 = $photoHall ?: ($morePhotos[0]['url'] ?? null);
                        @endphp

                        @if ($displaySlot3)
                            <button
                                type="button"
                                @click="active = {{ count($morePhotos) > 0 && $photoHall ? $moreStartIdx : $hallIdx }}; open = true"
                                class="relative block h-full w-full text-left focus:outline-none"
                            >
                                <img src="{{ $displaySlot3 }}" alt="Bangunan & Area Kos Sodentna" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">

                                @if (count($morePhotos) > 0)
                                    <div class="absolute inset-0 flex flex-col items-center justify-center bg-navy/60 p-3 text-center text-white backdrop-blur-[1px] transition group-hover:bg-navy/70">
                                        <span class="text-lg font-bold">+{{ count($morePhotos) }} Foto Lainnya</span>
                                        <span class="mt-0.5 text-xs text-white/85">Klik untuk lihat semua foto penuh</span>
                                    </div>
                                @else
                                    <span class="absolute right-2.5 bottom-2.5 rounded-lg bg-black/60 px-2.5 py-1 text-[11px] font-medium text-white backdrop-blur-xs">
                                        Lihat Penuh
                                    </span>
                                @endif
                            </button>
                        @else
                            <div class="flex h-full flex-col justify-end p-4 text-navy">
                                <span class="text-[11px] font-medium text-slate-500">Bangunan &amp; Area</span>
                                <span class="text-sm font-bold">Modern Industrial</span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- MODAL LIGHTBOX LIHAT FOTO FULL (TANPA TERPOTONG) --}}
                <div
                    x-show="open"
                    x-cloak
                    @click.self="open = false"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4 backdrop-blur-xs"
                >
                    <button type="button" @click="open = false" class="absolute top-4 right-4 rounded-full bg-white/15 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-white/25">
                        Tutup ✕
                    </button>

                    <template x-if="photos.length > 0">
                        <div class="relative flex max-h-[90vh] max-w-5xl flex-col items-center">
                            <img :src="photos[active].url" :alt="photos[active].caption" class="max-h-[80vh] w-auto max-w-full rounded-xl object-contain shadow-2xl">

                            <div class="mt-3 flex items-center gap-4 text-xs text-white">
                                <button
                                    type="button"
                                    x-show="photos.length > 1"
                                    @click="active = (active - 1 + photos.length) % photos.length"
                                    class="rounded-lg bg-white/15 px-3 py-1.5 font-semibold transition hover:bg-white/25"
                                >
                                    ← Sebelumnya
                                </button>

                                <span class="text-white/90">
                                    <span x-text="photos[active].caption"></span>
                                    (<span x-text="active + 1"></span>/<span x-text="photos.length"></span>)
                                </span>

                                <button
                                    type="button"
                                    x-show="photos.length > 1"
                                    @click="active = (active + 1) % photos.length"
                                    class="rounded-lg bg-white/15 px-3 py-1.5 font-semibold transition hover:bg-white/25"
                                >
                                    Berikutnya →
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Kontak Pemilik --}}
            <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-navy text-base font-bold text-white">HS</div>
                    <div>
                        <div class="text-base font-bold text-navy">Bu Hesty</div>
                        <div class="text-sm text-slate-500">Pemilik &amp; Pengelola Kos Sodentna · Fast Response</div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-navy transition hover:bg-slate-50">
                        <span>Tanya / Jadwalkan Survei WA</span>
                    </a>
                    <a href="{{ route('site.rooms') }}" class="rounded-xl bg-brand px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-700">
                        Lihat Kamar Tersedia
                    </a>
                </div>
            </div>
        </section>

        {{-- 2. KENAPA PENYEWA BETAH DI SODENTNA --}}
        <section class="space-y-6 py-12">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z"/></svg>
                </span>
                <div>
                    <h2 class="text-xl font-bold text-navy">Kenapa Penghuni Betah di Kos Sodentna?</h2>
                    <p class="text-sm text-slate-500">Transparan dari awal masuk sampai selesai sewa—tanpa biaya tersembunyi.</p>
                </div>
            </div>

            <dl class="grid gap-x-8 gap-y-6 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-sm font-medium text-slate-500">Kamar Lega &amp; Terang</dt>
                    <dd class="mt-1 text-xl font-bold text-navy">3 × 4 Meter</dd>
                    <dd class="mt-1 text-sm leading-relaxed text-slate-600">Dilengkapi jendela &amp; ventilasi udara agar kamar tidak pengap.</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-500">Biaya Listrik Kamar</dt>
                    <dd class="mt-1 text-xl font-bold text-brand-700">Sudah Termasuk</dd>
                    <dd class="mt-1 text-sm leading-relaxed text-slate-600">Pakai AC dan elektronik harian tanpa pusing token atau tagihan terpisah.</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-500">Deposit Jaminan</dt>
                    <dd class="mt-1 text-xl font-bold text-navy">Rp 500.000</dd>
                    <dd class="mt-1 text-sm leading-relaxed text-slate-600">Cukup bayar 1× di awal, dikembalikan utuh saat masa sewa berakhir.</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-500">Fleksibel Masuk</dt>
                    <dd class="mt-1 text-xl font-bold text-navy">Bisa di Hari H</dd>
                    <dd class="mt-1 text-sm leading-relaxed text-slate-600">Langsung pindah hari ini atau booking jauh hari hingga 2 bulan ke depan.</dd>
                </div>
            </dl>
        </section>

        {{-- 3. FASILITAS LENGKAP --}}
        <section class="space-y-8 py-12">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                </span>
                <div>
                    <h2 class="text-xl font-bold text-navy">Fasilitas Lengkap Siap Huni</h2>
                    <p class="text-sm text-slate-500">Cukup bawa koper dan perlengkapan pribadi, semua kebutuhan kamar sudah tersedia.</p>
                </div>
            </div>

            <div class="space-y-8">
                {{-- Sub 1: Fasilitas Kamar --}}
                <div class="space-y-3.5">
                    <div class="flex items-center gap-2.5 text-base font-bold text-navy">
                        <svg class="h-5 w-5 text-brand" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                        <span>Fasilitas Dalam Kamar</span>
                    </div>
                    <ul class="grid grid-cols-2 gap-x-6 gap-y-3 pl-7 text-base text-slate-700 sm:grid-cols-4">
                        @foreach (['AC Dingin', 'Kasur Empuk', 'Lemari / Storage', 'Bantal & Guling', 'Jendela Kamar', 'Ventilasi Udara', 'Cermin', 'Termasuk Listrik'] as $item)
                            <li class="flex items-center gap-2.5">
                                <span class="h-2 w-2 shrink-0 rounded-full bg-brand"></span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Sub 2: Kamar Mandi --}}
                <div class="space-y-3.5">
                    <div class="flex items-center gap-2.5 text-base font-bold text-navy">
                        <svg class="h-5 w-5 text-brand" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/></svg>
                        <span>Kamar Mandi Pribadi</span>
                    </div>
                    <ul class="grid grid-cols-2 gap-x-6 gap-y-3 pl-7 text-base text-slate-700 sm:grid-cols-3">
                        @foreach (['Kamar Mandi Dalam', 'Kloset Duduk', 'Shower'] as $item)
                            <li class="flex items-center gap-2.5">
                                <span class="h-2 w-2 shrink-0 rounded-full bg-brand"></span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Sub 3: Fasilitas Umum & Parkir --}}
                <div class="space-y-3.5">
                    <div class="flex items-center gap-2.5 text-base font-bold text-navy">
                        <svg class="h-5 w-5 text-brand" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
                        <span>Area Bersama &amp; Parkir Kendaraan</span>
                    </div>
                    <ul class="grid grid-cols-2 gap-x-6 gap-y-3 pl-7 text-base text-slate-700 sm:grid-cols-3">
                        @foreach (array_unique(array_merge(DemoSite::facilities(), ['Parkir Mobil', 'Parkir Motor & Sepeda'])) as $f)
                            <li class="flex items-center gap-2.5">
                                <span class="h-2 w-2 shrink-0 rounded-full bg-brand"></span>
                                <span>{{ $f }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        {{-- 4. LOKASI STRATEGIS & PETA INTERAKTIF (MOBILE-FRIENDLY iOS & ANDROID) --}}
        @php
            $lat = 1.1038092203240129;
            $lng = 103.95077725246963;
            $delta = 0.004;
            $bbox = ($lng - $delta) . '%2C' . ($lat - $delta) . '%2C' . ($lng + $delta) . '%2C' . ($lat + $delta);
            $osmEmbedUrl = "https://www.openstreetmap.org/export/embed.html?bbox={$bbox}&layer=mapnik&marker={$lat}%2C{$lng}";
            $mapsPinUrl = "https://www.google.com/maps/search/?api=1&query={$lat},{$lng}";
        @endphp

        <section class="space-y-6 py-12">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                    </span>
                    <div class="space-y-1.5">
                        <h2 class="text-lg font-bold text-navy sm:text-xl">{{ DemoSite::ADDRESS }}</h2>
                        <p class="max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-base">
                            Berada di lingkungan hunian Sungai Harapan, Sekupang yang tenang, aman, dan bebas banjir. Akses cepat menuju kawasan perkantoran Sekupang, Pasar Sei Harapan, Pelabuhan Feri Sekupang, serta dekat dengan Gereja Toraja Jemaat Batam (± 2,4 km) dan pusat kuliner harian.
                        </p>
                    </div>
                </div>

                <a href="{{ $mapsPinUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-navy transition hover:border-brand hover:bg-slate-50 sm:w-auto">
                    <span>Buka Rute Google Maps →</span>
                </a>
            </div>

            {{-- Embed Peta Interaktif (Bebas Error di Safari iOS, Chrome Android & Simulasi Mobile) --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
                <iframe
                    src="{{ $osmEmbedUrl }}"
                    title="Peta Lokasi Kos Sodentna"
                    class="h-64 w-full border-0 sm:h-96"
                    loading="lazy"
                ></iframe>
            </div>
        </section>

        {{-- 5. AJAKAN SEWA AKHIR --}}
        <section class="flex flex-col items-start justify-between gap-5 py-12 sm:flex-row sm:items-center">
            <div class="space-y-1">
                <h2 class="text-xl font-bold text-navy">Tertarik Tinggal di Kos Sodentna?</h2>
                <p class="text-base text-slate-600">Unit kamar terbatas. Cek kamar kosong sekarang atau masuk daftar tunggu prioritas.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('site.waitlist') }}" class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-navy transition hover:bg-slate-50">
                    Ikut Daftar Tunggu
                </a>
                <a href="{{ route('site.apply') }}" class="rounded-xl bg-brand px-6 py-3 text-sm font-semibold text-white transition hover:bg-brand-700">
                    Ajukan Sewa Sekarang
                </a>
            </div>
        </section>

    </div>
</x-site.layout>