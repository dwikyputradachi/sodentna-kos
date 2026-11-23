@php use App\Models\MaintenanceRecord as M; use App\Support\Owner\Fmt; $in = 'w-full rounded-md border border-slate-300 px-3 py-2.5 text-base sm:text-sm focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand'; @endphp
<x-tenant.layout title="Pemeliharaan" active="maintenance">
    <div><h1 class="text-xl font-semibold text-navy">Pemeliharaan</h1><p class="text-sm text-slate-500">Laporkan kerusakan di kamar Anda tanpa perlu datang ke kantor pengelola.</p></div>

    @if (session('ok'))<div class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="rounded-md bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    @if ($rental)
        <form method="POST" action="{{ route('tenant.maintenance.store') }}" enctype="multipart/form-data" class="space-y-3 rounded-lg border border-slate-200 bg-white p-4 text-sm">@csrf
            <input type="hidden" name="rid" value="{{ $rid }}">
            <div class="font-semibold text-navy">Kamar {{ $rental->room->code }}</div>
            <label class="block"><span class="mb-1 block font-medium">Masalah</span><input name="title" value="{{ old('title') }}" required maxlength="120" placeholder="mis. Keran kamar mandi menetes" class="{{ $in }}"></label>
            <label class="block"><span class="mb-1 block font-medium">Kategori</span><select name="category" class="{{ $in }}">@foreach ($categories as $c)<option @selected(old('category') === $c)>{{ $c }}</option>@endforeach</select></label>
            <label class="block"><span class="mb-1 block font-medium">Ceritakan singkat</span><textarea name="description" rows="3" required maxlength="1000" class="{{ $in }}">{{ old('description') }}</textarea></label>
            <label class="block"><span class="mb-1 block font-medium">Foto (opsional)</span><input type="file" name="photo" accept="image/jpeg,image/png" class="block w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-brand-700"></label>
            <button class="rounded-md bg-brand px-4 py-2.5 font-medium text-white hover:bg-brand-700">Kirim permintaan</button>
            <p class="text-xs text-slate-400">Untuk keadaan darurat, hubungi pengelola langsung lewat WhatsApp.</p>
        </form>
    @else
        <x-owner.card><p class="p-6 text-center text-sm text-slate-500">Permintaan dapat dibuat saat Anda memiliki sewa aktif.</p></x-owner.card>
    @endif

    <x-owner.card title="Permintaan Anda">
        <table class="w-full text-sm"><tbody class="divide-y divide-slate-100">
            @forelse ($records as $m)
                <tr><td class="px-4 py-3"><div class="font-medium">{{ $m->title }}</div><div class="text-xs text-slate-400">{{ $m->code() }} · {{ Fmt::date($m->reported_on) }}</div></td><td class="px-4 py-3 text-right"><x-owner.badge :label="$m->statusLabel()" /></td></tr>
            @empty
                <tr><td class="px-4 py-6 text-center text-slate-500">Belum ada permintaan.</td></tr>
            @endforelse
        </tbody></table>
    </x-owner.card>
</x-tenant.layout>
