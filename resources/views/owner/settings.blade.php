@php
    use App\Support\Owner\Fmt;
    use App\Support\Site\DemoSite;
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'mb-1.5 block text-xs font-semibold text-slate-700';
@endphp

<x-owner.layout title="Pengaturan" active="settings">
    <div class="space-y-6">
        <x-owner.header title="Pengaturan" subtitle="Kelola konfigurasi properti, formulir pendaftaran, penagihan, dan otomasi WhatsApp." />

        <div x-data="{ tab: 'aturan' }" class="space-y-5">
            {{-- Navigasi Tab --}}
            <div class="flex gap-1 overflow-x-auto border-b border-slate-200 text-sm">
                @foreach ([
                    'aturan' => 'Aturan & Formulir',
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

            {{-- TAB 1: ATURAN & FORMULIR (TANDA TANGAN PEMILIK) --}}
            <div x-show="tab === 'aturan'" class="grid gap-4 md:grid-cols-2">
                <div class="flex flex-col justify-between rounded-xl border border-brand/30 bg-brand-50/40 p-5">
                    <div class="space-y-1.5">
                        <span class="inline-block rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700">Formulir Pendaftaran &amp; Cetak</span>
                        <h2 class="text-base font-semibold text-navy">Tanda Tangan Pemilik &amp; Aturan Pasutri</h2>
                        <p class="text-sm leading-relaxed text-slate-600">
                            Atur nama pemilik (Hesty Susiana), gambar/kanvas tanda tangan digital untuk formulir cetak, serta sakelar ketentuan pasangan suami istri.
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

            {{-- TAB 2: PROPERTI --}}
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

            {{-- TAB 3: PENAGIHAN --}}
            <div x-show="tab === 'penagihan'" x-cloak class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 text-sm">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="font-semibold text-navy">Konfigurasi Penagihan</h2>
                    <p class="text-xs text-slate-500">Aturan metode pembayaran dan siklus jatuh tempo tagihan bulanan.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="{{ $lbl }}">Metode pembayaran</span>
                        <input value="Transfer, Tunai" class="{{ $in }}">
                    </label>
                    <label class="block">
                        <span class="{{ $lbl }}">Pengingat sebelum jatuh tempo</span>
                        <input value="H-2" class="{{ $in }}">
                    </label>
                    <label class="block sm:col-span-2">
                        <span class="{{ $lbl }}">Mulai sewa tanggal 29, 30, 31</span>
                        <select class="{{ $in }} sm:max-w-md">
                            <option>Jatuh tempo di hari terakhir bulan pendek</option>
                            <option>Belum ditentukan</option>
                        </select>
                    </label>
                </div>
                <p class="text-xs text-slate-500">Nomor rekening transfer untuk penghuni diatur pada konfigurasi pembayaran awal.</p>
            </div>

            {{-- TAB 4: PESAN WHATSAPP --}}
            <div x-show="tab === 'pesan'" x-cloak class="space-y-4">
                <div class="flex flex-col items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-sm font-semibold text-navy">Pengiriman Otomatis (Bot WhatsApp)</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Aktifkan pengingat tagihan H-2, jatuh tempo, keterlambatan, dan kirim kuitansi otomatis.</p>
                    </div>
                    <a href="{{ route('owner.whatsapp') }}" class="shrink-0 rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">
                        Buka Pengaturan Bot WA →
                    </a>
                </div>

                <div class="grid gap-3 md:grid-cols-3">
                    @foreach (['reminder' => 'Pengingat H-2', 'due' => 'Jatuh Tempo', 'overdue' => 'Terlambat'] as $k => $l)
                        <div class="rounded-xl border border-slate-200 bg-white p-4 text-sm">
                            <div class="mb-1.5 text-xs font-semibold text-navy">{{ $l }}</div>
                            <p class="text-xs leading-relaxed text-slate-600">{{ $sample[$k] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- TAB 5: KEPUTUSAN OWNER --}}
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