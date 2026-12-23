@php
    use App\Models\MaintenanceRecord as M;
    use App\Support\Owner\{Billing, Fmt};
    use App\Support\Tenant\DemoTenant;

    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-800 placeholder:text-slate-400 transition sm:text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $waEmergency = 'https://wa.me/' . Billing::phone(DemoTenant::OWNER_WA) . '?text=' . rawurlencode('Halo pengelola Kos Sodentna, ada kendala mendesak di kamar saya.');
@endphp

<x-tenant.layout title="Pemeliharaan" active="maintenance">
    <div>
        <h1 class="text-xl font-semibold tracking-tight text-navy">Pemeliharaan</h1>
        <p class="mt-0.5 text-sm text-slate-500">Laporkan kendala fasilitas kamar tanpa perlu datang ke kantor pengelola.</p>
    </div>

    @if (session('ok'))
        <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
            <span>{{ session('ok') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- KOLOM KIRI: FORM LAPORAN --}}
        <div class="lg:col-span-7">
            @if ($rental)
                <form method="POST" action="{{ route('tenant.maintenance.store') }}" enctype="multipart/form-data" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-2xs">
                    @csrf
                    <input type="hidden" name="rid" value="{{ $rid }}">

                    <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                        <div>
                            <h2 class="font-semibold text-navy">Buat Permintaan Perbaikan</h2>
                            <p class="text-xs text-slate-500">Pengelola akan menghubungi Anda untuk jadwal pengecekan.</p>
                        </div>
                        <span class="rounded-lg bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">Kamar {{ $rental->room->code }}</span>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block sm:col-span-2">
                            <span class="mb-1.5 block font-medium text-slate-700">Judul masalah</span>
                            <input name="title" value="{{ old('title') }}" required maxlength="120" placeholder="Mis. Keran kamar mandi menetes" class="{{ $in }}">
                        </label>

                        <label class="block sm:col-span-2">
                            <span class="mb-1.5 block font-medium text-slate-700">Kategori</span>
                            <select name="category" class="{{ $in }}">
                                @foreach ($categories as $c)
                                    <option @selected(old('category') === $c)>{{ $c }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="block sm:col-span-2">
                            <span class="mb-1.5 block font-medium text-slate-700">Ceritakan kendalanya</span>
                            <textarea name="description" rows="3" required maxlength="1000" placeholder="Jelaskan bagian yang rusak dan sejak kapan terjadi..." class="{{ $in }}">{{ old('description') }}</textarea>
                        </label>

                        <label class="block sm:col-span-2">
                            <span class="mb-1.5 block font-medium text-slate-700">Foto pendukung <span class="font-normal text-slate-400">(opsional)</span></span>
                            <input type="file" name="photo" accept="image/jpeg,image/png" class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-600 file:mr-3.5 file:border-0 file:border-r file:border-slate-200 file:bg-brand-50 file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                            <span class="mt-1 block text-xs text-slate-400">Format JPG atau PNG untuk memudahkan pengecekan.</span>
                        </label>
                    </div>

                    <div class="pt-1">
                        <button class="w-full rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700 sm:w-auto">Kirim Permintaan</button>
                    </div>
                </form>
            @else
                <x-owner.card>
                    <p class="p-8 text-center text-sm text-slate-500">Permintaan pemeliharaan dapat dibuat saat Anda memiliki sewa aktif.</p>
                </x-owner.card>
            @endif
        </div>

        {{-- KOLOM KANAN: RIWAYAT TIKET & INFO DARURAT --}}
        <div class="space-y-4 lg:col-span-5">
            <x-owner.card title="Permintaan Anda">
                <div class="divide-y divide-slate-100">
                    @forelse ($records as $m)
                        <div class="flex items-start justify-between gap-3 p-4 text-sm">
                            <div class="min-w-0 space-y-0.5">
                                <div class="truncate font-semibold text-navy">{{ $m->title }}</div>
                                <div class="text-xs text-slate-500">
                                    <span class="font-mono">{{ $m->code() }}</span> · {{ Fmt::date($m->reported_on) }}
                                </div>
                                @if ($m->charge_deposit !== null && $m->status !== 'cancelled')
                                    @if ($m->charge_deposit)
                                        <p class="text-xs text-amber-800">Biaya {{ Fmt::rp(\App\Support\Finance\MaintenanceDeposit::amount($m)) }} · {{ $m->rental?->depositSettlement ? 'Deposit telah diselesaikan' : 'Diperhitungkan dari deposit saat checkout' }}</p>
                                    @else
                                        <p class="text-xs text-emerald-700">Biaya ditanggung kos</p>
                                    @endif
                                @endif
                            </div>
                            <div class="shrink-0"><x-owner.badge :label="$m->statusLabel()" /></div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-500">Belum ada riwayat permintaan perbaikan.</div>
                    @endforelse
                </div>
            </x-owner.card>

            <div class="rounded-xl border border-amber-200/80 bg-amber-50/70 p-4 text-xs leading-relaxed text-amber-900">
                <p class="font-semibold">Untuk keadaan darurat</p>
                <p class="mt-0.5 text-amber-800">Jika terjadi kebocoran parah, korsleting listrik, atau masalah keamanan, segera hubungi pengelola via <a href="{{ $waEmergency }}" target="_blank" rel="noopener noreferrer" class="font-semibold underline">WhatsApp</a> tanpa menunggu balasan formulir.</p>
            </div>
        </div>
    </div>
</x-tenant.layout>