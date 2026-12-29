@php
    use App\Support\Owner\Fmt;
    $in = 'mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm';
@endphp
<x-owner.layout title="Alihkan penghuni" active="tenants">
    <a href="{{ route('owner.tenants.show', $lease->tenant_id) }}" class="text-sm font-semibold text-brand-700">← Kembali</a>
    <x-owner.header title="Alihkan penghuni" :subtitle="'Kamar '.$lease->room->code.' · '.$lease->tenant->name" />
    @if (session('ok'))<p role="status" class="my-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('ok') }}</p>@endif
    @if ($errors->any())<p role="alert" class="my-3 rounded-lg bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</p>@endif
    @if ($lease->status === 'active')
        <section class="mb-4 max-w-xl rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-3 font-semibold text-navy">Pendaftaran pengganti</h2>
            @if ($invite?->application && $invite->application->status === 'pending')
                <p class="mb-3 text-sm text-slate-600">Formulir {{ $invite->application->name }} sudah masuk.</p>
                <a href="{{ route('owner.applications.show', $invite->application) }}" class="inline-block rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white">Periksa pengajuan</a>
            @else
                @if ($invite && !$invite->application && $invite->expires_at->isFuture())
                    @php $link = $invite->link(); @endphp
                    <div class="space-y-3 rounded-lg bg-teal-50 p-3 text-sm">
                        <p class="font-semibold text-teal-900">Tautan siap · berlaku sampai {{ $invite->expires_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
                        <div class="flex items-center gap-2"><input readonly value="{{ $link }}" class="min-w-0 flex-1 rounded border border-teal-200 bg-white px-2 py-2 text-xs"><x-copy :text="$link" /></div>
                        <a class="inline-block rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white" href="https://wa.me/{{ $invite->phone }}?text={{ rawurlencode('Halo, silakan isi formulir pengganti penghuni Kos Sodentna melalui tautan ini: '.$link) }}" target="_blank" rel="noopener noreferrer">Kirim tautan via WA</a>
                        <form method="POST" action="{{ route('owner.rentals.handover.revoke', $invite) }}" onsubmit="return confirm('Batalkan tautan ini?')">@csrf @method('DELETE')
                            <button class="text-sm text-red-700 underline">Batalkan tautan</button>
                        </form>
                    </div>
                @else
                    <form method="POST" action="{{ route('owner.rentals.handover.invite', $lease) }}" class="space-y-3 text-sm">
                        @csrf
                        <label class="block font-semibold">WhatsApp penghuni pengganti<input name="phone" type="tel" required value="{{ old('phone') }}" placeholder="08..." class="{{ $in }}"></label>
                        <label class="block font-semibold">Tanggal serah terima<input type="date" name="handed_over_on" required value="{{ old('handed_over_on', now('Asia/Jakarta')->toDateString()) }}" class="{{ $in }}"></label>
                        <label class="block font-semibold">Tagihan berikutnya<input type="date" name="next_due_date" required value="{{ old('next_due_date', $due->toDateString()) }}" class="{{ $in }}"></label>
                        <button class="w-full rounded-lg bg-brand-700 p-3 font-semibold text-white">Buat tautan pendaftaran</button>
                        <p class="text-xs text-slate-600">Tautan berlaku 7 hari. Penghuni lama tetap aktif sampai pengajuan disetujui.</p>
                    </form>
                @endif
            @endif
        </section>
    @endif
    <details class="max-w-xl rounded-xl border border-slate-200 bg-white p-5" @if ($lease->status !== 'active' || $candidates->isNotEmpty()) open @endif>
        <summary class="cursor-pointer font-semibold text-navy">Alihkan langsung (penghuni sudah terdaftar / koreksi data lama)</summary>
        <form method="POST" action="{{ route('owner.rentals.handover', $lease) }}" class="mt-4 space-y-4 text-sm" x-data="{ existing: @js(old('successor_id', $candidates->first()?->id ? (string) $candidates->first()->id : '')) }">
            @csrf
            @if ($candidates->isNotEmpty())
                <label class="block font-semibold">Penghuni pengganti
                    <select name="successor_id" x-model="existing" class="{{ $in }}">
                        @foreach ($candidates as $candidate)<option value="{{ $candidate->id }}">{{ $candidate->tenant->name }} (sudah terdaftar)</option>@endforeach
                        <option value="">Tambah penghuni baru</option>
                    </select>
                </label>
            @endif
            <div x-show="!existing" class="space-y-3">
                <label class="block font-semibold">Nama penghuni baru<input name="name" value="{{ old('name') }}" maxlength="100" class="{{ $in }}" :required="!existing" :disabled="!!existing"></label>
                <label class="block font-semibold">Nomor WhatsApp<input name="phone" type="tel" value="{{ old('phone') }}" class="{{ $in }}" :required="!existing" :disabled="!!existing"></label>
            </div>
            <label class="block font-semibold">Tanggal serah terima<input type="date" name="handed_over_on" required value="{{ old('handed_over_on', $lease->end_date?->toDateString() ?? now('Asia/Jakarta')->toDateString()) }}" class="{{ $in }}"></label>
            <label class="block font-semibold">Tagihan sewa berikutnya<input type="date" name="next_due_date" required value="{{ old('next_due_date', $due->toDateString()) }}" class="{{ $in }}"></label>
            <div class="rounded-lg bg-teal-50 p-4">
                <div class="flex justify-between gap-2"><span>Deposit yang dialihkan</span><b>{{ Fmt::rp(\App\Support\Finance\DepositBalance::received($lease)) }}</b></div>
                <div class="mt-2 flex justify-between gap-2"><span>Uang masuk / keluar</span><b>Rp0</b></div>
                <p class="mt-2 text-slate-600">Kuitansi lama tetap milik penghuni lama. Pengganti meneruskan TMT dan mulai bayar pada tanggal berikutnya.</p>
            </div>
            <label class="flex items-start gap-2"><input type="checkbox" name="confirm" value="1" required class="mt-1 h-5 w-5">Saya memastikan sewa sudah dibayar sampai tagihan berikutnya dan kedua penghuni sepakat mengalihkan deposit.</label>
            <button class="w-full rounded-lg bg-brand-700 p-3 font-semibold text-white">Konfirmasi alih penghuni</button>
        </form>
    </details>
</x-owner.layout>
