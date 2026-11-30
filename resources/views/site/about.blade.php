@php
    use App\Support\Owner\Billing;
    use App\Support\Site\DemoSite;

    $waLink = 'https://wa.me/' . Billing::phone(DemoSite::WA) . '?text=' . rawurlencode('Halo Bu Hesty, saya tertarik dengan Kos Sodentna Kartini 6 dan ingin bertanya seputar kamar.');
@endphp

<x-site.layout title="Tentang Kos" active="about">
    <div class="space-y-8">

        {{-- 1. HERO & CERITA PEMILIK --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="grid lg:grid-cols-12">
                {{-- Cerita Pemilik --}}
                <div class="flex flex-col justify-between space-y-6 p-6 sm:p-8 lg:col-span-7">
                    <div class="space-y-3.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">Kos Campur · Sekupang</span>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">Dikelola Langsung oleh Pemilik</span>
                        </div>

                        <h1 class="text-2xl font-bold tracking-tight text-navy sm:text-3xl">
                            Hunian Modern Industrial yang Tenang, Rapi &amp; Estetik.
                        </h1>

                        <blockquote class="border-l-2 border-brand pl-4 text-sm leading-relaxed text-slate-600 sm:text-base">
                            “Kost Sodentna bukan sekadar tempat tinggal, tapi ruang nyaman dengan desain modern industrial, pencahayaan alami maksimal, kamar minimalis yang bersih, serta kamar mandi dalam untuk privasi penuh. Cocok untuk mahasiswa dan profesional yang ingin tinggal tenang, rapi, dan estetik.”
                        </blockquote>
                    </div>

                    {{-- Profil Singkat Pemilik --}}
                    <div class="flex items-center justify-between gap-4 border-t border-slate-100 pt-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-navy text-sm font-bold text-white">HS</div>
                            <div>
                                <div class="text-sm font-semibold text-navy">Bu Hesty</div>
                                <div class="text-xs text-slate-500">Pemilik &amp; Pengelola Kos Sodentna</div>
                            </div>
                        </div>
                        <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">
                            Tanya Pemilik
                        </a>
                    </div>
                </div>

                {{-- Mosaik Galeri Foto --}}
                <div class="grid grid-cols-2 gap-2.5 bg-slate-100 p-3 sm:p-4 lg:col-span-5">
                    <div class="col-span-2 flex aspect-[16/9] flex-col justify-end rounded-xl bg-gradient-to-br from-navy via-[#1a3863] to-brand p-4 text-white">
                        <span class="text-[11px] font-medium text-white/75 uppercase">Interior Kamar</span>
                        <span class="text-sm font-semibold">Desain Minimalis &amp; Pencahayaan Alami</span>
                    </div>
                    <div class="flex aspect-[4/3] flex-col justify-end rounded-xl border border-slate-200 bg-white p-3.5 text-navy">
                        <span class="text-[11px] text-slate-500">Koridor &amp; Bangunan</span>
                        <span class="text-xs font-semibold">Konsep Modern Industrial</span>
                    </div>
                    <div class="flex aspect-[4/3] flex-col justify-end rounded-xl border border-slate-200 bg-white p-3.5 text-navy">
                        <span class="text-[11px] text-slate-500">Privasi Penuh</span>
                        <span class="text-xs font-semibold">Kamar Mandi Dalam</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. HIGHLIGHT KEUNGGULAN UTAMA --}}
        <section class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-xs font-medium text-slate-500">Luas Kamar Lega</div>
                <div class="mt-1 text-lg font-bold text-navy">3 × 4 Meter</div>
                <p class="mt-1 text-xs text-slate-500">Sirkulasi udara baik dengan jendela &amp; ventilasi.</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-xs font-medium text-slate-500">Biaya Operasional</div>
                <div class="mt-1 text-lg font-bold text-brand-700">Termasuk Listrik</div>
                <p class="mt-1 text-xs text-slate-500">Tarif sewa jelas tanpa tagihan listrik terpisah.</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-xs font-medium text-slate-500">Deposit Jaminan</div>
                <div class="mt-1 text-lg font-bold text-navy">Rp 500.000</div>
                <p class="mt-1 text-xs text-slate-500">Dana titipan, dikembalikan utuh saat selesai sewa.</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-xs font-medium text-slate-500">Mulai Ngekos</div>
                <div class="mt-1 text-lg font-bold text-navy">Bisa di Hari H</div>
                <p class="mt-1 text-xs text-slate-500">Atau pesan hingga 2 bulan sebelum masuk.</p>
            </div>
        </section>

        {{-- 3. FASILITAS LENGKAP (TERKELOMPOK) --}}
        <section class="grid gap-5 md:grid-cols-3">
            {{-- Kamar --}}
            <x-owner.card title="Fasilitas Kamar">
                <ul class="grid grid-cols-2 gap-2.5 p-4 text-sm text-slate-700">
                    @foreach (['AC', 'Kasur', 'Lemari / Storage', 'Bantal & Guling', 'Jendela', 'Ventilasi', 'Cermin', 'Termasuk Listrik'] as $item)
                        <li class="flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0 text-brand" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-owner.card>

            {{-- Kamar Mandi --}}
            <x-owner.card title="Kamar Mandi Pribadi">
                <div class="space-y-3 p-4">
                    <ul class="space-y-2.5 text-sm text-slate-700">
                        @foreach (['Kamar Mandi Dalam', 'Kloset Duduk', 'Shower'] as $item)
                            <li class="flex items-center gap-2">
                                <svg class="h-4 w-4 shrink-0 text-brand" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-500">Setiap unit kamar dilengkapi kamar mandi pribadi untuk kenyamanan dan privasi penghuni.</p>
                </div>
            </x-owner.card>

            {{-- Umum & Parkir --}}
            <x-owner.card title="Fasilitas Umum & Parkir">
                <ul class="space-y-2.5 p-4 text-sm text-slate-700">
                    @foreach (array_unique(array_merge(DemoSite::facilities(), ['Parkir Mobil', 'Parkir Motor & Sepeda'])) as $f)
                        <li class="flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0 text-brand" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            <span>{{ $f }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-owner.card>
        </section>

        {{-- 4. LOKASI & LINGKUNGAN SEKITAR --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="flex flex-col justify-between gap-6 md:flex-row md:items-center">
                <div class="max-w-xl space-y-2">
                    <span class="text-xs font-semibold tracking-wider text-brand-700 uppercase">Lokasi &amp; Lingkungan Sekitar</span>
                    <h2 class="text-lg font-bold text-navy">{{ DemoSite::ADDRESS }}</h2>
                    <p class="text-sm leading-relaxed text-slate-600">
                        Berada di kawasan hunian Sungai Harapan, Sekupang yang tenang dan aman. Dekat dengan fasilitas umum seperti Gereja Toraja Jemaat Batam (± 2,4 km), area perkantoran Sekupang, serta akses menuju Pelabuhan Feri Sekupang.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap gap-2.5">
                    <a href="https://maps.google.com/?q={{ urlencode(DemoSite::ADDRESS) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-navy transition hover:bg-slate-50">
                        <svg class="h-4 w-4 text-brand" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                        <span>Lihat Peta</span>
                    </a>
                    <a href="{{ route('site.rooms') }}" class="rounded-lg bg-navy px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-navy-700">
                        Cek Ketersediaan Kamar
                    </a>
                </div>
            </div>
        </section>

        {{-- 5. CTA AKHIR --}}
        <section class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-brand/25 bg-brand-50/70 p-6 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-base font-bold text-navy">Siap pindah ke Kos Sodentna?</h2>
                <p class="mt-0.5 text-sm text-slate-600">Cek kamar yang sedang tersedia atau gabung daftar tunggu jika kamar penuh.</p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('site.waitlist') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-navy transition hover:bg-slate-50">
                    Ikut Daftar Tunggu
                </a>
                <a href="{{ route('site.apply') }}" class="rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-brand-700">
                    Ajukan Sewa Sekarang
                </a>
            </div>
        </section>

    </div>
</x-site.layout>