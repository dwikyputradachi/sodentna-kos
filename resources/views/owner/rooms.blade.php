@php
    use App\Support\Owner\Fmt;

    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'mb-1.5 block text-xs font-semibold text-slate-700';
    $totalRooms = collect($counts)->sum();
    $leaving = request()->query('tugas') === 'keluar';
    $floorPlan = !$leaving && request()->query('tampilan') === 'denah';
@endphp

<x-owner.layout title="Kamar & Lantai" active="rooms">
    <div class="space-y-4">
        <h1 class="text-xl font-semibold text-navy">Kamar &amp; Lantai</h1>
        <div id="daftar-kamar" class="room-tabs">
            <nav aria-label="Pilihan tampilan kamar" class="flex items-stretch gap-1 rounded-xl bg-slate-200/70 p-1 text-sm font-semibold sm:w-fit">
                @foreach (['daftar' => 'Denah kamar', 'keluar' => 'Penghuni keluar', 'denah' => 'Atur kamar'] as $key => $name)
                    @php
                        $selected = ($leaving ? 'keluar' : ($floorPlan ? 'denah' : 'daftar')) === $key;
                        $params = match ($key) {
                            'keluar' => ['tugas' => 'keluar'],
                            'denah' => ['tampilan' => 'denah'],
                            default => [],
                        };
                    @endphp
                    <a href="{{ route('owner.rooms', $params) }}" @if ($selected) aria-current="page" @endif
                       class="flex flex-1 items-center justify-center rounded-lg px-1 py-2 text-center sm:flex-none sm:px-5 {{ $selected ? 'bg-navy text-white' : 'text-slate-600 hover:bg-white hover:text-navy' }}">{{ $name }}</a>
                @endforeach
            </nav>
        </div>
        @if ($floorPlan || session('ok') || $errors->any())
        <div x-data="{ f: null }" class="space-y-4">
            @if ($floorPlan)
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold text-navy">Atur kamar &amp; tarif · {{ $totalRooms }} kamar</h2>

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

            @endif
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

            @if ($floorPlan)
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
            @endif
        </div>
        @endif

        @unless ($floorPlan)
            @include('owner._room-list')
        @endunless

        @if ($floorPlan)
        {{-- Denah Kamar Per Lantai --}}
        <div class="space-y-5">
            @forelse ($floors as $fl)
                <div x-data="{ editFloor: false }" class="rounded-xl border border-slate-200 bg-white shadow-2xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
                        <div>
                            <h2 class="text-sm font-semibold text-navy">{{ $fl->name }}</h2>
                            <p class="text-xs text-slate-500">{{ $fl->rooms->count() }} kamar terdaftar</p>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="editFloor = !editFloor" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 transition hover:border-brand hover:text-navy">
                                Ubah Nama
                            </button>
                            @if ($fl->rooms->isEmpty())
                                <form method="POST" action="{{ route('owner.floors.destroy', $fl) }}" onsubmit="return confirm('Hapus lantai {{ $fl->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700 transition hover:bg-red-100">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    {{-- Form Edit Nama Lantai --}}
                    <form x-show="editFloor" x-cloak method="POST" action="{{ route('owner.floors.update', $fl) }}" class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3">
                        @csrf
                        @method('PUT')
                        <input name="name" value="{{ $fl->name }}" required class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-brand focus:outline-none">
                        <button class="rounded-lg bg-brand px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">Simpan</button>
                        <button type="button" @click="editFloor = false" class="px-2 py-1 text-xs text-slate-500 hover:text-navy">Batal</button>
                    </form>

                    @if ($fl->rooms->isEmpty())
                        <p class="p-6 text-center text-sm text-slate-500">Belum ada kamar di lantai ini.</p>
                    @else
                        <div class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
                            @foreach ($fl->rooms->sortBy('code', SORT_NATURAL) as $r)
                                @php
                                    $cardTone = match($r->status) {
                                        'available' => 'border-emerald-200 bg-emerald-50/40 hover:border-emerald-400',
                                        'reserved' => 'border-amber-200 bg-amber-50/40 hover:border-amber-400',
                                        'maintenance' => 'border-red-200 bg-red-50/40 hover:border-red-400',
                                        default => 'border-slate-200 bg-white hover:border-brand',
                                    };
                                @endphp
                                <div
                                    x-data="{ menu: false }"
                                    :class="menu ? 'z-40' : 'z-0'"
                                    class="group relative flex flex-col justify-between rounded-xl border p-3.5 transition hover:-translate-y-0.5 hover:shadow-2xs {{ $cardTone }}"
                                >
                                    {{-- Area klik utama menuju Detail Kamar --}}
                                    <a href="{{ route('owner.rooms.show', $r) }}" class="absolute inset-0 z-0 rounded-xl" aria-label="Detail Kamar {{ $r->code }}"></a>

                                    <div class="relative z-20 flex items-start justify-between gap-1 pointer-events-none">
                                        <div class="min-w-0">
                                            <div class="text-lg font-bold tracking-tight text-navy group-hover:text-brand-700">{{ $r->code }}</div>
                                            <div class="mt-0.5 truncate text-xs text-slate-500">{{ $r->type->name }}</div>
                                        </div>

                                        {{-- Tombol Titik Tiga (Action Menu) --}}
                                        <div class="relative pointer-events-auto" @click.outside="menu = false">
                                            <button
                                                type="button"
                                                @click.stop="menu = !menu"
                                                class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition hover:bg-black/5 hover:text-navy"
                                                aria-label="Aksi kamar {{ $r->code }}"
                                            >
                                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M10 3a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM10 8.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM11.5 15.5a1.5 1.5 0 1 0-3 0 1.5 1.5 0 0 0 3 0Z" />
                                                </svg>
                                            </button>

                                            <div
                                                x-show="menu"
                                                x-cloak
                                                x-transition.origin.top.right
                                                class="absolute right-0 top-8 z-50 w-32 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 text-xs shadow-xl"
                                            >
                                                <a href="{{ route('owner.rooms.show', $r) }}" class="block px-3.5 py-2 font-medium text-slate-700 transition hover:bg-slate-50 hover:text-navy">
                                                    Detail
                                                </a>
                                                <a href="{{ route('owner.rooms.show', $r) }}#edit-kamar" class="block px-3.5 py-2 font-medium text-slate-700 transition hover:bg-slate-50 hover:text-brand-700">
                                                    Edit
                                                </a>
                                                <form method="POST" action="{{ route('owner.rooms.destroy', $r) }}" onsubmit="return confirm('Hapus kamar {{ $r->code }} secara permanen?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="block w-full px-3.5 py-2 text-left font-medium text-red-600 transition hover:bg-red-50">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="relative z-10 mt-3 pt-1 pointer-events-none [&>span]:max-w-full [&>span]:whitespace-normal">
                                        <x-owner.badge :label="$r->statusLabel()" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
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
        <x-owner.card title="Tipe Kamar & Tarif Sewa" note="Klik pada salah satu tipe kamar untuk mengubah harga sewa, deposit, atau menghapus tipe yang tidak terpakai.">
            <div class="divide-y divide-slate-100">
                @forelse ($types as $ty)
                    <details class="group p-4 text-sm transition open:bg-slate-50/50">
                        <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-semibold text-navy">{{ $ty->name }}</span>
                                <span class="ml-1.5 text-xs text-slate-500">
                                    · {{ $ty->priceLabel() }} · Deposit <strong class="font-semibold text-slate-700">{{ Fmt::rp($ty->deposit_amount) }}</strong>
                                    · {{ $ty->rooms_count }} kamar
                                </span>
                            </div>
                            <span class="rounded-md bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 transition group-hover:bg-brand-100">
                                Ubah / Hapus
                            </span>
                        </summary>
                        <div class="mt-4 rounded-xl border border-slate-200 bg-white">
                            @include('owner._type-form', ['action' => route('owner.types.update', $ty), 't' => $ty])

                            @if ($ty->rooms_count === 0)
                                <div class="flex items-center justify-between border-t border-slate-100 bg-red-50/40 px-5 py-3">
                                    <span class="text-xs text-slate-500">Tipe kamar ini belum digunakan oleh kamar mana pun.</span>
                                    <form method="POST" action="{{ route('owner.types.destroy', $ty) }}" onsubmit="return confirm('Hapus tipe kamar {{ $ty->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                            Hapus Tipe Kamar
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </details>
                @empty
                    <p class="p-6 text-center text-sm text-slate-500">Belum ada tipe kamar.</p>
                @endforelse
            </div>
        </x-owner.card>
        @endif
    </div>
</x-owner.layout>