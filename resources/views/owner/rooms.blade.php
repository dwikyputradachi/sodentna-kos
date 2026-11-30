@php
    use App\Models\Room;
    use App\Support\Owner\Fmt;

    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'mb-1.5 block text-xs font-semibold text-slate-700';
    $totalRooms = collect($counts)->sum();
@endphp

<x-owner.layout title="Kamar & Lantai" active="rooms">
    <div class="space-y-6">
        {{-- Header & Tombol Aksi --}}
        <div x-data="{ f: null }" class="space-y-4">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
                <x-owner.header title="Kamar & Lantai" subtitle="Kelola denah kamar per lantai, status ketersediaan, dan tarif sewa." />

                <div class="flex flex-wrap items-center gap-2">
                    @foreach ([
                        'floor' => '+ Lantai',
                        'room' => '+ Kamar',
                        'type' => '+ Tipe Kamar',
                    ] as $k => $l)
                        <button
                            type="button"
                            @click="f = (f === '{{ $k }}' ? null : '{{ $k }}')"
                            :class="f === '{{ $k }}'
                                ? 'bg-navy text-white border-navy shadow-2xs'
                                : 'bg-white text-navy border-slate-300 hover:border-brand hover:bg-slate-50'"
                            class="rounded-lg border px-3.5 py-2 text-xs font-semibold transition"
                        >
                            {{ $l }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Notifikasi --}}
            @if (session('ok'))
                <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                    <span>{{ session('ok') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc space-y-0.5 pl-4">
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Form 1: Tambah Lantai --}}
            <div x-show="f === 'floor'" x-cloak>
                <x-owner.card title="Tambah lantai baru">
                    <form method="POST" action="{{ route('owner.floors.store') }}" class="flex flex-col gap-3 p-5 sm:flex-row sm:items-end">
                        @csrf
                        <label class="block sm:w-72">
                            <span class="{{ $lbl }}">Nama lantai</span>
                            <input name="name" placeholder="Mis. Lantai 1" required class="{{ $in }}">
                        </label>
                        <div class="flex items-center gap-2">
                            <button class="rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">Simpan Lantai</button>
                            <button type="button" @click="f = null" class="rounded-lg px-3 py-2 text-xs font-medium text-slate-500 hover:text-navy">Batal</button>
                        </div>
                    </form>
                </x-owner.card>
            </div>

            {{-- Form 2: Tambah Kamar --}}
            <div x-show="f === 'room'" x-cloak>
                <x-owner.card title="Tambah kamar baru">
                    <form method="POST" action="{{ route('owner.rooms.store') }}" class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
                        @csrf
                        <label class="block">
                            <span class="{{ $lbl }}">Nomor kamar</span>
                            <input name="code" placeholder="Mis. 101" required class="{{ $in }}">
                        </label>
                        <label class="block">
                            <span class="{{ $lbl }}">Lantai</span>
                            <select name="floor_id" required class="{{ $in }}">
                                @foreach ($floors as $fl)
                                    <option value="{{ $fl->id }}">{{ $fl->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="{{ $lbl }}">Tipe kamar</span>
                            <select name="room_type_id" required class="{{ $in }}">
                                @foreach ($types as $ty)
                                    <option value="{{ $ty->id }}">{{ $ty->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="{{ $lbl }}">Catatan <span class="font-normal text-slate-400">(opsional)</span></span>
                            <input name="notes" placeholder="Mis. Dekat tangga" class="{{ $in }}">
                        </label>
                        <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-4">
                            <button class="rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">Simpan Kamar</button>
                            <button type="button" @click="f = null" class="rounded-lg px-3 py-2 text-xs font-medium text-slate-500 hover:text-navy">Batal</button>
                            @if ($floors->isEmpty() || $types->isEmpty())
                                <span class="text-xs font-medium text-amber-700">Buat lantai dan tipe kamar terlebih dahulu sebelum menambah kamar.</span>
                            @endif
                        </div>
                    </form>
                </x-owner.card>
            </div>

            {{-- Form 3: Tambah Tipe Kamar --}}
            <div x-show="f === 'type'" x-cloak>
                <x-owner.card title="Tambah tipe kamar baru" note="Tarif bulanan otomatis menyesuaikan jumlah penghuni (1 atau 2 orang).">
                    @include('owner._type-form', ['action' => route('owner.types.store')])
                </x-owner.card>
            </div>
        </div>

        {{-- Ringkasan Jumlah Kamar Per Status --}}
        <div class="flex flex-wrap items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-4 py-3">
            <span class="mr-1 text-xs font-semibold text-navy">Total {{ $totalRooms }} Kamar:</span>
            @foreach (Room::STATUSES as $k => $label)
                <div class="inline-flex items-center gap-1.5 rounded-lg bg-slate-50 px-2.5 py-1">
                    <x-owner.badge :label="$label" />
                    <span class="text-xs font-bold text-navy tabular-nums">{{ $counts[$k] ?? 0 }}</span>
                </div>
            @endforeach
        </div>

        {{-- Denah Kamar Per Lantai --}}
        <div class="space-y-5">
            @forelse ($floors as $fl)
                <x-owner.card :title="$fl->name" :note="$fl->rooms->count() . ' kamar terdaftar'">
                    @if ($fl->rooms->isEmpty())
                        <p class="p-6 text-center text-sm text-slate-500">Belum ada kamar di lantai ini.</p>
                    @else
                        <div class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
                            @foreach ($fl->rooms as $r)
                                @php
                                    $cardTone = match($r->status) {
                                        'available' => 'border-emerald-200 bg-emerald-50/40 hover:border-emerald-400',
                                        'reserved' => 'border-amber-200 bg-amber-50/40 hover:border-amber-400',
                                        'maintenance' => 'border-red-200 bg-red-50/40 hover:border-red-400',
                                        default => 'border-slate-200 bg-white hover:border-brand',
                                    };
                                @endphp
                                <a href="{{ route('owner.rooms.show', $r) }}" class="group flex flex-col justify-between rounded-xl border p-3.5 transition hover:-translate-y-0.5 hover:shadow-2xs {{ $cardTone }}">
                                    <div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-lg font-bold tracking-tight text-navy group-hover:text-brand-700">{{ $r->code }}</span>
                                            <span class="text-xs text-slate-300 transition group-hover:text-brand">→</span>
                                        </div>
                                        <div class="mt-0.5 truncate text-xs text-slate-500">{{ $r->type->name }}</div>
                                    </div>
                                    <div class="mt-3 pt-1">
                                        <x-owner.badge :label="$r->statusLabel()" />
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </x-owner.card>
            @empty
                <x-owner.card>
                    <div class="p-10 text-center">
                        <p class="text-sm font-medium text-slate-700">Belum ada lantai yang dibuat</p>
                        <p class="mt-1 text-xs text-slate-500">Klik tombol <strong>+ Lantai</strong> di kanan atas untuk mulai menyusun denah kamar.</p>
                    </div>
                </x-owner.card>
            @endforelse
        </div>

        {{-- Daftar Tipe Kamar & Tarif --}}
        <x-owner.card title="Tipe Kamar & Tarif Sewa" note="Klik pada salah satu tipe kamar untuk mengubah harga sewa atau deposit.">
            <div class="divide-y divide-slate-100">
                @forelse ($types as $ty)
                    <details class="group p-4 text-sm transition open:bg-slate-50/50">
                        <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-semibold text-navy">{{ $ty->name }}</span>
                                <span class="ml-1.5 text-xs text-slate-500">
                                    · {{ $ty->priceLabel() }} · Deposit <strong class="font-semibold text-slate-700">{{ Fmt::rp($ty->deposit_amount) }}</strong>
                                </span>
                            </div>
                            <span class="rounded-md bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 transition group-hover:bg-brand-100">
                                Ubah Tarif
                            </span>
                        </summary>
                        <div class="mt-4 rounded-xl border border-slate-200 bg-white">
                            @include('owner._type-form', ['action' => route('owner.types.update', $ty), 't' => $ty])
                        </div>
                    </details>
                @empty
                    <p class="p-6 text-center text-sm text-slate-500">Belum ada tipe kamar.</p>
                @endforelse
            </div>
        </x-owner.card>
    </div>
</x-owner.layout>