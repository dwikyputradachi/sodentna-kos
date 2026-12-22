@php
    $requestedRoom = collect($rooms)->firstWhere('id', request()->integer('kamar'));
    $in = 'mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-800 placeholder:text-slate-400 transition sm:text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'block text-xs font-semibold text-slate-700';
@endphp

<x-owner.layout title="Tambah Penghuni" active="tenants">
    <div class="mx-auto max-w-3xl space-y-6">
        {{-- Breadcrumb & Header --}}
        <div>
            <a href="{{ route('owner.tenants') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                <span>Kembali ke Daftar Penghuni</span>
            </a>

            <div class="mt-2">
                <x-owner.header title="Tambah Penghuni" subtitle="Untuk penghuni baru, pilih kamar dan tanggal masuk. Gunakan Riwayat Alumni hanya untuk arsip sewa yang sudah selesai." />
            </div>
        </div>

        {{-- Validasi Error --}}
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
            action="{{ route('owner.tenants.store') }}"
            enctype="multipart/form-data"
            class="space-y-5"
            @if ($requestedRoom && !session()->hasOldInput()) x-init="sync()" @endif
            x-data="{
                availRooms: @js($rooms),
                allRooms: @js($allRooms ?? $rooms),
                isAlumni: {{ old('is_alumni') ? 'true' : 'false' }},
                mode: '{{ old('mode', 'monthly') }}',
                room: @js((string) old('room_id', $requestedRoom['id'] ?? '')),
                occ: {{ (int) old('occupants', 1) }},
                rate: '{{ old('rate') }}',
                deposit: '{{ old('deposit_amount') }}',
                idFileName: '',
                formFileName: '',
                dragId: false,
                dragForm: false,
                get listRooms() { return this.isAlumni ? this.allRooms : this.availRooms },
                get r() { return this.listRooms.find(x => String(x.id) === String(this.room)) },
                sync() {
                    const r = this.r;
                    if (!r) return;
                    if (this.occ > r.cap) this.occ = r.cap;
                    if (this.mode === 'daily') {
                        this.rate = r.daily_rate || 150000;
                        this.deposit = 100000;
                    } else {
                        this.rate = this.occ === 2 ? r.rate_two : r.rate_one;
                        this.deposit = r.deposit;
                    }
                },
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

            {{-- 1. INFORMASI KAMAR & TARIF SEWA --}}
            <x-owner.card title="1. Kamar & tarif sewa" note="Cocokkan tarif dan deposit dengan kesepakatan sebelum menyimpan.">
                <div class="space-y-4 p-5">
                    {{-- Status Pencatatan: Aktif vs Alumni --}}
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                        <label class="flex cursor-pointer items-start gap-2.5 text-sm">
                            <input type="checkbox" name="is_alumni" value="1" x-model="isAlumni" @change="room = ''" class="mt-0.5 rounded border-slate-300 text-brand accent-brand">
                            <div>
                                <span class="font-semibold text-navy">Catat sebagai Riwayat Alumni (sudah keluar)</span>
                                <p class="text-xs text-slate-500">Centang jika berkas ini adalah penghuni lama (mis. Juni 2026) yang sudah selesai sewa. Status kamar saat ini tidak akan berubah.</p>
                            </div>
                        </label>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <label class="block">
                            <span class="{{ $lbl }}" x-text="isAlumni ? 'Riwayat nomor kamar *' : 'Pilih kamar (tersedia) *'"></span>
                            <select name="room_id" x-model="room" @change="sync()" required class="{{ $in }}">
                                <option value="">— Pilih nomor kamar —</option>
                                <template x-for="x in listRooms" :key="x.id">
                                    <option :value="x.id" :selected="String(x.id) === String(room)" x-text="x.label"></option>
                                </template>
                            </select>
                        </label>

                        <div>
                            <span class="{{ $lbl }}">Tipe sewa <span class="text-red-500">*</span></span>
                            <div class="mt-1.5 grid grid-cols-2 gap-2.5">
                                <label
                                    :class="mode === 'monthly' ? 'border-brand bg-brand-50/50 text-navy font-semibold' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                    class="flex cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-2.5 text-xs transition"
                                >
                                    <input type="radio" name="mode" value="monthly" x-model="mode" @change="sync()" class="accent-brand">
                                    <span>Bulanan</span>
                                </label>

                                <label
                                    :class="mode === 'daily' ? 'border-brand bg-brand-50/50 text-navy font-semibold' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                    class="flex cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-2.5 text-xs transition"
                                >
                                    <input type="radio" name="mode" value="daily" x-model="mode" @change="sync()" class="accent-brand">
                                    <span>Harian</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <span class="{{ $lbl }}">Jumlah penghuni <span class="text-red-500">*</span></span>
                            <div class="mt-1.5 grid grid-cols-2 gap-2.5">
                                <label
                                    :class="occ === 1 ? 'border-brand bg-brand-50/50 text-navy font-semibold' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                    class="flex cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-2.5 text-xs transition"
                                >
                                    <input type="radio" name="occupants" value="1" x-model.number="occ" @change="sync()" class="accent-brand">
                                    <span>1 Orang</span>
                                </label>

                                <label
                                    :class="occ === 2 ? 'border-brand bg-brand-50/50 text-navy font-semibold' : (r && r.cap < 2 ? 'border-slate-100 bg-slate-50 text-slate-300 cursor-not-allowed' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 cursor-pointer')"
                                    class="flex items-center gap-2 rounded-lg border px-3.5 py-2.5 text-xs transition"
                                >
                                    <input type="radio" name="occupants" value="2" x-model.number="occ" @change="sync()" :disabled="r && r.cap < 2" class="accent-brand">
                                    <span>2 Orang</span>
                                </label>
                            </div>
                        </div>

                        <label class="block">
                            <span class="{{ $lbl }}">Tanggal mulai masuk <span class="text-red-500">*</span></span>
                            <input type="date" name="start_date" value="{{ old('start_date') }}" required class="{{ $in }}">
                        </label>

                        <label class="block" x-show="isAlumni || mode === 'daily'" x-cloak>
                            <span class="{{ $lbl }}">Tanggal keluar / selesai <span x-show="isAlumni" class="text-red-500">*</span></span>
                            <input type="date" name="end_date" value="{{ old('end_date') }}" :required="isAlumni" class="{{ $in }}">
                            <span class="mt-1 block text-xs text-slate-400">Isi tanggal selesai sewa (mis. 2026-06-03).</span>
                        </label>

                        <label class="block" x-show="!isAlumni && mode === 'monthly'" x-cloak>
                            <span class="{{ $lbl }}">Jatuh tempo berikutnya <span class="font-normal text-slate-400">(opsional)</span></span>
                            <input type="date" name="next_due_date" value="{{ old('next_due_date') }}" class="{{ $in }}">
                            <span class="mt-1 block text-xs text-slate-400">Kosongkan = otomatis bulan depan.</span>
                        </label>

                        <label class="block">
                            <span class="{{ $lbl }}" x-text="mode === 'daily' ? 'Tarif sewa per hari (Rp) *' : 'Tarif sewa per bulan (Rp) *'"></span>
                            <input type="number" min="0" name="rate" x-model="rate" required placeholder="0" class="{{ $in }} tabular-nums">
                        </label>

                        <label class="block">
                            <span class="{{ $lbl }}">Nominal deposit (Rp) <span class="text-red-500">*</span></span>
                            <input type="number" min="0" name="deposit_amount" x-model="deposit" required placeholder="0" class="{{ $in }} tabular-nums">
                            <span class="mt-1 block text-xs text-slate-400" x-show="mode === 'daily'" x-cloak>Harian: 100.000 (1 hari) atau 200.000 (&gt; 3 hari).</span>
                        </label>
                    </div>
                </div>
            </x-owner.card>

            {{-- 2. IDENTITAS & BERKAS PENGHUNI --}}
            <x-owner.card title="2. Data diri & berkas penghuni" note="Biodata serta foto KTP/formulir lama bisa dilengkapi sekarang atau lewat menu Edit.">
                <div class="space-y-4 p-5">
                    <label class="block">
                        <span class="{{ $lbl }}">Nama lengkap penghuni 1 <span class="text-red-500">*</span></span>
                        <input name="name" value="{{ old('name') }}" required placeholder="Sesuai KTP" class="{{ $in }}">
                    </label>

                    <label class="block" x-show="occ === 2" x-cloak>
                        <span class="{{ $lbl }}">Nama lengkap penghuni 2</span>
                        <input name="name_2" value="{{ old('name_2') }}" placeholder="Nama teman sekamar" class="{{ $in }}">
                    </label>

                    <label class="block">
                        <span class="{{ $lbl }}">Nomor WhatsApp <span class="text-red-500">*</span></span>
                        <input type="tel" inputmode="tel" name="phone" value="{{ old('phone') }}" required placeholder="Mis. 081234567890" class="{{ $in }} tabular-nums">
                    </label>
                </div>

                {{-- Biodata, Kontak Darurat & Unggah Berkas Lama --}}
                <details open class="border-t border-slate-100 bg-slate-50/40 px-5 py-4 text-sm">
                    <summary class="cursor-pointer font-semibold text-navy hover:text-brand-700">
                        Biodata, Kontak Darurat &amp; Unggah Berkas Lama <span class="font-normal text-slate-400">(opsional, bisa dilengkapi nanti)</span>
                    </summary>

                    <div class="mt-4 space-y-5 border-t border-slate-200/70 pt-4">
                        <div class="space-y-4">
                            @foreach ([
                                ['id_number', 'No. KTP / identitas (NIK)', 'text', '16 digit NIK'],
                                ['birth_place', 'Tempat lahir', 'text', 'Kota kelahiran'],
                                ['birth_date', 'Tanggal lahir', 'date', ''],
                                ['religion', 'Agama', 'text', 'Mis. Islam / Kristen / Katolik / Hindu / Buddha'],
                                ['job', 'Pekerjaan / status', 'text', 'Mis. Karyawan / Mahasiswa'],
                                ['institution', 'Instansi / kampus / perusahaan', 'text', 'Nama tempat kerja atau kuliah'],
                                ['address', 'Alamat asal (sesuai KTP)', 'text', 'Alamat lengkap asal'],
                            ] as [$n, $l, $ty, $ph])
                                <label class="block">
                                    <span class="{{ $lbl }}">{{ $l }}</span>
                                    <input type="{{ $ty }}" name="{{ $n }}" value="{{ old($n) }}" placeholder="{{ $ph }}" class="{{ $in }}">
                                </label>
                            @endforeach
                        </div>

                        <div class="space-y-4 border-t border-slate-200/70 pt-4">
                            <div class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Kontak Darurat</div>
                            @foreach ([
                                ['emergency_name', 'Nama kontak darurat', 'text', 'Mis. Nama orang tua / saudara'],
                                ['emergency_relation', 'Hubungan', 'text', 'Mis. Ibu / Kakak'],
                                ['emergency_phone', 'Telepon / WhatsApp darurat', 'tel', '08xxxxxxxxxx'],
                                ['emergency_address', 'Alamat kontak darurat', 'text', 'Alamat singkat'],
                            ] as [$n, $l, $ty, $ph])
                                <label class="block">
                                    <span class="{{ $lbl }}">{{ $l }}</span>
                                    <input type="{{ $ty }}" name="{{ $n }}" value="{{ old($n) }}" placeholder="{{ $ph }}" class="{{ $in }}">
                                </label>
                            @endforeach
                        </div>

                        {{-- Unggah Foto KTP & Scan Formulir Lama --}}
                        <div class="space-y-4 border-t border-slate-200/70 pt-4">
                            <div class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Arsip Berkas Fisik</div>

                            <div>
                                <span class="{{ $lbl }}">Foto KTP / Kartu Identitas</span>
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
                                    <span class="rounded-lg bg-brand px-3.5 py-1.5 text-xs font-semibold text-white" x-text="idFileName ? 'Ganti Foto KTP' : 'Pilih atau Tarik Foto KTP'"></span>
                                    <span class="mt-1.5 text-xs font-medium" :class="idFileName ? 'text-emerald-700' : 'text-slate-600'" x-text="idFileName ? 'File terpilih: ' + idFileName : 'Tarik & lepas file ke sini, atau klik untuk memilih'"></span>
                                    <span class="mt-0.5 text-[11px] text-slate-400">JPG, PNG, atau PDF (maks. 5 MB)</span>
                                </label>
                            </div>

                            <div>
                                <span class="{{ $lbl }}">Foto / Scan Formulir Kertas Lama (Bertanda Tangan)</span>
                                <label
                                    @dragover.prevent="dragForm = true"
                                    @dragleave.prevent="dragForm = false"
                                    @drop.prevent="dragForm = false; handleDrop($event, $refs.formInput, 'form')"
                                    :class="dragForm ? 'border-brand bg-brand-50 ring-2 ring-brand/20' : 'border-slate-300 bg-white hover:border-brand hover:bg-brand-50/30'"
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
                                    <span class="rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-navy" x-text="formFileName ? 'Ganti Scan Formulir' : 'Pilih atau Tarik Scan Formulir'"></span>
                                    <span class="mt-1.5 text-xs font-medium" :class="formFileName ? 'text-emerald-700' : 'text-slate-600'" x-text="formFileName ? 'File terpilih: ' + formFileName : 'Tarik & lepas file ke sini, atau klik untuk memilih'"></span>
                                    <span class="mt-0.5 text-[11px] text-slate-400">JPG, PNG, atau PDF (maks. 5 MB)</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </details>
            </x-owner.card>

            {{-- 3. OPSI AKUN PORTAL & TOMBOL SIMPAN --}}
            <div class="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center">
                <label class="flex cursor-pointer items-start gap-2.5 text-sm text-slate-700" :class="isAlumni ? 'opacity-50 pointer-events-none' : ''">
                    <input type="checkbox" name="create_account" value="1" :checked="!isAlumni" :disabled="isAlumni" class="mt-0.5 rounded border-slate-300 text-brand accent-brand">
                    <div>
                        <span class="font-semibold text-navy">Buat akun portal penghuni otomatis</span>
                        <p class="text-xs text-slate-500" x-text="isAlumni ? 'Nonaktif otomatis untuk pencatatan riwayat alumni.' : 'Kata sandi & tautan masuk akan tampil setelah disimpan agar bisa dikirim lewat WhatsApp.'"></p>
                    </div>
                </label>

                <div class="flex shrink-0 items-center gap-2.5">
                    <a href="{{ route('owner.tenants') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                        Batal
                    </a>
                    <button class="rounded-lg bg-brand px-5 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                        Simpan Penghuni
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-owner.layout>