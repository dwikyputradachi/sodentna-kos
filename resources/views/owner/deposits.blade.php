@php use App\Support\Owner\Fmt; $tabs = ['ditahan' => 'Penghuni aktif', 'belum' => 'Belum dikembalikan', 'selesai' => 'Sudah diselesaikan']; @endphp
<x-owner.layout title="Deposit dan Pengembalian" active="deposits">
    <x-owner.header title="Deposit dan Pengembalian" subtitle="" />
    @if (session('ok'))<div class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('ok') }}</div>@endif
    @if (session('err'))<div class="rounded-md bg-red-50 p-3 text-sm text-red-700">{{ session('err') }}</div>@endif

    <div class="grid gap-3 md:grid-cols-3">
        <x-owner.stat label="Deposit tersimpan" :value="Fmt::rp($held)" />
        <x-owner.stat label="Dikembalikan bulan ini" :value="Fmt::rp($refunded)" />
        <x-owner.stat label="Potongan kerusakan bulan ini" :value="Fmt::rp($deducted)" />
    </div>


    <form method="GET" action="{{ route('owner.deposits') }}" class="flex flex-wrap gap-2">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama atau nomor kamar" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2.5 text-base sm:w-72 sm:text-sm"><button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium">Cari</button>
    </form>
    <div class="flex flex-wrap gap-2 text-sm">@foreach ($tabs as $k => $l)<a href="{{ route('owner.deposits', ['tab' => $k, 'q' => $q ?: null]) }}" class="rounded-md px-3 py-1.5 {{ $tab === $k ? 'bg-navy text-white' : 'border border-slate-300 bg-white' }}">{{ $l }} ({{ $counts[$k] }})</a>@endforeach</div>

    <x-owner.card>
        <div class="overflow-x-auto"><table class="w-full text-sm">
            <thead class="bg-slate-50"><tr>@foreach (['Penghuni', 'Kamar', 'Deposit', 'Potongan', 'Dikembalikan', 'Status', 'Aksi'] as $h)<th class="px-4 py-2 text-left text-xs font-medium text-slate-500">{{ $h }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($rows as $row)
                @php $rt = $row['rt']; $s = $row['s']; @endphp
                <tr>
                    <td class="px-4 py-3"><a href="{{ route('owner.tenants.show', $rt->tenant_id) }}" class="font-medium text-brand-700">{{ $rt->tenant->name }}</a></td>
                    <td class="px-4 py-3">{{ $rt->room->code }}</td>
                    <td class="px-4 py-3">{{ Fmt::rp($row['transfer']?->deposit_amount ?? $row['received']) }}
                        @if (!$s && !$row['transfer'] && $row['received'] < $rt->deposit_amount && $rt->status !== 'ended')
                            <div class="text-xs text-amber-800">Sisa {{ Fmt::rp($rt->deposit_amount - $row['received']) }}</div>
                        @endif
                        @if ($rt->incomingHandover)<div class="text-xs text-slate-500">Dari {{ $rt->incomingHandover->predecessor->tenant->name }}</div>@endif
                    </td>
                    <td class="px-4 py-3">{{ $s ? Fmt::rp($s->deducted) : '—' }}</td>
                    <td class="px-4 py-3">{{ $s ? Fmt::rp($s->refund) : '—' }}@if ($s && $s->shortfall > 0)<div class="text-[11px] text-red-600">kekurangan {{ Fmt::rp($s->shortfall) }}</div>@endif</td>
                    <td class="px-4 py-3"><x-owner.badge :label="$row['label']" /></td>
                    <td class="px-4 py-3">
                        @if ($row['transfer'])<a class="text-brand-700 font-medium" href="{{ route('owner.tenants.show', $row['transfer']->successor->tenant_id) }}">Dialihkan ke {{ $row['transfer']->successor->tenant->name }}</a>
                        @elseif ($s)<a href="{{ $s->url() }}" target="_blank" class="text-xs font-medium text-brand-700">Kuitansi {{ $s->number }}</a> <a href="{{ route('receipt.deposit.pdf', $s->token) }}" class="text-xs font-semibold text-brand-700">Unduh PDF</a>
                        @elseif ($row['co'])<a href="{{ route('owner.checkout.show', $row['co']) }}" class="text-xs font-medium text-brand-700">Lanjutkan pengembalian</a>
                        @else<form method="POST" action="{{ route('owner.checkout.start', $rt->tenant_id) }}">@csrf<input type="hidden" name="rental_id" value="{{ $rt->id }}"><button class="rounded-md border border-slate-300 px-2.5 py-1 text-xs font-medium">{{ $rt->status === 'ended' ? 'Selesaikan deposit' : 'Hitung pengembalian' }}</button></form>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </x-owner.card>
</x-owner.layout>
