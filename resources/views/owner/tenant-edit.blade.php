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
                <x-owner.header :title="'Edit Data & Berkas · ' . $t->name" subtitle="Perbarui kamar, tanggal masuk, tarif sewa, biodata penghuni, kontak darurat, serta arsip berkas." />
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
            x-data="{
                idFileName: '',
                formFileName: '',
                dragId: false,
                dragForm: false,
                occ: {{ (int) old('occupants', $current?->occupants ?? 1) }},
                mode: '{{ old('mode', $current?->mode ?? 'monthly') }}',
                handleDrop(event, inputRef, type) {
                    const file = event.dataTransfer.files[0];
                    if (!file) return;
                    const allowed = ['image/jpeg', 'image/png', 'application/pdf'];
                    if (!allowed.includes(file.type)) {
                        alert('Format file harus JPG, PNG, atau PDF.');
                        return;
                    }
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    inputRef.files = dt.files;
                    if (type === 'id') {
                        this.idFileName = file.name;
                        this.dragId = false;
                    } else {
                        this.formFileName = file.name;
                        this.dragForm = false;
                    }
                }
            }"
        >
            @csrf
            @method('PUT')

            {{-- 1. KAMAR, TANGGAL MASUK & TARIF SEWA --}}
            @if ($current)
                <x-owner.card title="1. Kamar, tanggal masuk & tarif sewa" note="Perubahan nomor kamar aktif akan otomatis memperbarui status ketersediaan kamar lama dan kamar baru.">
                    <div class="grid gap-4 p-5 sm:grid-cols-2">
                        <label class="block">
                            <span class="{{ $lbl }}">Nomor kamar <span class="text-red-500">*</span></span>
                            <select name="room_id" required class="{{ $in }}">
                                @foreach ($rooms as $rm)
                                    <option value="{{ $rm['id'] }}" @selected((string) old('room_id', $current->room_id) === (string) $rm['id'])>
                                        {{ $rm['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <div>
                            <span class="{{ $lbl }}">Tipe sewa</span>
                            <div class="mt-1.5 grid grid-cols-2 gap-2.5">
                                <label :class="mode === 'monthly' ? 'border-brand bg-brand-50/50 text-navy font-semibold' : 'border-slate-200 bg-white text-slate-600'" class="flex cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-2.5 text-xs">
                                    <input type="radio" name="mode" value="monthly" x-model="mode" class="accent-brand">
                                    <span>Bulanan</span>
                                </label>
                                <label :class="mode === 'daily' ? 'border-brand bg-brand-50/50 text-navy font-semibold' : 'border-slate-200 bg-white text-slate-600'" class="flex cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-2.5 text-xs">
                                    <input type="radio" name="mode" value="daily" x-model="mode" class="accent-brand">
                                    <span>Harian</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <span class="{{ $lbl }}">Jumlah penghuni</span>
                            <div class="mt-1.5 grid grid-cols-2 gap-2.5">
                                <label :class="occ === 1 ? 'border-brand bg-brand-50/50 text-navy font-semibold' : 'border-slate-200 bg-white text-slate-600'" class="flex cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-2.5 text-xs">
                                    <input type="radio" name="occupants" value="1" x-model.number="occ" class="accent-brand">
                                    <span>1 Orang</span>
                                </label>
                                <label :class="occ === 2 ? 'border-brand bg-brand-50/50 text-navy font-semibold' : 'border-slate-200 bg-white text-slate-600'" class="flex cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-2.5 text-xs">
                                    <input type="radio" name="occupants" value="2" x-model.number="occ" class="accent-brand">
                                    <span>2 Orang</span>
                                </label>
                            </div>
                        </div>

                        <label class="block">
                            <span class="{{ $lbl }}">Tanggal mulai masuk <span class="text-red-500">*</span></span>
                            <input type="date" name="start_date" value="{{ old('start_date', optional($current->start_date)->toDateString()) }}" required class="{{ $in }}">
                        </label>

                        <label class="block" x-show="mode === 'monthly'" x-cloak>
                            <span class="{{ $lbl }}">Jatuh tempo berikutnya</span>
                            <input type="date" name="next_due_date" value="{{ old('next_due_date', optional($current->next_due_date)->toDateString()) }}" class="{{ $in }}">
                        </label>

                        <label class="block" x-show="mode === 'daily' || '{{ $current->status }}' === 'ended'" x-cloak>
                            <span class="{{ $lbl }}">Tanggal keluar / selesai</span>
                            <input type="date" name="end_date" value="{{ old('end_date', optional($current->end_date)->toDateString()) }}" class="{{ $in }}">
                        </label>

                        <label class="block">
                            <span class="{{ $lbl }}">Tarif sewa (Rp) <span class="text-red-500">*</span></span>
                            <input type="number" min="0" name="rate" value="{{ old('rate', $current->rate) }}" required class="{{ $in }} tabular-nums">
                            @if ($current->mode === 'monthly' && in_array($current->status, ['reserved', 'active', 'pending_checkout'], true))
                                <p class="mt-1 text-xs text-slate-500">Tagihan bulan ini dan berikutnya yang belum dibayar ikut disesuaikan. Tagihan sebelumnya, pembayaran, dan bukti transfer yang sedang diperiksa tidak diubah.</p>
                            @endif
                        </label>

                        <label class="block">
                            <span class="{{ $lbl }}">Nominal deposit (Rp) <span class="text-red-500">*</span></span>
                            <input type="number" min="0" name="deposit_amount" value="{{ old('deposit_amount', $current->deposit_amount) }}" required class="{{ $in }} tabular-nums">
                            <p class="mt-1 text-xs text-slate-500">Nominal deposit yang disepakati, bukan uang yang sudah dibayar. Catat atau koreksi uang diterima di Tagihan &amp; Pembayaran.</p>
                        </label>
                    </div>
                </x-owner.card>
            @endif

            {{-- 2. DATA DIRI PENGHUNI --}}
            <x-owner.card title="{{ $current ? '2. Data diri penghuni' : '1. Data diri penghuni' }}">
                <div class="space-y-4 p-5">
                    <label class="block">
                        <span class="{{ $lbl }}">Nama lengkap penghuni 1 <span class="text-red-500">*</span></span>
                        <input name="name" value="{{ old('name', $t->name) }}" required class="{{ $in }}">
                    </label>

                    <label class="block" x-show="occ === 2" x-cloak>
                        <span class="{{ $lbl }}">Nama lengkap penghuni 2</span>
                        <input name="name_2" value="{{ old('name_2', $current?->co_occupant_name) }}" class="{{ $in }}">
                    </label>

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

            {{-- 3. KONTAK DARURAT --}}
            <x-owner.card title="{{ $current ? '3. Kontak darurat' : '2. Kontak darurat' }}">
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

            {{-- 4. ARSIP FOTO KTP & FORMULIR LAMA --}}
            <x-owner.card title="{{ $current ? '4. Arsip foto identitas & formulir lama' : '3. Arsip foto identitas & formulir lama' }}" note="Unggah foto berkas manual atau tarik & lepas file agar tersimpan digital di profil penghuni.">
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

                        <label
                            @dragover.prevent="dragId = true"
                            @dragleave.prevent="dragId = false"
                            @drop.prevent="dragId = false; handleDrop($event, $refs.idInput, 'id')"
                            :class="dragId ? 'border-brand bg-brand-50 ring-2 ring-brand/20' : 'border-brand/50 bg-brand-50/40 hover:border-brand hover:bg-brand-50/80'"
                            class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed p-4 text-center transition"
                        >
                            <input
                                type="file"
                                name="id_doc"
                                x-ref="idInput"
                                accept="image/jpeg,image/png,application/pdf"
                                class="sr-only"
                                @change="idFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                            >
                            <span class="rounded-lg bg-brand px-3.5 py-1.5 text-xs font-semibold text-white" x-text="idFileName ? 'Ganti Foto KTP' : '{{ $t->id_doc_path ? 'Pilih atau Tarik Foto KTP Baru' : 'Pilih atau Tarik Foto KTP' }}'"></span>
                            <span class="mt-1.5 text-xs font-medium" :class="idFileName ? 'text-emerald-700' : 'text-slate-600'" x-text="idFileName ? 'File terpilih: ' + idFileName : 'Tarik & lepas file ke sini, atau klik untuk memilih'"></span>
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

                        <label
                            @dragover.prevent="dragForm = true"
                            @dragleave.prevent="dragForm = false"
                            @drop.prevent="dragForm = false; handleDrop($event, $refs.formInput, 'form')"
                            :class="dragForm ? 'border-brand bg-brand-50 ring-2 ring-brand/20' : 'border-slate-300 bg-slate-50/60 hover:border-brand hover:bg-brand-50/30'"
                            class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed p-4 text-center transition"
                        >
                            <input
                                type="file"
                                name="legacy_form_doc"
                                x-ref="formInput"
                                accept="image/jpeg,image/png,application/pdf"
                                class="sr-only"
                                @change="formFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                            >
                            <span class="rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-navy" x-text="formFileName ? 'Ganti Scan Formulir' : '{{ $t->legacy_form_path ? 'Pilih atau Tarik Scan Baru' : 'Pilih atau Tarik Scan Formulir' }}'"></span>
                            <span class="mt-1.5 text-xs font-medium" :class="formFileName ? 'text-emerald-700' : 'text-slate-600'" x-text="formFileName ? 'File terpilih: ' + formFileName : 'Tarik & lepas file ke sini, atau klik untuk memilih'"></span>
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