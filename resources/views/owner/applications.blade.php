@php
    use App\Models\RentalApplication as A;
    use App\Support\Owner\Fmt;

    $totalApps = collect($counts)->sum();
@endphp

<x-owner.layout title="Pengajuan Sewa" active="applications">
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <x-owner.header title="Pengajuan Sewa" subtitle="Tinjau formulir calon penghuni sebelum menyetujui pemesanan kamar." />

            <a href="{{ route('owner.waitlist') }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-navy transition hover:border-brand hover:bg-slate-50">
                <span>Daftar Tunggu</span>
            </a>
        </div>

        {{-- Notifikasi --}}
        @if (session('ok'))
            <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                <span>{{ session('ok') }}</span>
            </div>
        @endif

        {{-- Bar Filter Status --}}
        <div class="flex flex-wrap items-center gap-1.5 rounded-xl border border-slate-200 bg-white p-3 text-xs">
            <a
                href="{{ route('owner.applications') }}"
                class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 font-semibold transition {{ ! $status ? 'bg-navy text-white shadow-2xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-navy' }}"
            >
                <span>Semua</span>
                <span class="rounded-full px-1.5 py-0.5 text-[11px] tabular-nums {{ ! $status ? 'bg-white/20 text-white' : 'bg-white text-slate-600' }}">
                    {{ $totalApps }}
                </span>
            </a>

            @foreach (A::STATUSES as $k => $l)
                @php $active = $status === $k; @endphp
                <a
                    href="{{ route('owner.applications', ['status' => $k]) }}"
                    class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 font-semibold transition {{ $active ? 'bg-navy text-white shadow-2xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-navy' }}"
                >
                    <span>{{ $l }}</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[11px] tabular-nums {{ $active ? 'bg-white/20 text-white' : 'bg-white text-slate-600' }}">
                        {{ $counts[$k] ?? 0 }}
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Tabel Daftar Pengajuan --}}
        <x-owner.card>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Kode</th>
                            <th class="px-4 py-3 text-left font-semibold">Pemohon</th>
                            <th class="px-4 py-3 text-left font-semibold">Pilihan Kamar</th>
                            <th class="px-4 py-3 text-left font-semibold">Rencana Masuk</th>
                            <th class="px-4 py-3 text-left font-semibold">Waktu Pengajuan</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($apps as $a)
                            <tr class="transition hover:bg-slate-50/70">
                                {{-- Kode Pengajuan --}}
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="inline-flex items-center gap-1 font-mono text-xs font-semibold text-navy">
                                        <span>{{ $a->code }}</span>
                                        <x-copy :text="$a->code" />
                                    </div>
                                </td>

                                {{-- Nama Pemohon --}}
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('owner.applications.show', $a) }}" class="font-semibold text-navy transition hover:text-brand-700 hover:underline">
                                        {{ $a->name }}
                                    </a>
                                    @if ($a->handoverInvitation)<div class="mt-1 text-xs font-semibold text-brand-700">Alih penghuni · Kamar {{ $a->room?->code }}</div>@endif
                                    @if ($a->name_2)
                                        <div class="mt-0.5 text-xs text-slate-500">&amp; {{ $a->name_2 }}</div>
                                    @endif
                                </td>

                                {{-- Tipe Kamar & Mode --}}
                                <td class="px-4 py-3.5 text-xs text-slate-600">
                                    <span class="font-medium text-slate-800">{{ $a->type->name }}</span>
                                    <span class="text-slate-400">·</span>
                                    <span>{{ $a->mode === 'daily' ? 'Harian' : 'Bulanan' }}</span>
                                    <span class="text-slate-400">·</span>
                                    <span>{{ $a->occupants }} orang</span>
                                </td>

                                {{-- Rencana Mulai Sewa --}}
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs font-medium text-slate-700">
                                    {{ Fmt::date($a->start_date) }}
                                </td>

                                {{-- Waktu Pengajuan Masuk --}}
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-500">
                                    {{ Fmt::date($a->created_at->timezone('Asia/Jakarta'), 'j M H:i') }}
                                </td>

                                {{-- Status --}}
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <x-owner.badge :label="$a->statusLabel()" />
                                </td>

                                {{-- Tombol Tinjau --}}
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <a href="{{ route('owner.applications.show', $a) }}" class="inline-flex items-center rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-100">
                                        Tinjau →
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Belum ada pengajuan sewa pada kategori ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>
    </div>
</x-owner.layout>