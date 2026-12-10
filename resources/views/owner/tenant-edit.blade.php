@php
    $in = 'mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-800 placeholder:text-slate-400 transition sm:text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'block text-xs font-semibold text-slate-700';
@endphp

<x-owner.layout :title="'Edit ' . $t->name" active="tenants">
    <div class="mx-auto max-w-3xl space-y-6">
        {{-- Breadcrumb & Header --}}
        <div>
            <a href="{{ route('owner.tenants.show', $t) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                <span>Kembali ke Profil {{ $t->name }}</span>
            </a>

            <div class="mt-2">
                <x-owner.header :title="'Edit Data & Berkas · ' . $t->name" subtitle="Perbarui biodata penghuni, kontak darurat, serta unggah arsip foto KTP atau formulir pendaftaran lama." />
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc space-y-0.5 pl-4">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('owner.tenants.update', $t) }}"
            enctype="multipart/form-data"
            class="space-y-5"
            x-data="{ idFileName: '', formFileName: '' }"
        >
            @csrf
            @method('PUT')

            {{-- 1. DATA DIRI PENGHUNI --}}
            <x-owner.card title="1. Data diri penghuni">
                <div class="space-y-4 p-5">
                    <label class="block">
                        <span class="{{ $lbl }}">Nama lengkap penghuni 1 <span class="text-red-500">*</span></span>
                        <input name="name" value="{{ old('name', $t->name) }}" required class="{{ $in }}">
                    </label>

                    @if ($current && $current->occupants === 2)
                        <label class="block">
                            <span class="{{ $lbl }}">Nama lengkap penghuni 2</span>
                            <input name="name_2" value="{{ old('name_2', $current->co_occupant_name) }}" class="{{ $in }}">
                        </label>
                    @endif

                    <label class="block">
                        <span class="{{ $lbl }}">Nomor WhatsApp <span class="text-red-500">*</span></span>
                        <input type="tel" inputmode="tel" name="phone" value="{{ old('phone', $t->phone) }}" required class="{{ $in }} tabular-nums">
                    </label>

                    <label class="block">
                        <span class="{{ $lbl }}">No. KTP / identitas (NIK)</span>
                        <input name="id_number" value="{{ old('id_number', $t->id_number) }}" placeholder="16 digit NIK" class="{{ $in }}">
                    </label>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="{{ $lbl }}">Tempat lahir</span>
                            <input name="birth_place" value="{{ old('birth_place', $t->birth_place) }}" placeholder="Kota kelahiran" class="{{ $in }}">
                        </label>

                        <label class="block">
                            <span class="{{ $lbl }}">Tanggal lahir</span>
                            <input type="date" name="birth_date" value="{{ old('birth_date', optional($t->birth_date)->toDateString()) }}" class="{{ $in }}">
                        </label>
                    </div>

                    <label class="block">
                        <span class="{{ $lbl }}">Agama</span>
                        <input name="religion" value="{{ old('religion', $t->religion) }}" placeholder="Mis. Islam / Kristen / Katolik / Hindu / Buddha" class="{{ $in }}">
                    </label>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="{{ $lbl }}">Pekerjaan / status</span>
                            <input name="job" value="{{ old('job', $t->job) }}" placeholder="Mis. Karyawan / Mahasiswa" class="{{ $in }}">
                        </label>

                        <label class="block">
                            <span class="{{ $lbl }}">Instansi / kampus / perusahaan</span>
                            <input name="institution" value="{{ old('institution', $t->institution) }}" placeholder="Nama tempat kerja atau kuliah" class="{{ $in }}">
                        </label>
                    </div>

                    <label class="block">
                        <span class="{{ $lbl }}">Alamat asal (sesuai KTP)</span>
                        <textarea name="address" rows="2" placeholder="Alamat lengkap asal" class="{{ $in }}">{{ old('address', $t->address) }}</textarea>
                    </label>
                </div>
            </x-owner.card>

            {{-- 2. KONTAK DARURAT --}}
            <x-owner.card title="2. Kontak darurat">
                <div class="space-y-4 p-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="{{ $lbl }}">Nama kontak darurat</span>
                            <input name="emergency_name" value="{{ old('emergency_name', $t->emergency_name) }}" placeholder="Mis. Nama orang tua / saudara" class="{{ $in }}">
                        </label>

                        <label class="block">
                            <span class="{{ $lbl }}">Hubungan</span>
                            <input name="emergency_relation" value="{{ old('emergency_relation', $t->emergency_relation) }}" placeholder="Mis. Ibu / Kakak" class="{{ $in }}">
                        </label>
                    </div>

                    <label class="block">
                        <span class="{{ $lbl }}">Telepon / WhatsApp darurat</span>
                        <input type="tel" inputmode="tel" name="emergency_phone" value="{{ old('emergency_phone', $t->emergency_phone) }}" placeholder="08xxxxxxxxxx" class="{{ $in }}">
                    </label>

                    <label class="block">
                        <span class="{{ $lbl }}">Alamat kontak darurat</span>
                        <input name="emergency_address" value="{{ old('emergency_address', $t->emergency_address) }}" placeholder="Alamat singkat" class="{{ $in }}">
                    </label>
                </div>
            </x-owner.card>

            {{-- 3. ARSIP FOTO KTP & FORMULIR LAMA --}}
            <x-owner.card title="3. Arsip foto identitas & formulir lama" note="Unggah foto berkas manual agar tersimpan digital di profil penghuni.">
                <div class="space-y-5 p-5">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="{{ $lbl }}">Foto KTP / Kartu Identitas</span>
                            @if ($t->id_doc_path)
                                <a href="{{ route('owner.tenants.id', $t) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-brand-700 hover:underline">
                                    Lihat file tersimpan →
                                </a>
                            @endif
                        </div>

                        <label class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-brand/50 bg-brand-50/40 p-4 text-center transition hover:border-brand hover:bg-brand-50/80">
                            <input type="file" name="id_doc" accept="image/jpeg,image/png,application/pdf" class="sr-only" @change="idFileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                            <span class="rounded-lg bg-brand px-3.5 py-1.5 text-xs font-semibold text-white" x-text="idFileName ? 'Ganti Foto KTP' : ($t->id_doc_path ? 'Unggah Foto KTP Baru (Ganti)' : 'Pilih Foto KTP / Identitas')"></span>
                            <span class="mt-1.5 text-xs font-medium" :class="idFileName ? 'text-emerald-700' : 'text-slate-600'" x-text="idFileName ? 'File terpilih: ' + idFileName : '{{ $t->id_doc_path ? 'Sudah ada berkas KTP tersimpan' : 'Belum ada file dipilih' }}'"></span>
                            <span class="mt-0.5 text-[11px] text-slate-400">Format JPG, PNG, atau PDF (maks. 5 MB).</span>
                        </label>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <span class="{{ $lbl }}">Foto / Scan Formulir Kertas Lama (Bertanda Tangan)</span>
                            @if ($t->legacy_form_path)
                                <a href="{{ route('owner.tenants.legacy_form', $t) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-brand-700 hover:underline">
                                    Lihat scan tersimpan →
                                </a>
                            @endif
                        </div>

                        <label class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/60 p-4 text-center transition hover:border-brand hover:bg-brand-50/30">
                            <input type="file" name="legacy_form_doc" accept="image/jpeg,image/png,application/pdf" class="sr-only" @change="formFileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                            <span class="rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-navy" x-text="formFileName ? 'Ganti Scan Formulir' : '{{ $t->legacy_form_path ? 'Unggah Scan Baru (Ganti)' : 'Pilih Foto / Scan Formulir Lama' }}'"></span>
                            <span class="mt-1.5 text-xs font-medium" :class="formFileName ? 'text-emerald-700' : 'text-slate-600'" x-text="formFileName ? 'File terpilih: ' + formFileName : '{{ $t->legacy_form_path ? 'Sudah ada scan formulir lama tersimpan' : 'Belum ada file dipilih' }}'"></span>
                            <span class="mt-0.5 text-[11px] text-slate-400">Format JPG, PNG, atau PDF (maks. 5 MB).</span>
                        </label>
                    </div>
                </div>
            </x-owner.card>

            <div class="flex items-center justify-end gap-2.5">
                <a href="{{ route('owner.tenants.show', $t) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                    Batal
                </a>
                <button class="rounded-lg bg-brand px-5 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</x-owner.layout>