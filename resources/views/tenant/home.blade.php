@php
    use App\Support\Owner\{Billing, Fmt};
    use App\Support\Tenant\DemoTenant;
    $wa = 'https://wa.me/' . Billing::phone(DemoTenant::OWNER_WA) . '?text=' . rawurlencode('Halo pengelola Kos Sodentna, saya ' . $tenant->name . ' ingin bertanya seputar sewa kamar.');
@endphp

<x-tenant.layout title="Beranda" active="home">
    <div class="space-y-6">

        {{-- Greeting Header --}}
        <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
            <div>
                <span class="text-[11px] font-semibold tracking-[0.14em] text-brand-700 uppercase">Portal Penghuni · Kos Sodentna</span>
                <h1 class="mt-0.5 text-2xl font-semibold tracking-tight text-navy">Halo, {{ explode(' ', $tenant->name)[0] }}.</h1>
                <p class="text-sm text-slate-500">Ringkasan hunian, status sewa, dan jadwal pembayaran Anda.</p>
            </div>
            <div class="text-xs text-slate-400">{{ now('Asia/Jakarta')->translatedFormat('l, d F Y') }}</div>
        </div>

        @if (! $rental)
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-xs">
                <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-navy">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                </div>
                <p class="mt-3 text-base font-semibold text-navy">Belum ada sewa aktif</p>
                <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">Silakan hubungi pengelola jika pengajuan Anda sudah disetujui namun status kamar belum tampil.</p>
            </div>
        @else
            <div class="grid gap-5 lg:grid-cols-12">

                {{-- KARTU KIRI: KAMAR ANDA (SIGNATURE NAVY CARD) --}}
                <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-navy via-[#173661] to-[#0d6e68] p-6 text-white shadow-sm lg:col-span-7">
                    <div class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-white/5"></div>

                    <div class="relative flex h-full flex-col justify-between space-y-6">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="text-[11px] font-medium tracking-wider text-white/70 uppercase">Kamar Anda</span>
                                <div class="mt-1 flex items-baseline gap-2.5">
                                    <span class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $rental->room->code }}</span>
                                    <span class="text-sm font-medium text-brand-100">{{ $rental->room->type->name }}</span>
                                </div>
                                <p class="mt-1 text-xs text-white/75">
                                    {{ $rental->room->floor->name }} · Sewa {{ $rental->mode === 'daily' ? 'Harian' : 'Bulanan' }}
                                    · {{ $rental->mode === 'daily' ? Fmt::date($rental->start_date) . ' – ' . Fmt::date($rental->end_date) : 'Mulai ' . Fmt::date($rental->start_date) }}
                                </p>
                            </div>

                            <div class="shrink-0 rounded-full bg-white/95 px-0.5 py-0.5 shadow-2xs">
                                <x-owner.badge :label="$rental->statusLabel()" />
                            </div>
                        </div>

                        {{-- Grid Detail Sewa & Deposit --}}
                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                            <div class="rounded-xl border border-white/15 bg-white/10 px-3.5 py-2.5 backdrop-blur-xs">
                                <span class="block text-[11px] text-white/70">Tarif Sewa</span>
                                <span class="mt-0.5 block text-sm font-semibold tabular-nums">
                                    {{ Fmt::rp($rental->rate) }}<span class="text-xs font-normal text-white/75">/{{ $rental->mode === 'daily' ? 'mlm' : 'bln' }}</span>
                                </span>
                            </div>

                            <div class="rounded-xl border border-white/15 bg-white/10 px-3.5 py-2.5 backdrop-blur-xs">
                                <span class="block text-[11px] text-white/70">Deposit (Titipan)</span>
                                <span class="mt-0.5 block text-sm font-semibold tabular-nums">{{ Fmt::rp($rental->deposit_amount) }}</span>
                            </div>

                            <div class="col-span-2 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2.5 backdrop-blur-xs sm:col-span-1">
                                <span class="block text-[11px] text-white/70">Penghuni &amp; Siklus</span>
                                <span class="mt-0.5 block truncate text-xs font-semibold">
                                    {{ $rental->occupants }} org{{ $rental->billing_anchor_day ? ' · Tgl ' . $rental->billing_anchor_day : '' }}
                                </span>
                            </div>
                        </div>

                        @if ($rental->co_occupant_name)
                            <p class="border-t border-white/10 pt-3 text-xs text-white/80">
                                Penghuni pendamping: <strong class="font-semibold text-white">{{ $rental->co_occupant_name }}</strong>
                            </p>
                        @endif
                    </div>
                </section>

                {{-- KARTU KANAN: PEMBAYARAN BERIKUTNYA --}}
                <section class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs lg:col-span-5">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Pembayaran Berikutnya</span>
                            @if ($next)
                                <x-owner.badge :label="$next['s']['label']" />
                            @elseif ($rental->status === 'reserved' && $first)
                                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800">Pembayaran Awal</span>
                            @else
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Terkendali</span>
                            @endif
                        </div>

                        @if ($next)
                            <div class="pt-1">
                                <div class="text-3xl font-bold tracking-tight text-navy tabular-nums">{{ Fmt::rp($next['i']->remaining()) }}</div>
                                <p class="mt-1 text-sm text-slate-600">{{ $next['i']->periodLabel() }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">Jatuh tempo <span class="font-medium text-slate-600">{{ Fmt::date($next['i']->effectiveDue()) }}</span></p>
                            </div>
                        @elseif ($rental->status === 'reserved' && $first)
                            <div class="pt-1">
                                <div class="text-3xl font-bold tracking-tight text-navy tabular-nums">{{ Fmt::rp($first['total']) }}</div>
                                <p class="mt-1 text-sm text-slate-600">Pembayaran awal untuk memulai sewa.</p>
                                <p class="mt-0.5 text-xs text-slate-400">Sudah termasuk sewa pertama &amp; deposit.</p>
                            </div>
                        @else
                            <div class="rounded-xl bg-slate-50 p-4">
                                <p class="text-sm font-medium text-navy">Tidak ada tagihan menunggu</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-500">Terima kasih sudah menyelesaikan pembayaran tepat waktu.</p>
                            </div>
                        @endif
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-2.5 border-t border-slate-100 pt-4">
                        <a href="{{ route('tenant.bills') }}" class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                            <span>Lihat Tagihan</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </a>
                        <a href="{{ route('tenant.history') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-navy transition hover:bg-slate-50">
                            Kuitansi
                        </a>
                    </div>
                </section>
            </div>

            @if ($invoices->isEmpty())
                @include('tenant._first-payment')
            @endif

            {{-- PINTASAN LAYANAN PENGHUNI --}}
            <section class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <a href="{{ route('tenant.bills') }}" class="group rounded-xl border border-slate-200 bg-white p-4 transition hover:border-brand">
                    <div class="text-xs font-semibold text-navy group-hover:text-brand-700">Tagihan &amp; Bayar</div>
                    <p class="mt-0.5 text-xs text-slate-500">Cek nominal &amp; konfirmasi</p>
                </a>
                <a href="{{ route('tenant.history') }}" class="group rounded-xl border border-slate-200 bg-white p-4 transition hover:border-brand">
                    <div class="text-xs font-semibold text-navy group-hover:text-brand-700">Riwayat &amp; Kuitansi</div>
                    <p class="mt-0.5 text-xs text-slate-500">Unduh bukti pembayaran</p>
                </a>
                <a href="{{ route('tenant.profile') }}" class="group rounded-xl border border-slate-200 bg-white p-4 transition hover:border-brand">
                    <div class="text-xs font-semibold text-navy group-hover:text-brand-700">Profil &amp; Kontak</div>
                    <p class="mt-0.5 text-xs text-slate-500">Data diri &amp; kontak darurat</p>
                </a>
                <a href="{{ $wa }}" target="_blank" rel="noopener noreferrer" class="group rounded-xl border border-slate-200 bg-white p-4 transition hover:border-brand">
                    <div class="text-xs font-semibold text-navy group-hover:text-brand-700">Hubungi Pengelola</div>
                    <p class="mt-0.5 text-xs text-slate-500">Bantuan langsung via WA</p>
                </a>
            </section>
        @endif
    </div>
</x-tenant.layout>