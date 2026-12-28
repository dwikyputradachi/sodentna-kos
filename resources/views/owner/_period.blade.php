@php
    $ctl = 'block w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-navy';
@endphp
<form method="GET" action="{{ route($route) }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
    @foreach (($filters ?? []) as $name => $value)
        @if (filled($value))
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endif
    @endforeach
    <label class="w-full min-w-0 sm:max-w-48 sm:flex-1">
        <span class="mb-1 block text-sm font-medium text-navy">Dari tanggal</span>
        <input type="date" name="dari" value="{{ $p['query']['dari'] }}" min="2000-01-01" max="2100-12-31" required class="{{ $ctl }}">
    </label>
    <label class="w-full min-w-0 sm:max-w-48 sm:flex-1">
        <span class="mb-1 block text-sm font-medium text-navy">Sampai tanggal</span>
        <input type="date" name="sampai" value="{{ $p['query']['sampai'] }}" min="2000-01-01" max="2100-12-31" required class="{{ $ctl }}">
    </label>
    <button class="w-full rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700 sm:w-auto">Tampilkan</button>
    <a href="{{ route($route, $filters ?? []) }}" class="text-sm text-brand-700 hover:underline">Reset tanggal</a>
</form>
