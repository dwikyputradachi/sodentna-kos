@php
use App\Models\MaintenanceRecord as M;
use App\Support\Owner\Fmt;
$in = 'w-full rounded-md border border-slate-300 px-2.5 py-2 text-sm focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand';
@endphp
<x-owner.layout :title="$rec->code()" active="maintenance">
    <a href="{{ route('owner.maintenance') }}" class="text-sm text-brand-700">Kembali ke Pemeliharaan</a>
    <x-owner.header :title="$rec->title" :subtitle="$rec->code() . ' · Kamar ' . $rec->room->code . ' · ' . $rec->category">
        <x-owner.badge :label="$rec->statusLabel()" />
    </x-owner.header>

    @if (session('ok'))<div class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('ok') }}</div>@endif
    @if (session('err'))<div class="rounded-md bg-red-50 p-3 text-sm text-red-700">{{ session('err') }}</div>@endif
    @if ($errors->any())<div class="rounded-md bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <div class="grid gap-4 lg:grid-cols-2">
        <x-owner.card title="Rincian">
            <dl class="grid grid-cols-3 gap-2 p-4 text-sm">
                <dt class="text-slate-500">Dilaporkan</dt><dd class="col-span-2">{{ Fmt::date($rec->reported_on) }} · {{ $rec->reported_by_type === 'tenant' ? 'oleh penghuni' : 'oleh pengelola' }}</dd>
                <dt class="text-slate-500">Penghuni saat itu</dt><dd class="col-span-2">@if ($rec->rental)<a href="{{ route('owner.tenants.show', $rec->rental->tenant_id) }}" class="font-medium text-brand-700">{{ $rec->rental->tenant->name }}</a>@else Kamar kosong @endif</dd>
                <dt class="text-slate-500">Mulai dikerjakan</dt><dd class="col-span-2">{{ $rec->started_on ? Fmt::date($rec->started_on) : '—' }}</dd>
                <dt class="text-slate-500">Selesai</dt><dd class="col-span-2">{{ $rec->completed_on ? Fmt::date($rec->completed_on) : '—' }}</dd>
                <dt class="text-slate-500">Keterangan</dt><dd class="col-span-2">{{ $rec->description ?: '—' }}</dd>
            </dl>
            @if ($rec->isOpen())
                <div class="flex flex-wrap gap-2 border-t border-slate-100 p-4">
                    @if ($rec->status === 'reported')<form method="POST" action="{{ route('owner.maintenance.transition', [$rec, 'start']) }}">@csrf<button class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium">Mulai dikerjakan</button></form>@endif
                    <form method="POST" action="{{ route('owner.maintenance.transition', [$rec, 'complete']) }}" onsubmit="return confirm('Tandai perbaikan selesai?')">@csrf<button class="rounded-md bg-brand px-3 py-2 text-sm font-medium text-white hover:bg-brand-700">Tandai selesai</button></form>
                    <form method="POST" action="{{ route('owner.maintenance.transition', [$rec, 'cancel']) }}" onsubmit="return confirm('Batalkan tiket ini?')">@csrf<button class="rounded-md border border-red-200 px-3 py-2 text-sm text-red-700">Batalkan</button></form>
                </div>
                @if ($rec->blocked_room)<p class="px-4 pb-4 text-xs text-slate-500">Kamar ditandai Dalam Perbaikan dan otomatis tersedia lagi saat tiket selesai atau dibatalkan.</p>@endif
            @endif
        </x-owner.card>

        <x-owner.card title="Penilaian">
            <form method="POST" action="{{ route('owner.maintenance.update', $rec) }}" class="grid gap-3 p-4 text-sm sm:grid-cols-2">@csrf @method('PUT')
                <label><span class="mb-1 block font-medium">Penyebab</span><select name="cause" class="{{ $in }}">@foreach (M::CAUSES as $k => $l)<option value="{{ $k }}" @selected($rec->cause === $k)>{{ $l }}</option>@endforeach</select></label>
                <label><span class="mb-1 block font-medium">Tingkat</span><select name="severity" class="{{ $in }}">@foreach (M::SEVERITIES as $k => $l)<option value="{{ $k }}" @selected($rec->severity === $k)>{{ $l }}</option>@endforeach</select></label>
                <label class="sm:col-span-2"><span class="mb-1 block font-medium">Tukang / vendor</span><input name="vendor" value="{{ $rec->vendor }}" maxlength="80" class="{{ $in }}"></label>
                <label class="sm:col-span-2"><span class="mb-1 block font-medium">Keterangan</span><input name="description" value="{{ $rec->description }}" maxlength="1000" class="{{ $in }}"></label>
                <div class="sm:col-span-2"><button class="rounded-md border border-slate-300 px-4 py-2 font-medium">Simpan</button><span class="ml-2 text-xs text-slate-400">Bukan semua kerusakan karena penghuni; pilih penyebab yang sebenarnya.</span></div>
            </form>
        </x-owner.card>

        <x-owner.card title="Biaya perbaikan" note="Tersimpan sebagai pengeluaran di Keuangan (satu kali, tidak dobel).">
            <form method="POST" action="{{ route('owner.maintenance.cost', $rec) }}" onsubmit="return confirm('Simpan biaya? Pengeluaran sebelumnya untuk tiket ini diganti.')" class="grid gap-3 p-4 text-sm sm:grid-cols-3">@csrf
                <label><span class="mb-1 block font-medium">Biaya (Rp)</span><input type="number" name="amount" min="0" value="{{ $rec->cost }}" required class="{{ $in }}"></label>
                <label><span class="mb-1 block font-medium">Dibayar</span><select name="method" class="{{ $in }}"><option value="cash">Tunai</option><option value="transfer">Transfer</option></select></label>
                <label><span class="mb-1 block font-medium">Tanggal</span><input type="date" name="spent_on" value="{{ now('Asia/Jakarta')->toDateString() }}" required class="{{ $in }}"></label>
                <div class="sm:col-span-3"><button class="rounded-md bg-navy px-4 py-2 font-medium text-white">Simpan biaya</button></div>
            </form>
            @if ($expenses->isNotEmpty())
                <table class="w-full border-t border-slate-100 text-xs"><tbody class="divide-y divide-slate-100">
                    @foreach ($expenses as $e)<tr class="{{ $e->voided_at ? 'text-slate-400 line-through' : '' }}"><td class="px-4 py-2">{{ Fmt::date($e->spent_on) }}</td><td class="px-4 py-2">{{ $e->description }}</td><td class="px-4 py-2 text-right">{{ Fmt::rp($e->amount) }}</td></tr>@endforeach
                </tbody></table>
            @endif
        </x-owner.card>

        <x-owner.card title="Barang terpakai" note="Mengurangi stok di Persediaan Barang. Tidak jadi pengeluaran lagi (sudah dicatat saat membeli).">
            <form method="POST" action="{{ route('owner.maintenance.use', $rec) }}" class="grid gap-3 p-4 text-sm sm:grid-cols-3">@csrf
                <input type="hidden" name="rid" value="{{ $rid }}">
                <label class="sm:col-span-2"><span class="mb-1 block font-medium">Barang</span>
                    <select name="item_id" required class="{{ $in }}">@forelse ($items as $it)<option value="{{ $it->id }}">{{ $it->name }} (stok {{ $it->stock }} {{ $it->unit }})</option>@empty<option value="">Tidak ada barang bersetok</option>@endforelse</select></label>
                <label><span class="mb-1 block font-medium">Jumlah</span><input type="number" name="qty" min="1" value="1" required class="{{ $in }}"></label>
                <div class="sm:col-span-3"><button @disabled($items->isEmpty()) class="rounded-md border border-slate-300 px-4 py-2 font-medium disabled:opacity-40">Catat pemakaian</button></div>
            </form>
            @if ($used->isNotEmpty())
                <table class="w-full border-t border-slate-100 text-xs"><tbody class="divide-y divide-slate-100">
                    @foreach ($used as $u)<tr><td class="px-4 py-2">{{ Fmt::date($u->created_at->copy()->timezone('Asia/Jakarta')) }}</td><td class="px-4 py-2">{{ $u->item->name }}</td><td class="px-4 py-2 text-right">{{ abs($u->delta) }} {{ $u->item->unit }}</td></tr>@endforeach
                </tbody></table>
            @endif
        </x-owner.card>
    </div>

    <x-owner.card title="Foto">
        <div class="flex flex-wrap items-center gap-3 p-4 text-sm">
            @forelse (($rec->photos ?? []) as $i => $p)<a href="{{ route('owner.maintenance.photo', [$rec, $i]) }}" target="_blank" class="rounded-md border border-slate-300 px-3 py-1.5 font-medium text-brand-700">Foto {{ $i + 1 }}</a>@empty<span class="text-slate-400">Belum ada foto.</span>@endforelse
            <form method="POST" action="{{ route('owner.maintenance.photos', $rec) }}" enctype="multipart/form-data" class="ml-auto flex items-center gap-2">@csrf
                <input type="file" name="photo" accept="image/jpeg,image/png" required class="w-48 text-xs file:mr-2 file:rounded-md file:border-0 file:bg-brand-50 file:px-2 file:py-1.5 file:text-brand-700">
                <button class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-medium">Tambah foto</button></form>
        </div>
    </x-owner.card>
</x-owner.layout>
