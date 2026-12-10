@php
    use App\Models\MaintenanceRecord as M;
    use App\Support\Owner\Fmt;

    $in = 'w-full rounded-md border border-slate-300 px-2.5 py-2 text-base sm:text-sm focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand';
    $tabs = ['terbuka' => 'Terbuka', 'selesai' => 'Selesai / batal', 'semua' => 'Semua'];
@endphp

<x-owner.layout title="Pemeliharaan" active="maintenance">
    <x-owner.header title="Pemeliharaan" subtitle="Catat masalah kamar, biaya, dan barang yang diganti. Riwayat tampil per kamar dan per penghuni." />

    @if (session('ok'))
        <div class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('ok') }}</div>
    @endif

    @if (session('err'))
        <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">{{ session('err') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-owner.stat label="Dilaporkan (belum dikerjakan)" :value="$stats['open']" />
        <x-owner.stat label="Sedang dikerjakan" :value="$stats['working']" />
        <x-owner.stat label="Selesai bulan ini" :value="$stats['done']" />
        <x-owner.stat label="Biaya selesai bulan ini" :value="Fmt::rp($stats['cost'])" />
    </div>

    <details class="rounded-lg border border-slate-200 bg-white" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-navy">+ Tiket baru</summary>
        <form method="POST" action="{{ route('owner.maintenance.store') }}" enctype="multipart/form-data" class="grid gap-3 border-t border-slate-100 p-4 text-sm sm:grid-cols-3">
            @csrf
            <input type="hidden" name="rid" value="{{ $rid }}">
            <label>
                <span class="mb-1 block font-medium">Kamar</span>
                <select name="room_id" required class="{{ $in }}">
                    @foreach ($rooms as $rm)
                        <option value="{{ $rm->id }}" @selected(old('room_id') == $rm->id)>{{ $rm->code }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sm:col-span-2">
                <span class="mb-1 block font-medium">Masalah</span>
                <input name="title" value="{{ old('title') }}" required maxlength="120" placeholder="mis. Lampu kamar mati" class="{{ $in }}">
            </label>
            <label>
                <span class="mb-1 block font-medium">Kategori</span>
                <select name="category" class="{{ $in }}">
                    @foreach ($categories as $c)
                        <option @selected(old('category') === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="mb-1 block font-medium">Tingkat</span>
                <select name="severity" class="{{ $in }}">
                    @foreach (M::SEVERITIES as $k => $l)
                        <option value="{{ $k }}" @selected(old('severity', 'medium') === $k)>{{ $l }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="mb-1 block font-medium">Penyebab</span>
                <select name="cause" class="{{ $in }}">
                    @foreach (M::CAUSES as $k => $l)
                        <option value="{{ $k }}">{{ $l }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="mb-1 block font-medium">Tanggal</span>
                <input type="date" name="reported_on" value="{{ old('reported_on', now('Asia/Jakarta')->toDateString()) }}" required class="{{ $in }}">
            </label>
            <label class="sm:col-span-2">
                <span class="mb-1 block font-medium">Keterangan</span>
                <input name="description" value="{{ old('description') }}" maxlength="1000" class="{{ $in }}">
            </label>
            <label>
                <span class="mb-1 block font-medium">Foto (opsional)</span>
                <input type="file" name="photo" accept="image/jpeg,image/png" class="block w-full text-xs file:mr-2 file:rounded-md file:border-0 file:bg-brand-50 file:px-2 file:py-1.5 file:text-brand-700">
            </label>
            <label class="flex items-center gap-2 pt-6">
                <input type="checkbox" name="block_room" value="1">
                <span>Kamar kosong ini tidak bisa ditempati selama diperbaiki</span>
            </label>
            <div class="sm:col-span-3">
                <button class="rounded-md bg-brand px-4 py-2.5 font-medium text-white hover:bg-brand-700">Buat tiket</button>
            </div>
        </form>
    </details>

    <form method="GET" action="{{ route('owner.maintenance') }}" class="flex flex-wrap gap-2">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari masalah, kamar, atau tukang" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-base sm:w-80 sm:text-sm">
        <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium">Cari</button>
    </form>

    <div class="flex gap-2 text-sm">
        @foreach ($tabs as $k => $l)
            <a href="{{ route('owner.maintenance', ['status' => $k, 'q' => $q ?: null]) }}" class="rounded-md px-3 py-1.5 {{ $status === $k ? 'bg-navy text-white' : 'border border-slate-300 bg-white' }}">
                {{ $l }}
            </a>
        @endforeach
    </div>

    <x-owner.card>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        @foreach (['Tiket', 'Kamar', 'Masalah', 'Dilaporkan', 'Tingkat', 'Biaya', 'Status'] as $h)
                            <th class="px-4 py-2 text-left text-xs font-medium text-slate-500">{{ $h }}</th>
                        @endforeach
                        <th class="px-4 py-2 text-right text-xs font-medium text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($records as $m)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium">
                                <a href="{{ route('owner.maintenance.show', $m) }}" class="text-brand-700 hover:underline">{{ $m->code() }}</a>
                            </td>
                            <td class="px-4 py-3">{{ $m->room->code }}</td>
                            <td class="px-4 py-3">
                                {{ $m->title }}
                                <div class="text-xs text-slate-400">
                                    {{ $m->category }}@if ($m->rental) · {{ $m->rental->tenant->name }}@endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-500">
                                {{ Fmt::date($m->reported_on) }}
                                <div class="text-xs text-slate-400">{{ $m->reported_by_type === 'tenant' ? 'oleh penghuni' : 'oleh pengelola' }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-500">{{ M::SEVERITIES[$m->severity] ?? $m->severity }}</td>
                            <td class="px-4 py-3">{{ $m->cost ? Fmt::rp($m->cost) : '—' }}</td>
                            <td class="px-4 py-3"><x-owner.badge :label="$m->statusLabel()" /></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('owner.maintenance.show', $m) }}" class="rounded-lg bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 transition hover:bg-brand-100">Detail</a>
                                    <form method="POST" action="{{ route('owner.maintenance.destroy', $m) }}" onsubmit="return confirm('Hapus tiket pemeliharaan {{ $m->code() }} secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-500">Tidak ada tiket.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-owner.card>
</x-owner.layout>