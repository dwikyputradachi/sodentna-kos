@php
    $steps = [
        [
            'no' => '01',
            'phase' => 'pengajuan',
            'phase_label' => 'Tahap 1 · Pengajuan Sewa',
            'title' => 'Buka Menu Pengajuan Sewa',
            'desc' => 'Dari halaman utama Kos Sodentna, klik menu Pengajuan Sewa di bilah navigasi atas atau tekan tombol Ajukan Sewa untuk mulai mendaftar.',
            'tip' => 'Pastikan Anda sudah melihat tipe kamar yang diminati pada menu Ketersediaan Kamar.',
            'img' => 'Artboard 1.png',
        ],
        [
            'no' => '02',
            'phase' => 'pengajuan',
            'phase_label' => 'Tahap 1 · Pengajuan Sewa',
            'title' => 'Pilih Jenis Sewa & Nomor Kamar',
            'desc' => 'Pilih paket sewa (1 orang / 2 orang / harian) —> Pilih nomor kamar yang tersedia (warna hijau).',
            'tip' => 'Kamar yang sudah terisi tidak dapat dipilih.',
            'img' => 'Artboard 2.png',
        ],
        [
            'no' => '03',
            'phase' => 'pengajuan',
            'phase_label' => 'Tahap 1 · Pengajuan Sewa',
            'title' => 'Isi Data Diri & Kontak Darurat',
            'desc' => 'Lengkapi seluruh biodata sesuai KTP (Nama Lengkap, NIK, Alamat Asal, Pekerjaan/Kampus) serta data kontak darurat keluarga/wali.',
            'tip' => 'Gunakan nomor WhatsApp aktif yang benar karena akun login dan kuitansi resmi dikirim ke nomor ini.',
            'img' => 'Artboard 3.png',
        ],
        [
            'no' => '04',
            'phase' => 'pengajuan',
            'phase_label' => 'Tahap 1 · Pengajuan Sewa',
            'title' => 'Setujui Tata Tertib, Tanda Tangan & Kirim',
            'desc' => 'Baca seluruh peraturan kos, centang kotak persetujuan, bubuhkan tanda tangan digital pada kotak yang tersedia, lalu klik tombol Kirim Pengajuan.',
            'tip' => 'Jika ada bagian yang terlewat, kotak peringatan di bagian atas akan menunjukkan kolom yang perlu dilengkapi.',
            'img' => 'Artboard 5.png',
        ],
        [
            'no' => '05',
            'phase' => 'status',
            'phase_label' => 'Tahap 2 · Verifikasi & Login',
            'title' => 'Simpan Kode Pengajuan Anda',
            'desc' => 'Setelah terkirim, sistem menampilkan kode unik pengajuan (contoh: SDN-43608). Tekan Salin atau Simpan ke WhatsApp Saya agar kode tidak hilang.',
            'tip' => 'Kamar baru akan dikunci setelah pengajuan Anda ditinjau dan disetujui oleh pengelola kos.',
            'img' => 'Artboard 6.png',
        ],
        [
            'no' => '06',
            'phase' => 'status',
            'phase_label' => 'Tahap 2 · Verifikasi & Login',
            'title' => 'Cek Status Pengajuan Secara Berkala',
            'desc' => 'Buka menu Status Pengajuan di navigasi atas, masukkan Kode Pengajuan beserta 4 digit terakhir nomor WhatsApp yang didaftarkan, lalu klik Cek status.',
            'tip' => 'Lupa kode pengajuan? Hubungi pengelola melalui WhatsApp untuk dikirimkan ulang.',
            'img' => 'Artboard 7.png',
        ],
        [
            'no' => '07',
            'phase' => 'status',
            'phase_label' => 'Tahap 2 · Verifikasi & Login',
            'title' => 'Tunggu Persetujuan & Akun WhatsApp dari Pengelola',
            'desc' => 'Status akan berubah dari Menunggu ditinjau menjadi Disetujui setelah dikonfirmasi pengelola. Pengelola akan mengirimkan informasi akun dan kata sandi awal lewat WhatsApp.',
            'tip' => 'Setelah pesan akun diterima, Anda sudah dapat masuk ke Portal Penghuni.',
            'img' => 'Artboard 9.png',
        ],
        [
            'no' => '08',
            'phase' => 'status',
            'phase_label' => 'Tahap 2 · Verifikasi & Login',
            'title' => 'Masuk ke Portal Penghuni',
            'desc' => 'Klik tombol Masuk di pojok kanan atas website, lalu masukkan nomor WhatsApp terdaftar dan kata sandi dari pengelola, kemudian tekan Masuk.',
            'tip' => 'Centang opsi Ingat saya jika menggunakan perangkat pribadi agar tidak perlu login berulang kali.',
            'img' => 'Artboard 10.png',
        ],
        [
            'no' => '09',
            'phase' => 'tagihan',
            'phase_label' => 'Tahap 3 · Tagihan & Kuitansi',
            'title' => 'Cek Ringkasan Hunian & Menu Tagihan',
            'desc' => 'Di beranda portal, Anda dapat melihat nomor kamar, tarif sewa, nominal deposit, serta tagihan awal yang jatuh tempo. Klik menu Tagihan di bilah atas atau tombol Lihat Tagihan.',
            'tip' => 'Demi keamanan akun, segera ganti kata sandi bawaan pengelola melalui menu Profil.',
            'img' => 'Artboard 11.png',
        ],
        [
            'no' => '10',
            'phase' => 'tagihan',
            'phase_label' => 'Tahap 3 · Tagihan & Kuitansi',
            'title' => 'Pilih Metode Pembayaran',
            'desc' => 'Pada rincian tagihan, pilih metode pembayaran yang diinginkan: Transfer Bank (kirim bukti transfer) atau Tunai / Cash (serahkan langsung ke pengelola).',
            'tip' => 'Rincian tagihan awal sudah mencakup biaya sewa bulan pertama beserta dana titipan deposit.',
            'img' => 'Artboard 12.png',
        ],
        [
            'no' => '11',
            'phase' => 'tagihan',
            'phase_label' => 'Tahap 3 · Tagihan & Kuitansi',
            'title' => 'Kirim Bukti Transfer di Website',
            'desc' => 'Salin rekening, transfer sesuai nominal dan pilih foto bukti. Periksa pratinjau, lalu tekan Kirim konfirmasi ke Pengelola.',
            'tip' => 'Tunggu verifikasi. Jika diminta memperbaiki foto, kirim ulang buktinya. Jangan transfer dua kali.',
            'img' => 'Artboard 13.png',
        ],
        [
            'no' => '12',
            'phase' => 'tagihan',
            'phase_label' => 'Tahap 3 · Tagihan & Kuitansi',
            'title' => 'Status Lunas & Akses Kuitansi Resmi',
            'desc' => 'Setelah pembayaran diverifikasi pengelola, status tagihan otomatis berubah menjadi Lunas dan tautan Lihat Kuitansi dapat dibuka atau diunduh kapan saja.',
            'tip' => 'Seluruh riwayat pembayaran bulanan berikutnya juga tersimpan rapi di menu Riwayat Pembayaran.',
            'img' => 'Artboard 14.png',
        ],
    ];
@endphp

<x-site.layout title="Panduan Pendaftaran & Portal Penghuni" active="guide">
    <div
        x-data="{
            tab: 'semua',
            zoomImg: null,
            zoomTitle: ''
        }"
        class="space-y-8"
    >
        {{-- Hero Header --}}
        <section class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-2xs sm:p-8">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                <div class="max-w-2xl space-y-2.5">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
                        Panduan Langkah demi Langkah
                    </span>
                    <h1 class="text-2xl font-bold tracking-tight text-navy sm:text-3xl">
                        Cara Daftar Kos hingga Bayar Tagihan
                    </h1>
                    <p class="text-sm leading-relaxed text-slate-600 sm:text-base">
                        Ikuti 12 langkah singkat berikut mulai dari pengajuan sewa kamar online, pengecekan status persetujuan, masuk ke portal penghuni, hingga unduh kuitansi resmi.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a
                        href="{{ route('site.apply') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-2xs transition hover:bg-brand-700"
                    >
                        <span>Mulai Ajukan Sewa</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-navy transition hover:bg-slate-50"
                    >
                        Masuk Portal
                    </a>
                </div>
            </div>

            {{-- Filter Tahap --}}
            <div class="mt-6 flex flex-wrap gap-2 border-t border-slate-100 pt-5 text-xs sm:text-sm">
                <button
                    type="button"
                    @click="tab = 'semua'"
                    :class="tab === 'semua' ? 'bg-navy text-white shadow-2xs' : 'bg-slate-100/80 text-slate-600 hover:bg-slate-200/70 hover:text-navy'"
                    class="rounded-lg px-3.5 py-2 font-semibold transition"
                >
                    Semua Langkah (12)
                </button>
                <button
                    type="button"
                    @click="tab = 'pengajuan'"
                    :class="tab === 'pengajuan' ? 'bg-navy text-white shadow-2xs' : 'bg-slate-100/80 text-slate-600 hover:bg-slate-200/70 hover:text-navy'"
                    class="rounded-lg px-3.5 py-2 font-semibold transition"
                >
                    1. Pengajuan Sewa (01–04)
                </button>
                <button
                    type="button"
                    @click="tab = 'status'"
                    :class="tab === 'status' ? 'bg-navy text-white shadow-2xs' : 'bg-slate-100/80 text-slate-600 hover:bg-slate-200/70 hover:text-navy'"
                    class="rounded-lg px-3.5 py-2 font-semibold transition"
                >
                    2. Status &amp; Login (05–08)
                </button>
                <button
                    type="button"
                    @click="tab = 'tagihan'"
                    :class="tab === 'tagihan' ? 'bg-navy text-white shadow-2xs' : 'bg-slate-100/80 text-slate-600 hover:bg-slate-200/70 hover:text-navy'"
                    class="rounded-lg px-3.5 py-2 font-semibold transition"
                >
                    3. Tagihan &amp; Kuitansi (09–12)
                </button>
            </div>
        </section>

        {{-- Daftar Langkah Panduan --}}
        <section class="space-y-6">
            @foreach ($steps as $s)
                <article
                    x-show="tab === 'semua' || tab === '{{ $s['phase'] }}'"
                    class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs transition hover:border-slate-300"
                >
                    <div class="grid items-center gap-6 p-5 sm:p-7 lg:grid-cols-12">
                        {{-- Keterangan Langkah --}}
                        <div class="space-y-3.5 lg:col-span-5">
                            <div class="flex items-center gap-2.5">
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-navy text-xs font-bold text-white tabular-nums">
                                    {{ $s['no'] }}
                                </span>
                                <span class="rounded-md bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">
                                    {{ $s['phase_label'] }}
                                </span>
                            </div>

                            <h2 class="text-lg font-bold text-navy sm:text-xl">
                                {{ $s['title'] }}
                            </h2>

                            <p class="text-sm leading-relaxed text-slate-600">
                                {{ $s['desc'] }}
                            </p>

                            <div class="rounded-xl border border-slate-200/80 bg-slate-50 px-3.5 py-2.5 text-xs leading-relaxed text-slate-600">
                                <span class="font-semibold text-navy">Catatan:</span> {{ $s['tip'] }}
                            </div>
                        </div>

                        @if (in_array($s['no'], ['10','11'], true))
                            <div class="rounded-xl bg-brand-50 p-5 text-sm text-navy lg:col-span-7">
                                <strong>{{ $s['no'] === '10' ? 'Tunai' : 'Menunggu Verifikasi' }}</strong>
                                <p class="mt-2">{{ $s['no'] === '10' ? 'Temui Pengelola. Pengelola mencatat uang tunai yang diterima.' : 'Bukti masuk ke portal pengelola. Anda tidak perlu mengirim pesan WhatsApp.' }}</p>
                            </div>
                        @else
                        {{-- Gambar Screenshot --}}
                        <div class="lg:col-span-7">
                            <button
                                type="button"
                                @click="zoomImg = '{{ asset('images/panduan/' . $s['img']) }}'; zoomTitle = 'Langkah {{ $s['no'] }} — {{ $s['title'] }}'"
                                class="group relative block w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100 text-left focus:outline-none focus:ring-2 focus:ring-brand"
                            >
                                <img
                                    src="{{ asset('images/panduan/' . $s['img']) }}"
                                    alt="Langkah {{ $s['no'] }}: {{ $s['title'] }}"
                                    loading="lazy"
                                    class="aspect-video w-full object-contain bg-white transition duration-200 group-hover:scale-[1.01]"
                                >
                                <span class="absolute bottom-2.5 right-2.5 inline-flex items-center gap-1 rounded-lg bg-navy/85 px-2.5 py-1 text-[11px] font-medium text-white opacity-90 backdrop-blur-xs transition group-hover:bg-navy">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607ZM10.5 7.5v6m3-3h-6" />
                                    </svg>
                                    <span>Perbesar</span>
                                </span>
                            </button>
                        </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </section>

        {{-- CTA Bawah --}}
        <section class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-brand/20 bg-brand-50/70 p-6 sm:flex-row sm:items-center sm:p-7">
            <div class="space-y-1">
                <h3 class="text-base font-bold text-navy sm:text-lg">Siap mengajukan sewa kamar di Kos Sodentna?</h3>
                <p class="text-sm text-slate-600">Cek kamar yang tersedia sekarang atau hubungi pengelola jika ada pertanyaan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a
                    href="{{ route('site.rooms') }}"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-navy transition hover:bg-slate-50"
                >
                    Cek Ketersediaan Kamar
                </a>
                <a
                    href="{{ route('site.apply') }}"
                    class="rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-2xs transition hover:bg-brand-700"
                >
                    Isi Formulir Pengajuan
                </a>
            </div>
        </section>

        {{-- Lightbox Perbesar Gambar --}}
        <div
            x-show="zoomImg !== null"
            x-cloak
            x-transition.opacity.duration.150ms
            @keydown.escape.window="zoomImg = null"
            @click="zoomImg = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-xs"
        >
            <div @click.stop class="w-full max-w-5xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 sm:px-5">
                    <p class="text-xs font-semibold text-navy sm:text-sm" x-text="zoomTitle"></p>
                    <button
                        type="button"
                        @click="zoomImg = null"
                        class="rounded-lg px-2.5 py-1 text-xs font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-navy"
                    >
                        Tutup ✕
                    </button>
                </div>
                <div class="bg-slate-100 p-2 sm:p-4">
                    <img :src="zoomImg" :alt="zoomTitle" class="mx-auto max-h-[78vh] w-auto rounded-lg object-contain">
                </div>
            </div>
        </div>
    </div>
</x-site.layout>