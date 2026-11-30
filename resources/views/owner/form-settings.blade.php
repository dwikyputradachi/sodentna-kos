@php $in = 'w-full rounded-md border border-slate-300 px-3 py-2.5 text-base sm:text-sm focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand'; @endphp
<x-owner.layout title="Pengaturan Formulir" active="settings">
    <a href="{{ route('owner.settings') }}" class="text-sm text-brand-700">Kembali ke Pengaturan</a>
    <x-owner.header title="Formulir pendaftaran" subtitle="Nama pemilik, tanda tangan, dan aturan yang tampil di formulir cetak." />

    @if (session('ok'))<div class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="rounded-md bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <form method="POST" action="{{ route('owner.form.save') }}" class="space-y-4">@csrf
        <x-owner.card title="Pemilik">
            <div class="grid gap-4 p-4 text-sm sm:grid-cols-2">
                <label><span class="mb-1 block font-medium">Nama pemilik (di kolom tanda tangan)</span><input name="owner_name" value="{{ old('owner_name', $ownerName) }}" required maxlength="80" class="{{ $in }}"></label>
                <label><span class="mb-1 block font-medium">Nomor darurat / pengaduan (di akhir peraturan)</span><input name="emergency_phone" value="{{ old('emergency_phone', $emergency) }}" class="{{ $in }}"></label>
            </div>
        </x-owner.card>

        <x-owner.card title="Tanda tangan pemilik" note="Otomatis muncul di formulir setiap pengajuan yang sudah disetujui.">
            <div class="grid gap-4 p-4 text-sm sm:grid-cols-2">
                <div>
                    <div class="mb-1 font-medium">Tanda tangan tersimpan</div>
                    @if ($signature)<img src="{{ $signature }}" alt="Tanda tangan pemilik" class="h-24 rounded border border-slate-200 bg-white p-1">
                        <label class="mt-2 flex items-center gap-2 text-xs"><input type="checkbox" name="remove_signature" value="1"> Hapus tanda tangan tersimpan</label>
                    @else<p class="text-slate-400">Belum ada. Tanda tangan di kotak sebelah lalu simpan.</p>@endif
                </div>
                <x-signature-pad name="signature" :required="false" label="Tanda tangan baru (kosongkan bila tidak diganti)" />
            </div>
        </x-owner.card>

        <x-owner.card title="Aturan kamar 2 orang">
            <label class="flex items-start gap-2 p-4 text-sm"><input type="checkbox" name="couples_forbidden" value="1" class="mt-1" @checked(old('couples_forbidden', $forbid))>
                <span><span class="font-medium">Pasangan suami istri tidak boleh menyewa kamar 2 orang</span><br><span class="text-slate-500">Aktif: pelamar wajib mencentang pernyataan, dan peraturan cetak berbunyi "Kamar untuk 2 orang tidak diperuntukkan bagi pasangan suami istri." Nonaktif: peraturan cetak berbunyi "Untuk Pasangan Suami Istri wajib menunjukkan Surat Nikah Asli." (sesuai formulir lama).</span></span></label>
        </x-owner.card>

        <button class="rounded-md bg-brand px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-700">Simpan</button>
    </form>
</x-owner.layout>
