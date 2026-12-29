@php use App\Support\Owner\Fmt; use App\Support\InvoiceState; @endphp
<x-owner.layout title="Riwayat Bulanan Penghuni" active="tenants">
    <div class="space-y-5">
        <a href="{{ route('owner.tenants') }}" class="text-sm font-semibold text-brand-700">← Kembali ke Penghuni</a>
        <x-owner.header title="Riwayat Bulanan Penghuni" subtitle="Pilih bulan untuk melihat tagihan dan pembayaran." />
        <form method="GET" action="{{ route('owner.tenants') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
            <input type="hidden" name="tab" value="riwayat">
            <label class="text-sm font-medium">Bulan
                <input type="month" name="bulan" value="{{ $month }}" required class="mt-1 block rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="min-w-0 flex-1 text-sm font-medium">Penghuni / kamar
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama atau kamar" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <button class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white">Tampilkan</button>
        </form>
        <x-owner.card :title="'Tagihan '.$monthLabel" note="Status terbaru setiap tagihan pada periode tersebut.">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500"><tr>@foreach (['Penghuni','Kamar','Tagihan','Jatuh tempo','Status','Tanggal bayar'] as $heading)<th class="px-3 py-3 text-left">{{ $heading }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse ($rentals as $rt)
                        @forelse ($rt->invoices as $iv)
                            @php $paid = $iv->payment; $late = $iv->paidLate(); @endphp
                            <tr>
                                <td class="px-3 py-3"><a class="font-semibold text-navy hover:underline" href="{{ route('owner.tenants.show', $rt->tenant_id) }}">{{ $rt->tenant->name }}</a>@if($rt->co_occupant_name)<div class="text-xs text-slate-500">&amp; {{ $rt->co_occupant_name }}</div>@endif</td>
                                <td class="px-3 py-3">{{ $rt->room->code }}</td>
                                <td class="px-3 py-3"><a class="font-semibold text-brand-700" href="{{ route('owner.billing', ['tab'=>'semua','q'=>$iv->number]) }}">{{ Fmt::rp($iv->total_amount) }}</a><div class="text-xs text-slate-500">{{ $iv->number }}</div>@if ($iv->status === 'unpaid' && $iv->payments->isNotEmpty())<div class="text-xs text-amber-800">Sisa {{ Fmt::rp($iv->remaining()) }}</div>@endif</td>
                                <td class="whitespace-nowrap px-3 py-3">{{ Fmt::date($iv->effectiveDue()) }}</td>
                                <td class="px-3 py-3"><x-owner.badge :label="$late ? 'Lunas terlambat' : InvoiceState::of($iv)['label']" /></td>
                                <td class="whitespace-nowrap px-3 py-3">{{ $paid ? Fmt::date($paid->paid_on) : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-3 py-3"><a class="font-semibold text-navy hover:underline" href="{{ route('owner.tenants.show', $rt->tenant_id) }}">{{ $rt->tenant->name }}</a></td><td class="px-3 py-3">{{ $rt->room->code }}</td><td colspan="4" class="px-3 py-3 text-slate-500">Belum ada tagihan tercatat pada periode ini</td></tr>
                        @endforelse
                    @empty
                        <tr><td colspan="6" class="p-6 text-center text-slate-500">Tidak ada penghuni pada bulan ini.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-owner.card>
        <x-owner.card :title="'Pembayaran diterima '.$monthLabel" :note="'Total '.Fmt::rp($received->sum('amount')).' · berdasarkan tanggal uang diterima'">
            <div class="overflow-x-auto"><table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500"><tr>@foreach (['Tanggal bayar','Penghuni','Kamar','Periode tagihan','Nominal'] as $heading)<th class="px-3 py-3 text-left">{{ $heading }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($received as $pay)
                        <tr><td class="whitespace-nowrap px-3 py-3">{{ Fmt::date($pay->paid_on) }}</td><td class="px-3 py-3">{{ $pay->invoice->rental->tenant->name }}</td><td class="px-3 py-3">{{ $pay->invoice->rental->room->code }}</td><td class="px-3 py-3">{{ Fmt::date($pay->invoice->period_start, 'F Y') }}</td><td class="whitespace-nowrap px-3 py-3 font-semibold text-navy">{{ Fmt::rp($pay->amount) }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="p-6 text-center text-slate-500">Belum ada pembayaran pada bulan ini.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </x-owner.card>
    </div>
</x-owner.layout>
