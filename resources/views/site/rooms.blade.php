<x-site.layout title="Ketersediaan Kamar" active="rooms">
    {{-- Header Halaman & Legenda Status --}}
    <div class="flex flex-col justify-between gap-4 border-b border-slate-200/80 pb-5 sm:flex-row sm:items-end">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-navy sm:text-2xl">Pilih Kamar Tersedia</h1>
            <p class="mt-1 text-sm text-slate-500">Klik pada kamar yang tersedia untuk melihat fasilitas lengkap, ukuran, dan rincian biaya sewa.</p>
        </div>

        <div class="flex flex-wrap items-center gap-4 rounded-lg border border-slate-200/80 bg-white px-3.5 py-2 text-xs font-medium text-slate-600">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-emerald-100"></span>
                Tersedia
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-amber-400 ring-2 ring-amber-100"></span>
                Dipesan
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-slate-300"></span>
                Terisi / Perbaikan
            </span>
        </div>
    </div>

    {{-- Denah Grid Kamar per Lantai --}}
    @php $defaultSlug = array_key_first($types); @endphp
    <div class="space-y-6">
        @foreach ($floors as $floor => $rooms)
            @php
                $availableCount = collect($rooms)->where('st', 'Tersedia')->count();
            @endphp

            <section class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs">
                {{-- Header Lantai --}}
                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-4 py-3.5 sm:px-5">
                    <div class="flex items-center gap-2.5">
                        <span class="h-2 w-2 rounded-full bg-navy"></span>
                        <h2 class="text-sm font-semibold text-navy sm:text-base">{{ $floor }}</h2>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $availableCount > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $availableCount > 0 ? $availableCount . ' kamar tersedia' : 'Penuh' }}
                    </span>
                </div>

                {{-- Grid Kartu Kamar --}}
                <div class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-3 sm:gap-4 sm:p-5 md:grid-cols-4 lg:grid-cols-5">
                    @foreach ($rooms as $r)
                        @php
                            $roomSlug = $r['slug'] ?? $r['type'] ?? $defaultSlug;
                            $typeInfo = $types[$roomSlug] ?? null;
                            $roomTypeName = $r['type_name'] ?? ($typeInfo['name'] ?? null);
                            $roomPrice = $r['price'] ?? ($typeInfo['price'] ?? null);
                        @endphp

                        @if ($r['st'] === 'Tersedia')
                            <a
                                href="{{ route('site.room', [$roomSlug, 'kamar' => $r['id'], 'kode' => $r['code']]) }}"
                                class="group relative flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 transition-all duration-150 hover:-translate-y-0.5 hover:border-brand hover:shadow-md hover:shadow-brand/10"
                            >
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="text-xs font-medium text-slate-400">Kamar</span>
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Tersedia
                                        </span>
                                    </div>

                                    <div class="mt-1 text-2xl font-bold tracking-tight text-navy group-hover:text-brand-700">
                                        {{ $r['code'] }}
                                    </div>

                                    @if ($roomTypeName)
                                        <div class="mt-1 line-clamp-1 text-xs font-medium text-slate-600">
                                            {{ $roomTypeName }}
                                        </div>
                                    @endif
                                </div>

                                <div class="mt-4 border-t border-slate-100 pt-3">
                                    @if ($roomPrice)
                                        <div class="text-xs font-semibold text-navy">
                                            {{ $roomPrice }}<span class="font-normal text-slate-400">/bln</span>
                                        </div>
                                    @endif
                                    <div class="mt-1.5 inline-flex items-center gap-1 text-xs font-semibold text-brand-700 group-hover:text-brand">
                                        <span>Lihat detail</span>
                                        <svg class="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                        </svg>
                                    </div>
                                </div>
                            </a>
                        @else
                            <div class="flex flex-col justify-between rounded-xl border p-4 {{ $r['st'] === 'Dipesan' ? 'border-amber-200/80 bg-amber-50/30' : 'border-slate-200/70 bg-slate-50/70' }}">
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="text-xs font-medium text-slate-400">Kamar</span>
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $r['st'] === 'Dipesan' ? 'bg-amber-100/80 text-amber-800' : 'bg-slate-200/70 text-slate-500' }}">
                                            {{ $r['st'] }}
                                        </span>
                                    </div>

                                    <div class="mt-1 text-2xl font-bold tracking-tight {{ $r['st'] === 'Dipesan' ? 'text-navy/75' : 'text-slate-400' }}">
                                        {{ $r['code'] }}
                                    </div>

                                    @if ($roomTypeName)
                                        <div class="mt-1 line-clamp-1 text-xs text-slate-400">
                                            {{ $roomTypeName }}
                                        </div>
                                    @endif
                                </div>

                                <div class="mt-4 border-t border-slate-200/60 pt-3">
                                    <span class="text-xs text-slate-400">
                                        {{ $r['st'] === 'Dipesan' ? 'Menunggu konfirmasi' : 'Tidak tersedia' }}
                                    </span>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    {{-- Banner Daftar Tunggu --}}
    <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 text-sm sm:flex-row sm:items-center">
        <div class="space-y-0.5">
            <div class="font-semibold text-navy">Kamar yang Anda inginkan sedang penuh?</div>
            <p class="text-xs text-slate-500 sm:text-sm">Masuk ke daftar tunggu agar pengelola langsung menghubungi Anda saat ada kamar kosong.</p>
        </div>
        <a href="{{ route('site.waitlist') }}" class="shrink-0 rounded-lg bg-navy px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-navy-700 sm:text-sm">
            Gabung Daftar Tunggu
        </a>
    </div>
</x-site.layout>