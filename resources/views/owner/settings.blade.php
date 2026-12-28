@php
    use App\Support\Owner\Fmt;
    use App\Support\Site\DemoSite;

    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'mb-1.5 block text-xs font-semibold text-slate-700';
    $isMediaTab = $errors->has('file') || $errors->has('files') || $errors->has('files.*') || session('ok');
@endphp

<x-owner.layout title="Pengaturan" active="settings">
    <div class="space-y-6">
        <x-owner.header title="Pengaturan" subtitle="Kelola konfigurasi properti, foto & video promosi, formulir pendaftaran, dan otomasi WhatsApp." />

        @if (auth()->user()->role === \App\Models\User::OWNER)
            <a href="{{ route('owner.payment-settings') }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand/30 bg-white p-4 transition hover:bg-brand-50">
                <div>
                    <h2 class="font-semibold text-navy">Rekening &amp; Notifikasi WhatsApp</h2>
                    <p class="mt-1 text-sm text-slate-600">Atur rekening tujuan pembayaran dan aktifkan atau jeda notifikasi otomatis.</p>
                </div>
                <span class="text-sm font-semibold text-brand-700">Buka pengaturan →</span>
            </a>
        @endif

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

        <div x-data="{ tab: '{{ $isMediaTab ? 'media' : 'aturan' }}' }" class="space-y-5">
            {{-- Navigasi Tab --}}
            <div class="flex gap-1 overflow-x-auto border-b border-slate-200 text-sm">
                @foreach ([
                    'aturan' => 'Aturan & Formulir',
                    'media' => 'Foto & Video Kos',
                    'properti' => 'Properti',
                    'penagihan' => 'Penagihan',
                    'pesan' => 'Pesan WhatsApp',
                    'keputusan' => 'Keputusan Owner'
                ] as $k => $l)
                    <button
                        type="button"
                        @click="tab = '{{ $k }}'"
                        :class="tab === '{{ $k }}' ? 'border-brand font-semibold text-navy' : 'border-transparent text-slate-500 hover:text-navy'"
                        class="whitespace-nowrap border-b-2 px-3.5 py-2.5 transition"
                    >
                        {{ $l }}
                    </button>
                @endforeach
            </div>

            {{-- TAB 1: ATURAN & FORMULIR --}}
            <div x-show="tab === 'aturan'" class="grid gap-4 md:grid-cols-2">
                <div class="flex flex-col justify-between rounded-xl border border-brand/30 bg-brand-50/40 p-5">
                    <div class="space-y-1.5">
                        <span class="inline-block rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700">Formulir Pendaftaran &amp; Cetak</span>
                        <h2 class="text-base font-semibold text-navy">Tanda Tangan Pemilik</h2>
                        <p class="text-sm leading-relaxed text-slate-600">
                            Atur nama pemilik (Pengelola), dan tanda tangan digital untuk formulir yang disetujui.
                        </p>
                    </div>
                    <div class="mt-4 pt-2">
                        <a href="{{ route('owner.form.settings') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                            <span>Atur Formulir &amp; Tanda Tangan</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </a>
                    </div>
                </div>

                <div class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5">
                    <div class="space-y-1.5">
                        <span class="inline-block rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">Tarif &amp; Kapasitas</span>
                        <h2 class="text-base font-semibold text-navy">Harga Sewa, Deposit &amp; Tipe Kamar</h2>
                        <p class="text-sm leading-relaxed text-slate-600">
                            Kapasitas maksimal penghuni, tarif sewa bulanan (1 atau 2 orang), tarif sewa harian, dan nominal deposit diatur langsung per tipe kamar.
                        </p>
                    </div>
                    <div class="mt-4 pt-2">
                        <a href="{{ route('owner.rooms') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-navy transition hover:bg-slate-50">
                            <span>Buka Kamar &amp; Lantai →</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- TAB 2: FOTO & VIDEO KOS (DINAMIS UNTUK HALAMAN BERANDA & TENTANG KOS) --}}
            <div x-show="tab === 'media'" x-cloak class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="mb-4 border-b border-slate-100 pb-3">
                        <h2 class="text-base font-semibold text-navy">Foto &amp; Video Halaman Publik</h2>
                        <p class="text-xs text-slate-500">Pilih foto atau video yang ingin diganti. Perubahan langsung tampil di website.</p>
                    </div>

                    {{-- SLOT MEDIA UTAMA --}}
                    <div class="grid gap-5 md:grid-cols-2">
                        @foreach ($mediaSlots as $key => $meta)
                            @php
                                $url = $media[$key] ?? null;
                                $isHero = $key === 'photo_hero';
                                $preview = $url ?? ($isHero ? ($media['photo_main'] ?? null) : null);
                            @endphp
                            <div class="flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/50 p-4">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-navy">{{ $meta['label'] }}</span>
                                        @if ($url)
                                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800">Terpasang</span>
                                        @else
                                            <span class="rounded-full bg-slate-200/70 px-2 py-0.5 text-[11px] text-slate-600">{{ $preview ? 'Pakai foto kamar' : 'Belum ada' }}</span>
                                        @endif
                                    </div>

                                    @if ($isHero)
                                        <p class="text-xs text-slate-600">Foto besar di halaman depan. JPG, PNG, atau WebP, maksimal 5 MB. Sebaiknya foto mendatar (4:3).</p>
                                    @endif

                                    {{-- Pratinjau Media --}}
                                    @if ($preview)
                                        <div class="overflow-hidden rounded-lg border border-slate-200 bg-slate-900">
                                            @if ($meta['is_video'])
                                                <video src="{{ $url }}" controls preload="metadata" class="aspect-video w-full object-cover"></video>
                                            @else
                                                <img src="{{ $preview }}" alt="{{ $meta['label'] }}" class="{{ $isHero ? 'aspect-[4/3]' : 'aspect-video' }} w-full object-cover">
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                {{-- Form Unggah & Hapus --}}
                                <div class="mt-4 space-y-2 border-t border-slate-200/70 pt-3">
                                    <form method="POST" action="{{ route('owner.settings.media') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="slot" value="{{ $key }}">
                                        <input
                                            type="file"
                                            name="file"
                                            accept="{{ $meta['is_video'] ? 'video/mp4,video/webm,video/quicktime' : 'image/jpeg,image/png,image/webp' }}"
                                            required
                                            class="min-w-0 flex-1 text-xs text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100"
                                        >
                                        <button class="shrink-0 rounded-lg bg-brand px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-brand-700">
                                            {{ $isHero ? ($url ? 'Ganti foto' : 'Unggah foto') : 'Unggah' }}
                                        </button>
                                    </form>

                                    @if ($url)
                                        <form method="POST" action="{{ route('owner.settings.media.delete', $key) }}" onsubmit="return confirm('{{ $isHero ? 'Hapus foto khusus beranda? Beranda akan kembali memakai foto utama kamar jika tersedia.' : 'Hapus file ini dari halaman publik?' }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-xs font-medium text-red-600 hover:underline">Hapus file terpasang</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @php
                        $morePhotos = $media['more'] ?? [];
                        $maxMoreLimit = $maxMore ?? 5;
                    @endphp
                    <div class="mt-5 rounded-xl border border-slate-200/80 bg-slate-50/50 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-xs font-bold text-navy">Galeri Foto Tambahan ("More" · Maksimal {{ $maxMoreLimit }} Foto)</div>
                                <p class="text-[11px] text-slate-500">Foto tambahan akan muncul saat pengunjung menekan tombol "+ Foto Lainnya" di halaman Tentang Kos.</p>
                            </div>
                            <span class="rounded-full bg-slate-200/80 px-2.5 py-0.5 text-[11px] font-semibold text-navy">
                                {{ count($morePhotos) }} / {{ $maxMoreLimit }} Terpasang
                            </span>
                        </div>

                        @if (count($morePhotos) > 0)
                            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
                                @foreach ($morePhotos as $mp)
                                    <div class="group relative overflow-hidden rounded-lg border border-slate-200 bg-white">
                                        <img src="{{ $mp['url'] }}" alt="Foto tambahan" class="aspect-[4/3] w-full object-cover">
                                        <form method="POST" action="{{ route('owner.settings.media.delete', ['slot' => 'more', 'file' => $mp['name']]) }}" onsubmit="return confirm('Hapus foto ini?')" class="absolute top-1.5 right-1.5">
                                            @csrf
                                            @method('DELETE')
                                            <button class="rounded-md bg-red-600/90 px-2 py-0.5 text-[10px] font-semibold text-white shadow-xs hover:bg-red-700">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if (count($morePhotos) < $maxMoreLimit)
                            <form method="POST" action="{{ route('owner.settings.media') }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/70 pt-3">
                                @csrf
                                <input type="hidden" name="slot" value="more">
                                <input
                                    type="file"
                                    name="files[]"
                                    accept="image/jpeg,image/png,image/webp"
                                    multiple
                                    required
                                    class="min-w-0 flex-1 text-xs text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100"
                                >
                                <button class="shrink-0 rounded-lg bg-brand px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-brand-700">
                                    Unggah Foto Tambahan
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            {{-- TAB 3: PROPERTI --}}
            <div x-show="tab === 'properti'" x-cloak class="rounded-xl border border-slate-200 bg-white p-5 text-sm">
                <div class="mb-4 border-b border-slate-100 pb-3">
                    <h2 class="font-semibold text-navy">Informasi Dasar Properti</h2>
                    <p class="text-xs text-slate-500">Identitas kos yang tampil pada website publik dan kop dokumen.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        ['Nama properti', 'Kos Sodentna Kartini 6'],
                        ['Alamat', DemoSite::ADDRESS],
                        ['WhatsApp pengelola', '0813 6444 9270'],
                        ['Zona waktu', 'Asia/Jakarta']
                    ] as [$l, $v])
                        <label class="block">
                            <span class="{{ $lbl }}">{{ $l }}</span>
                            <input value="{{ $v }}" readonly class="{{ $in }} bg-slate-50 text-slate-600">
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- TAB 4: PENAGIHAN --}}
            <div x-show="tab === 'penagihan'" x-cloak class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="font-semibold text-navy">Konfigurasi Penagihan</h2>
                        <p class="text-xs text-slate-500">Aturan metode pembayaran dan siklus jatuh tempo tagihan bulanan (aktif di sistem).</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">Terkunci / Default</span>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="{{ $lbl }}">Metode pembayaran</span>
                        <input value="Transfer, Tunai" readonly class="{{ $in }} bg-slate-50 text-slate-600">
                    </label>
                    <label class="block">
                        <span class="{{ $lbl }}">Pengingat sebelum jatuh tempo</span>
                        <input value="H-3 (3 hari sebelum jatuh tempo)" readonly class="{{ $in }} bg-slate-50 text-slate-600">
                    </label>
                    <label class="block sm:col-span-2">
                        <span class="{{ $lbl }}">Mulai sewa tanggal 29, 30, 31</span>
                        <input value="Jatuh tempo di hari terakhir bulan pendek" readonly class="{{ $in }} bg-slate-50 text-slate-600 sm:max-w-md">
                    </label>
                </div>
                <p class="text-xs text-slate-500">
                    Jadwal kirim pengingat otomatis (H-3, Jatuh tempo, Terlambat) bisa dinyalakan/matikan di menu
                    <a href="{{ route('owner.whatsapp') }}" class="font-semibold text-brand-700 hover:underline">Pengiriman WhatsApp</a>.
                </p>
            </div>

            {{-- TAB 5: PESAN WHATSAPP --}}
            <div x-show="tab === 'pesan'" x-cloak class="space-y-4">
                <div class="flex flex-col items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-sm font-semibold text-navy">Pengiriman Otomatis (Bot WhatsApp)</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Aktifkan pengingat tagihan H-3, jatuh tempo, keterlambatan, dan kirim kuitansi otomatis.</p>
                    </div>
                    <a href="{{ route('owner.whatsapp') }}" class="shrink-0 rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">
                        Buka Pengaturan Bot WA →
                    </a>
                </div>

                <div class="grid gap-3 md:grid-cols-3">
                    @foreach (['reminder' => 'Pengingat H-3', 'due' => 'Jatuh Tempo', 'overdue' => 'Terlambat'] as $k => $l)
                        <div class="rounded-xl border border-slate-200 bg-white p-4 text-sm">
                            <div class="mb-1.5 text-xs font-semibold text-navy">{{ $l }}</div>
                            <p class="text-xs leading-relaxed text-slate-600">{{ $sample[$k] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- TAB 6: KEPUTUSAN OWNER --}}
            <div x-show="tab === 'keputusan'" x-cloak class="rounded-xl border border-amber-200 bg-amber-50/70 p-5 text-sm text-amber-900">
                <div class="mb-2 font-semibold">Perlu dikonfirmasi pemilik sebelum aturan dikunci</div>
                <ul class="list-disc space-y-1.5 pl-5 text-xs leading-relaxed text-amber-800">
                    @foreach ($decisions as $d)
                        <li>{{ $d }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</x-owner.layout>