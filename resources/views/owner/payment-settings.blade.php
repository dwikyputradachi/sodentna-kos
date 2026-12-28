@php
    $input = 'mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-navy focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $button = 'rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy';
@endphp

<x-owner.layout title="Rekening & Notifikasi" active="settings">
    <div class="space-y-5">
        <a href="{{ route('owner.settings') }}" class="text-sm font-semibold text-brand-700">← Kembali ke Pengaturan</a>
        <x-owner.header title="Rekening & Notifikasi" :subtitle="$property->name" />

        @if (session('ok'))
            <p role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('ok') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <div class="grid gap-5 xl:grid-cols-2">
            <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold text-navy">Rekening pembayaran penghuni</h2>
                    <span class="rounded-full px-3 py-1 text-xs font-medium {{ $account ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">{{ $account ? 'Sudah terisi' : 'Belum diatur' }}</span>
                </div>
                <p class="mt-2 text-sm text-slate-600">Rekening ini ditampilkan kepada penghuni yang memilih transfer bank. Periksa kembali sebelum menyimpan.</p>

                <form action="{{ route('owner.payment-settings.bank') }}" method="POST" class="mt-4 space-y-4" onsubmit="return confirm('Simpan rekening tujuan pembayaran? Pastikan nomor dan nama pemilik rekening benar.')">
                    @csrf
                    @method('PUT')
                    <label class="block text-sm font-medium text-navy">Nama bank
                        <input name="bank" value="{{ old('bank', $account?->bank) }}" maxlength="80" required placeholder="Contoh: BCA" class="{{ $input }}">
                    </label>
                    <label class="block text-sm font-medium text-navy">Nomor rekening
                        <input name="account" type="text" inputmode="numeric" pattern="[0-9]{5,30}" value="{{ old('account', $account?->account) }}" minlength="5" maxlength="30" required class="{{ $input }} font-mono">
                    </label>
                    <label class="block text-sm font-medium text-navy">Nama pemilik rekening
                        <input name="holder" value="{{ old('holder', $account?->holder) }}" maxlength="120" required class="{{ $input }}">
                    </label>
                    <label class="block border-t border-slate-100 pt-4 text-sm font-medium text-navy">Kata sandi akun Sodentna
                        <input type="password" name="current_password" autocomplete="current-password" required class="{{ $input }}">
                        <span class="mt-1 block text-xs font-normal text-slate-600">Diperlukan untuk mencegah perubahan rekening tanpa izin. Bukan PIN atau kata sandi bank.</span>
                    </label>
                    <button type="submit" class="{{ $button }}">Simpan rekening</button>
                </form>
            </section>

            <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold text-navy">Notifikasi WhatsApp otomatis</h2>
                    <span class="rounded-full px-3 py-1 text-xs font-medium {{ $master && $botConfigured && ! $paused ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">{{ ! $master ? 'Dijeda' : ($paused ? 'Dijeda otomatis' : ($botConfigured ? 'Bot terkonfigurasi' : 'Bot belum diatur')) }}</span>
                </div>
                @if (! $botConfigured || ! $ownerConfigured)
                    <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Pengaturan bot atau nomor tujuan Pemilik belum lengkap. Hubungi Dev untuk menyelesaikan konfigurasi.</p>
                @endif
                <form action="{{ route('owner.payment-settings.notifications') }}" method="POST" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')
                    @foreach ([
                        ['automatic', 'Izinkan semua pesan otomatis', 'Matikan untuk menjeda seluruh pengiriman otomatis, termasuk pesan akun penghuni.', $master],
                        ['owner_auto', 'Notifikasi untuk Pemilik', 'Pengajuan sewa, bukti transfer baru, dan daftar tunggu. Maksimal satu ringkasan setiap '.max(10, (int) config('sodentna.interval')).' menit, pukul 08.00–20.00 WIB. Daftar tunggu diingatkan setiap 2 hari selama belum selesai.', $ownerAuto],
                        ['tenant_auto', 'Pengingat dan kuitansi penghuni', 'Pengingat mulai H-3, jatuh tempo, dan kuitansi sesuai jenis pesan yang dipilih.', $tenantAuto],
                    ] as [$field, $label, $description, $value])
                        <label class="flex cursor-pointer items-start justify-between gap-3 rounded-lg border border-slate-200 p-3">
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-navy">{{ $label }}</span>
                                <span class="mt-1 block text-xs leading-relaxed text-slate-600">{{ $description }}</span>
                            </span>
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" role="switch" name="{{ $field }}" value="1" @checked(old($field, $value)) class="mt-1 h-5 w-5 shrink-0 accent-teal-700">
                        </label>
                    @endforeach
                    <p class="text-xs text-slate-600">Notifikasi yang dimatikan tidak menghapus data. Daftar tunggu yang belum selesai akan diingatkan lagi ketika diaktifkan.</p>
                    <button type="submit" class="{{ $button }}">Simpan notifikasi</button>
                    <a href="{{ route('owner.whatsapp') }}" class="block py-1 text-sm font-medium text-brand-700">Atur jenis pesan penghuni & lihat riwayat WA →</a>
                </form>
            </section>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="font-semibold text-navy">Riwayat perubahan rekening</h2>
            <p class="mt-1 text-xs text-slate-600">Rekening lama tetap tercatat untuk memeriksa transfer yang sudah dilakukan.</p>
            @forelse ($history as $entry)
                <div class="mt-3 flex flex-col gap-1 border-t border-slate-100 pt-3 text-sm sm:flex-row sm:justify-between">
                    <div class="min-w-0">
                        <span class="font-semibold text-navy">{{ $entry->bank }} · {{ $entry->holder }}</span>
                        <span class="block break-all font-mono">{{ $entry->account }}</span>
                    </div>
                    <div class="text-xs text-slate-600 sm:text-right">
                        <p class="font-medium {{ $entry->id === $account?->id ? 'text-emerald-700' : '' }}">{{ $entry->id === $account?->id ? 'Rekening aktif' : 'Rekening sebelumnya' }}</p>
                        <p>{{ $entry->editor?->name ?? 'Konfigurasi awal / akun lama' }} · {{ $entry->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
                    </div>
                </div>
            @empty
                <p class="mt-3 text-sm text-slate-500">Belum ada perubahan melalui website.</p>
            @endforelse
            @if ($history->hasPages())<div class="mt-4">{{ $history->links() }}</div>@endif
        </section>
    </div>
</x-owner.layout>
