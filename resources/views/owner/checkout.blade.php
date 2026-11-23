@php
use App\Support\Owner\Fmt;
$in = 'w-full rounded-md border border-slate-300 px-2.5 py-2 text-base sm:text-sm focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand';
$draft = $c->status === 'draft';
$ended = $rental->status === 'ended';
@endphp
<x-owner.layout :title="'Keluar — ' . $rental->tenant->name" active="tenants">
    <a href="{{ route('owner.tenants.show', $rental->tenant_id) }}" class="text-sm text-brand-700">Kembali ke {{ $rental->tenant->name }}</a>
    <x-owner.header :title="'Keluar kamar & deposit'" :subtitle="$rental->tenant->name . ' · Kamar ' . $rental->room->code . ' · deposit ' . Fmt::rp($calc['deposit'])">
        <x-owner.badge :label="$draft ? 'Proses Keluar' : 'Selesai'" />
    </x-owner.header>

    @if (session('ok'))<div class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('ok') }}</div>@endif
    @if (session('err'))<div class="rounded-md bg-red-50 p-3 text-sm text-red-700">{{ session('err') }}</div>@endif
    @if ($errors->any())<div class="rounded-md bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    @if ($draft)
        <div class="grid gap-4 lg:grid-cols-2">
            <x-owner.card title="1. Pemeriksaan kamar">
                <form method="POST" action="{{ route('owner.checkout.inspection', $c) }}" enctype="multipart/form-data" class="space-y-3 p-4 text-sm">@csrf @method('PUT')
                    <label class="block"><span class="mb-1 block font-medium">Tanggal pemeriksaan</span><input type="date" name="inspection_date" value="{{ old('inspection_date', $c->inspection_date?->toDateString()) }}" max="{{ $today }}" class="{{ $in }}"></label>
                    <label class="block"><span class="mb-1 block font-medium">Kondisi kamar</span><textarea name="condition_notes" rows="3" maxlength="2000" class="{{ $in }}" placeholder="mis. Kamar bersih; ada bekas paku di dinding">{{ old('condition_notes', $c->condition_notes) }}</textarea></label>
                    <label class="block"><span class="mb-1 block font-medium">Tambah foto (opsional)</span><input type="file" name="photo" accept="image/jpeg,image/png" class="block w-full text-xs file:mr-2 file:rounded-md file:border-0 file:bg-brand-50 file:px-2 file:py-1.5 file:text-brand-700"></label>
                    @if ($c->photos)<div class="flex flex-wrap gap-2">@foreach ($c->photos as $i => $p)<a href="{{ route('owner.checkout.photo', [$c, $i]) }}" target="_blank" class="rounded-md border border-slate-300 px-2.5 py-1 text-xs font-medium text-brand-700">Foto {{ $i + 1 }}</a>@endforeach</div>@endif
                    <button class="rounded-md border border-slate-300 px-4 py-2 font-medium">Simpan pemeriksaan</button>
                </form>
            </x-owner.card>

            <x-owner.card title="2. Kerusakan yang dibebankan ke penghuni" note="Hanya kerusakan karena kelalaian penghuni, bukan keausan normal.">
                <table class="w-full text-sm"><tbody class="divide-y divide-slate-100">
                    @forelse ($c->damages as $dm)
                        <tr><td class="px-4 py-2">{{ $dm->description }}</td><td class="px-4 py-2 text-right">{{ Fmt::rp($dm->cost) }}</td>
                            <td class="px-4 py-2 text-right"><form method="POST" action="{{ route('owner.checkout.damage.remove', [$c, $dm]) }}" onsubmit="return confirm('Hapus dari perhitungan?')">@csrf @method('DELETE')<button class="text-xs text-red-600">Hapus</button></form></td></tr>
                    @empty
                        <tr><td class="px-4 py-4 text-center text-slate-500">Belum ada kerusakan. Deposit akan dikembalikan utuh.</td></tr>
                    @endforelse
                </tbody></table>
                <form method="POST" action="{{ route('owner.checkout.damage.add', $c) }}" class="grid gap-2 border-t border-slate-100 p-4 text-sm sm:grid-cols-3">@csrf
                    <input name="description" required maxlength="160" placeholder="mis. Kaca jendela pecah" class="{{ $in }} sm:col-span-2">
                    <input type="number" name="cost" required min="1" placeholder="Biaya (Rp)" class="{{ $in }}">
                    <div class="sm:col-span-3"><button class="rounded-md border border-slate-300 px-4 py-2 font-medium">+ Tambah kerusakan</button></div>
                </form>
                @if ($tickets->isNotEmpty())
                    <form method="POST" action="{{ route('owner.checkout.damage.tickets', $c) }}" class="space-y-2 border-t border-slate-100 p-4 text-sm">@csrf
                        <div class="font-medium text-navy">Dari tiket pemeliharaan (penyebab: kelalaian penghuni)</div>
                        @foreach ($tickets as $t)<label class="flex items-center gap-2"><input type="checkbox" name="tickets[]" value="{{ $t->id }}" checked> {{ $t->code() }} · {{ $t->title }} · {{ Fmt::rp($t->cost) }}</label>@endforeach
                        <button class="rounded-md border border-slate-300 px-4 py-2 font-medium">Masukkan tiket terpilih</button>
                    </form>
                @endif
            </x-owner.card>
        </div>
    @endif

    <x-owner.card :title="($draft ? '3. ' : '') . 'Perhitungan deposit'">
        <dl class="space-y-2 p-4 text-sm">
            <div class="flex justify-between"><dt class="text-slate-500">Deposit diterima</dt><dd>{{ Fmt::rp($calc['deposit']) }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Total kerusakan</dt><dd>{{ Fmt::rp($calc['damage']) }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Potongan dari deposit</dt><dd class="text-red-600">-{{ Fmt::rp($calc['deducted']) }}</dd></div>
            <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-semibold text-navy"><dt>Deposit dikembalikan</dt><dd>{{ Fmt::rp($calc['refund']) }}</dd></div>
            @if ($calc['shortfall'] > 0)<div class="rounded-md bg-amber-50 p-2 text-amber-800">Kerusakan melebihi deposit sebesar <span class="font-semibold">{{ Fmt::rp($calc['shortfall']) }}</span>. Deposit digunakan seluruhnya; kekurangan ini dicatat terpisah dan tidak ditagihkan otomatis.</div>@endif
        </dl>
    </x-owner.card>

    @if ($draft)
        <x-owner.card title="4. Selesaikan proses keluar">
            @if ($arrears->isNotEmpty())
                <div class="m-4 rounded-md bg-red-50 p-3 text-sm text-red-700"><div class="font-medium">Tagihan belum dibayar sampai tanggal keluar:</div>
                    <ul class="mt-1 list-disc pl-5">@foreach ($arrears as $iv)<li>{{ $iv->number }} · {{ $iv->periodLabel() }} · {{ Fmt::rp($iv->total_amount) }}</li>@endforeach</ul></div>
            @endif
            <form method="POST" action="{{ route('owner.checkout.finalize', $c) }}" onsubmit="return confirm('Selesaikan proses keluar? Penghuni menjadi alumni dan kuitansi dibuat.')" class="grid gap-3 p-4 text-sm sm:grid-cols-2">@csrf
                @unless ($ended)
                    <label><span class="mb-1 block font-medium">Tanggal keluar</span><input type="date" name="end_date" value="{{ old('end_date', $c->planned_end->toDateString()) }}" required class="{{ $in }}"></label>
                    <label><span class="mb-1 block font-medium">Status kamar setelahnya</span><select name="room_status" class="{{ $in }}"><option value="available">Tersedia</option><option value="maintenance">Dalam Perbaikan</option></select></label>
                @else
                    <input type="hidden" name="end_date" value="{{ $rental->end_date->toDateString() }}"><input type="hidden" name="room_status" value="available">
                    <p class="text-slate-500 sm:col-span-2">Penghuni sudah keluar pada {{ Fmt::date($rental->end_date) }}; hanya deposit yang diselesaikan.</p>
                @endunless
                <label><span class="mb-1 block font-medium">Tanggal pengembalian</span><input type="date" name="settled_on" value="{{ old('settled_on', $today) }}" max="{{ $today }}" required class="{{ $in }}"></label>
                @if ($calc['refund'] > 0)<label><span class="mb-1 block font-medium">Dikembalikan dengan</span><select name="method" class="{{ $in }}"><option value="cash">Tunai</option><option value="transfer">Transfer</option></select></label>@endif
                @if ($arrears->isNotEmpty())<label class="flex items-start gap-2 sm:col-span-2"><input type="checkbox" name="ack_arrears" value="1" class="mt-1"> <span>Saya sudah memeriksa tagihan yang belum dibayar di atas dan tetap ingin menyelesaikan.</span></label>@endif
                <div class="sm:col-span-2"><button class="rounded-md bg-brand px-5 py-2.5 font-medium text-white hover:bg-brand-700">Selesaikan & buat kuitansi</button></div>
            </form>
            <form method="POST" action="{{ route('owner.checkout.cancel', $c) }}" onsubmit="return confirm('Batalkan proses keluar? Data pemeriksaan dan kerusakan dihapus.')" class="border-t border-slate-100 p-4">@csrf
                <button class="text-xs text-red-600">Batalkan proses keluar</button></form>
        </x-owner.card>
    @elseif ($s)
        <x-owner.card title="Kuitansi pengembalian deposit">
            <div class="space-y-3 p-4 text-sm">
                <p>Nomor <span class="font-semibold">{{ $s->number }}</span> · {{ Fmt::date($s->settled_on) }}{{ $s->method ? ' · ' . ($s->method === 'cash' ? 'Tunai' : 'Transfer') : '' }}</p>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ $s->url() }}" target="_blank" class="rounded-md border border-slate-300 px-3 py-2 font-medium">Lihat / cetak kuitansi</a>
                    <form method="POST" action="{{ route('owner.checkout.send', $c) }}" target="_blank">@csrf<button class="rounded-md bg-brand px-3 py-2 font-medium text-white hover:bg-brand-700">Kirim kuitansi via WhatsApp</button></form>
                </div>
                @if ($c->condition_notes)<p class="text-slate-500">Kondisi kamar: {{ $c->condition_notes }}</p>@endif
            </div>
        </x-owner.card>
    @endif
</x-owner.layout>
