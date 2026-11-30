@php
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-800 placeholder:text-slate-400 transition sm:text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-50 disabled:text-slate-500';
    $lbl = 'mb-1.5 block text-sm font-medium text-slate-700';
    $masked = $tenant->id_number ? (strlen($tenant->id_number) > 6 ? substr($tenant->id_number, 0, 4) . str_repeat('•', strlen($tenant->id_number) - 8) . substr($tenant->id_number, -4) : '••••••') : '—';
    $initials = collect(explode(' ', trim($tenant->name)))->filter()->take(2)->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

<x-tenant.layout title="Profil" active="profile">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-navy">Profil &amp; Akun</h1>
            <p class="mt-0.5 text-sm text-slate-500">Kelola kontak darurat, email, dan kata sandi akun penghuni Anda.</p>
        </div>

        @if (session('ok'))
            <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                <span>{{ session('ok') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc space-y-0.5 pl-5">
                    @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif

        {{-- IDENTITAS UTAMA (TERKUNCI) --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-navy text-base font-bold text-white">
                        {{ $initials ?: 'P' }}
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-navy">{{ $tenant->name }}</h2>
                        <p class="text-xs text-slate-500">WhatsApp: <span class="font-medium text-slate-700">{{ $tenant->phone }}</span> · NIK: <span class="font-mono">{{ $masked }}</span></p>
                    </div>
                </div>
                <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                    Data utama dikunci pengelola
                </span>
            </div>
            <p class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-400">
                Perubahan nama, nomor identitas, atau nomor WhatsApp (akses masuk) hanya dapat dilakukan oleh pengelola kos.
            </p>
        </section>

        {{-- FORM PROFIL & KONTAK DARURAT --}}
        <form method="POST" action="{{ route('tenant.profile.update') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            @csrf
            @method('PUT')

            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-semibold text-navy">Email &amp; Kontak Darurat</h2>
                <p class="text-xs text-slate-500">Pastikan nomor kontak darurat selalu aktif dan dapat dihubungi.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block sm:col-span-2">
                    <span class="{{ $lbl }}">Email <span class="font-normal text-slate-400">(opsional)</span></span>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" placeholder="nama@email.com" class="{{ $in }}">
                </label>

                <label class="block">
                    <span class="{{ $lbl }}">Nama kontak darurat</span>
                    <input name="emergency_name" value="{{ old('emergency_name', $tenant->emergency_name) }}" required class="{{ $in }}">
                </label>

                <label class="block">
                    <span class="{{ $lbl }}">Hubungan</span>
                    <input name="emergency_relation" value="{{ old('emergency_relation', $tenant->emergency_relation) }}" placeholder="Mis. Orang tua / Saudara" required class="{{ $in }}">
                </label>

                <label class="block">
                    <span class="{{ $lbl }}">Telepon kontak darurat</span>
                    <input type="tel" inputmode="tel" name="emergency_phone" value="{{ old('emergency_phone', $tenant->emergency_phone) }}" required class="{{ $in }}">
                </label>

                <label class="block">
                    <span class="{{ $lbl }}">Alamat kontak darurat <span class="font-normal text-slate-400">(opsional)</span></span>
                    <input name="emergency_address" value="{{ old('emergency_address', $tenant->emergency_address) }}" class="{{ $in }}">
                </label>
            </div>

            <div class="pt-1">
                <button class="w-full rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700 sm:w-auto">Simpan Perubahan</button>
            </div>
        </form>

        {{-- FORM GANTI KATA SANDI --}}
        <form method="POST" action="{{ route('tenant.profile.password') }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            @csrf
            @method('PUT')

            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-semibold text-navy">Keamanan &amp; Kata Sandi</h2>
                <p class="text-xs text-slate-500">Gunakan minimal 8 karakter yang sulit ditebak.</p>
            </div>

            @if (session('ok_password'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('ok_password') }}</div>
            @endif
            @if ($errors->password->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    @foreach ($errors->password->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-3">
                <label class="block">
                    <span class="{{ $lbl }}">Kata sandi saat ini</span>
                    <input type="password" name="current_password" autocomplete="current-password" required class="{{ $in }}">
                </label>
                <label class="block">
                    <span class="{{ $lbl }}">Kata sandi baru</span>
                    <input type="password" name="password" autocomplete="new-password" required class="{{ $in }}">
                </label>
                <label class="block">
                    <span class="{{ $lbl }}">Ulangi kata sandi baru</span>
                    <input type="password" name="password_confirmation" autocomplete="new-password" required class="{{ $in }}">
                </label>
            </div>

            <div class="pt-1">
                <button class="w-full rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-navy transition hover:bg-slate-50 sm:w-auto">Perbarui Kata Sandi</button>
            </div>
        </form>
    </div>
</x-tenant.layout>