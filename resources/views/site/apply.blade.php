@php
    $in = 'mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-800 placeholder:text-slate-400 shadow-2xs transition sm:text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $lbl = 'block text-sm font-semibold text-navy';
@endphp

<x-site.layout :title="$invite ? 'Pendaftaran Penghuni Pengganti' : 'Pengajuan Sewa'" active="apply">
    <div class="mx-auto max-w-2xl space-y-6 pb-8">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-navy sm:text-2xl">{{ $invite ? 'Formulir Penghuni Pengganti' : 'Formulir Pengajuan Sewa' }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $invite ? 'Isi data diri dan tanda tangan. Pengalihan berlangsung setelah pengelola menyetujui.' : 'Isi formulir dari atas ke bawah dengan lengkap. Kamar baru dikunci setelah pengajuan disetujui pengelola.' }}</p>
        </div>

        @if (session('done'))
            @php $d = session('done'); @endphp
            <div class="space-y-3 rounded-xl border border-emerald-200 bg-emerald-50 p-5 text-sm text-emerald-800"
                 x-data x-init="try { const k = 'sodentna_apps'; const l = JSON.parse(localStorage.getItem(k) || '[]').filter(i => i.code !== @js($d['code'])); l.unshift({ code: @js($d['code']), last4: @js($d['last4']), plan: @js($d['plan']), at: new Date().toISOString() }); localStorage.setItem(k, JSON.stringify(l.slice(0, 10))) } catch (e) {}">
                <div class="font-semibold">{{ $d['existing'] ? 'Pengajuan Anda sudah tercatat sebelumnya.' : 'Pengajuan berhasil terkirim.' }}</div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-2xl font-bold tracking-wide text-navy">{{ $d['code'] }}</span>
                    <x-copy :text="$d['code']" />
                </div>
                <p>Simpan kode ini untuk mengecek status persetujuan. Kode juga tersimpan otomatis di perangkat ini pada halaman <strong>Status Pengajuan</strong>.</p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <a href="https://wa.me/{{ $d['phone'] }}?text={{ rawurlencode('Kode pengajuan sewa Kos Sodentna saya: ' . $d['code']) }}" target="_blank" rel="noopener" class="rounded-lg bg-brand px-4 py-2 font-semibold text-white transition hover:bg-brand-700">Simpan ke WhatsApp Saya</a>
                    <a href="{{ route('site.status') }}" class="rounded-lg border border-emerald-300 bg-white px-4 py-2 font-semibold text-emerald-800 transition hover:bg-emerald-100/50">Cek Status Pengajuan</a>
                </div>
            </div>
        @elseif (! $any)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">Pengajuan sewa belum dibuka saat ini. Silakan hubungi pengelola via WhatsApp.</div>
        @else
            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <div class="mb-1 font-semibold">Mohon periksa kembali isian berikut:</div>
                    <ul class="list-disc space-y-0.5 pl-5">
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ $invite ? request()->fullUrl() : route('site.apply.store') }}" enctype="multipart/form-data" class="space-y-6"
                  x-data="{
                    plan: '{{ $invite ? $sel : old('plan', $sel) }}',
                    plans: @js($plans),
                    rules: @js($rulesByPlan),
                    rooms: @js($rooms),
                    room: '{{ $invite ? $selRoom : old('room_id', $selRoom) }}',
                    job: '{{ old('job_choice', 'Mahasiswa') }}',
                    start: '{{ $invite ? $invite->handed_over_on->toDateString() : old('start_date') }}',
                    end: '{{ old('end_date') }}',
                    file1Name: '',
                    file2Name: '',
                    rp(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID') },
                    get daily() { return this.plan === 'daily' },
                    get nights() { if (!this.start || !this.end) return 0; return Math.max(0, Math.round((new Date(this.end) - new Date(this.start)) / 86400000)) },
                    get r() { return this.rooms[this.room] },
                    eligible(r) { return this.plan === 'two' ? (r.cap >= 2 && !!r.rate_two) : (this.daily ? (r.allows_daily && !!r.daily_rate) : true) },
                    roomOk(id) { const r = this.rooms[id]; return r.available && this.eligible(r) },
                    roomLabel(id) { const r = this.rooms[id]; if (!r.available) return r.statusLabel; if (this.eligible(r)) return 'Tersedia'; return this.plan === 'two' ? 'Untuk 1 orang' : 'Tanpa harian' },
                    pickRoom(id) { if (this.roomOk(id)) this.room = String(id) },
                    rate() { const r = this.r; if (!r) return this.plans[this.plan].price; return this.plan === 'two' ? r.rate_two : (this.daily ? r.daily_rate : r.rate_one) },
                    get total() { if (this.daily) return this.nights * this.rate(); const r = this.r; return r ? this.rate() + r.deposit : this.plans[this.plan].total },
                    pick(k) { if (this.plans[k].available) { this.plan = k; if (this.room && !this.roomOk(this.room)) this.room = '' } }
                  }">
                @csrf
                <input type="hidden" name="plan" :value="plan">

                @if ($invite)
                    <input type="hidden" name="room_id" value="{{ $selRoom }}">
                    <section class="rounded-xl border border-brand/30 bg-brand-50/50 p-4 text-sm text-navy">
                        <h2 class="mb-3 text-lg font-semibold">Kamar {{ $rooms[$selRoom]['code'] }} · {{ $invite->occupants }} orang</h2>
                        <dl class="space-y-2">
                            <div class="flex justify-between gap-3"><dt>Serah terima</dt><dd class="font-semibold">{{ \App\Support\Owner\Fmt::date($invite->handed_over_on) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt>Tagihan berikutnya</dt><dd class="font-semibold">{{ \App\Support\Owner\Fmt::date($invite->next_due_date) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt>Sewa per bulan</dt><dd class="font-semibold">{{ \App\Support\Owner\Fmt::rp($invite->rate) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt>Deposit diteruskan</dt><dd class="font-semibold">{{ \App\Support\Owner\Fmt::rp($invite->deposit_amount) }}</dd></div>
                            <div class="flex justify-between gap-3 border-t border-brand/20 pt-2"><dt>Pembayaran awal baru</dt><dd class="font-bold">Rp0</dd></div>
                        </dl>
                    </section>
                @else
                {{-- Langkah 1: Pilih Paket Sewa --}}
                <section class="space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-navy text-xs font-bold text-white">1</span>
                        <h2 class="text-base font-semibold text-navy">Pilih Jenis Sewa</h2>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach ($plans as $k => $pl)
                            <button type="button" @click="pick('{{ $k }}')" @disabled(! $pl['available'])
                                    :class="plan === '{{ $k }}' ? 'border-brand bg-brand-50/70 ring-2 ring-brand' : 'border-slate-200 bg-white hover:border-slate-300'"
                                    class="space-y-2 rounded-xl border p-4 text-left transition disabled:cursor-not-allowed disabled:opacity-50">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="flex items-center gap-2 font-semibold text-navy">
                                        <span class="flex h-4 w-4 items-center justify-center rounded-full border" :class="plan === '{{ $k }}' ? 'border-brand' : 'border-slate-300'">
                                            <span x-show="plan === '{{ $k }}'" class="h-2 w-2 rounded-full bg-brand"></span>
                                        </span>
                                        {{ $pl['label'] }}
                                    </span>
                                </div>
                                @if ($pl['available'])
                                    <div class="text-sm font-bold text-navy">
                                        Rp {{ number_format($pl['price'], 0, ',', '.') }}<span class="text-xs font-normal text-slate-500">/{{ $pl['mode'] === 'daily' ? 'malam' : 'bulan' }}</span>
                                    </div>
                                    @if ($pl['mode'] === 'monthly')
                                        <div class="border-t border-slate-200/80 pt-2 text-xs text-slate-600">
                                            <div>+ Deposit Rp {{ number_format($pl['deposit'], 0, ',', '.') }}</div>
                                            <div class="mt-0.5 font-semibold text-navy">Total awal: Rp {{ number_format($pl['total'], 0, ',', '.') }}</div>
                                        </div>
                                    @else
                                        <div class="border-t border-slate-200/80 pt-2 text-xs text-slate-600">
                                            <div>Maksimal 1 orang</div>
                                            <div class="mt-0.5 font-semibold text-navy">Total: tarif × malam</div>
                                        </div>
                                    @endif
                                @else
                                    <div class="text-xs text-slate-500">Belum tersedia</div>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    <div x-show="daily" x-cloak class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">
                        Sewa harian maksimal 1 orang. Ketentuan pembayaran sewa harian akan dikonfirmasi oleh pengelola.
                    </div>
                </section>

                {{-- Langkah 2: Pilih Kamar --}}
                <x-owner.card title="2. Pilih Kamar" note="Klik nomor kamar yang tersedia di bawah ini.">
                    <div class="space-y-4 p-4 sm:p-5">
                        <input type="hidden" name="room_id" :value="room">
                        @forelse ($floors as $f)
                            <div>
                                <div class="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ $f['name'] }}</div>
                                <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-5">
                                    @foreach ($f['rooms'] as $rm)
                                        <button type="button" @click="pickRoom({{ $rm['id'] }})" :disabled="!roomOk({{ $rm['id'] }})"
                                                :class="room == '{{ $rm['id'] }}' ? 'border-brand bg-brand-50 ring-2 ring-brand text-navy' : (roomOk({{ $rm['id'] }}) ? 'border-emerald-200 bg-emerald-50/40 text-navy hover:border-brand' : 'border-slate-200 bg-slate-50 text-slate-400')"
                                                class="rounded-xl border p-2.5 text-center transition disabled:cursor-not-allowed">
                                            <div class="text-sm font-bold">{{ $rm['code'] }}</div>
                                            <div class="mt-0.5 text-[11px] font-medium" x-text="roomLabel({{ $rm['id'] }})"></div>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Belum ada data kamar.</p>
                        @endforelse

                        <div x-show="r" x-cloak class="rounded-lg border border-brand/30 bg-brand-50/60 px-3.5 py-2.5 text-sm font-semibold text-navy" x-text="r ? 'Kamar terpilih: ' + r.code + ' (' + r.type + ') — ' + rp(rate()) + (daily ? ' / malam' : ' / bulan') : ''"></div>
                        <p class="text-xs text-slate-500">Kamar yang Anda inginkan penuh? <a href="{{ route('site.waitlist') }}" class="font-semibold text-brand-700 underline">Gabung daftar tunggu</a>.</p>
                    </div>
                </x-owner.card>

                @endif
                {{-- Langkah 3: Data Penghuni (1 Kolom Lurus) --}}
                <x-owner.card :title="$invite ? 'Data Diri Penghuni' : '3. Data Diri Penghuni'" note="Isi seluruh kolom di bawah ini sesuai KTP / kartu identitas.">
                    <div class="space-y-4 p-4 sm:p-5">
                        <div>
                            <label class="{{ $lbl }}" x-text="plan === 'two' ? 'Nama Lengkap Penghuni 1' : 'Nama Lengkap'"></label>
                            <input name="name" value="{{ old('name') }}" placeholder="Contoh: Budi Santoso" autocomplete="name" required class="{{ $in }}">
                        </div>

                        <template x-if="plan === 'two'">
                            <div>
                                <label class="{{ $lbl }}">Nama Lengkap Penghuni 2</label>
                                <input name="name_2" value="{{ old('name_2') }}" placeholder="Contoh: Andi Pratama" required class="{{ $in }}">
                            </div>
                        </template>

                        <template x-if="!daily">
                            <div class="space-y-4">
                                <div>
                                    <label class="{{ $lbl }}">Tempat Lahir</label>
                                    <input name="birth_place" value="{{ old('birth_place') }}" placeholder="Contoh: Batam" required class="{{ $in }}">
                                </div>
                                <div>
                                    <label class="{{ $lbl }}">Tanggal Lahir</label>
                                    <input type="date" name="birth_date" value="{{ old('birth_date') }}" required class="{{ $in }}">
                                </div>
                            </div>
                        </template>

                        <div>
                            <label class="{{ $lbl }}">Nomor KTP / Identitas (NIK / NIM / Paspor)</label>
                            <input name="id_number" value="{{ old('id_number') }}" placeholder="Masukkan nomor identitas" inputmode="text" required class="{{ $in }}">
                        </div>

                        <div>
                            <label class="{{ $lbl }}">Nomor Telepon / WhatsApp Aktif</label>
                            <input name="phone" value="{{ old('phone') }}" type="tel" inputmode="tel" placeholder="Contoh: 081234567890" required class="{{ $in }}">
                            <p class="mt-1 text-xs text-slate-500">Akun masuk dan kuitansi pembayaran akan dikirim ke nomor WhatsApp ini.</p>
                        </div>

                        <div>
                            <label class="{{ $lbl }}">Alamat Asal (Sesuai KTP)</label>
                            <textarea name="address" rows="2" placeholder="Masukkan alamat lengkap tempat tinggal asal" required class="{{ $in }}">{{ old('address') }}</textarea>
                        </div>

                        <template x-if="!daily">
                            <div class="space-y-4">
                                <div>
                                    <label class="{{ $lbl }}">Agama <span class="font-normal text-slate-400">(Opsional)</span></label>
                                    <input name="religion" value="{{ old('religion') }}" placeholder="Contoh: Islam / Kristen / Katolik / Hindu / Buddha" class="{{ $in }}">
                                </div>

                                <div>
                                    <span class="{{ $lbl }}">Pekerjaan / Status Saat Ini</span>
                                    <div class="mt-2 flex flex-wrap gap-3">
                                        @foreach (['Mahasiswa', 'Karyawan', 'Lainnya'] as $j)
                                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm font-medium text-slate-700 transition has-[:checked]:border-brand has-[:checked]:bg-brand-50 has-[:checked]:text-navy">
                                                <input type="radio" name="job_choice" value="{{ $j }}" x-model="job" class="accent-brand">
                                                <span>{{ $j }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <input x-show="job === 'Lainnya'" x-cloak name="job_other" value="{{ old('job_other') }}" placeholder="Sebutkan pekerjaan atau kegiatan Anda" :required="job === 'Lainnya'" class="{{ $in }} mt-2">
                                </div>

                                <div>
                                    <label class="{{ $lbl }}">Nama Kampus / Perusahaan / Instansi</label>
                                    <input name="institution" value="{{ old('institution') }}" placeholder="Contoh: Politeknik Negeri Batam / PT ..." required class="{{ $in }}">
                                </div>
                            </div>
                        </template>

                        {{-- Upload Foto KTP Penghuni 1 (Highlighted & Bahasa Indonesia) --}}
                        <div class="pt-1">
                            <span class="{{ $lbl }}" x-text="plan === 'two' ? 'Unggah Foto KTP / Identitas Penghuni 1 (Wajib)' : 'Unggah Foto KTP / Kartu Identitas (Wajib)'"></span>
                            <label class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-brand/60 bg-brand-50/40 p-5 text-center transition hover:border-brand hover:bg-brand-50/80">
                                <input
                                    type="file"
                                    name="id_doc"
                                    accept="image/jpeg,image/png,application/pdf"
                                    required
                                    class="sr-only"
                                    @change="file1Name = $event.target.files[0] ? $event.target.files[0].name : ''"
                                >
                                <div class="flex h-11 w-11 items-center justify-center rounded-full bg-brand/15 text-brand-700">
                                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                                    </svg>
                                </div>
                                <span class="mt-2.5 inline-flex items-center gap-1.5 rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white shadow-2xs">
                                    <span x-text="file1Name ? 'Ganti Foto / File' : 'Pilih Foto KTP / Identitas'"></span>
                                </span>
                                <span class="mt-2 text-xs font-medium" :class="file1Name ? 'text-emerald-700' : 'text-slate-600'" x-text="file1Name ? 'File terpilih: ' + file1Name : 'Belum ada file dipilih'"></span>
                                <span class="mt-1 text-[11px] text-slate-500">Format JPG, PNG, atau PDF (maksimal 5 MB). Disimpan aman dan hanya dapat dilihat oleh pengelola.</span>
                            </label>
                        </div>

                        {{-- Upload Foto KTP Penghuni 2 --}}
                        <template x-if="plan === 'two'">
                            <div class="pt-1">
                                <span class="{{ $lbl }}">Unggah Foto KTP / Identitas Penghuni 2 <span class="font-normal text-slate-400">(Opsional)</span></span>
                                <label class="mt-2 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/70 p-4 text-center transition hover:border-brand hover:bg-brand-50/40">
                                    <input
                                        type="file"
                                        name="id_doc_2"
                                        accept="image/jpeg,image/png,application/pdf"
                                        class="sr-only"
                                        @change="file2Name = $event.target.files[0] ? $event.target.files[0].name : ''"
                                    >
                                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-navy shadow-2xs">
                                        <span x-text="file2Name ? 'Ganti Foto / File' : 'Pilih Foto Identitas Penghuni 2'"></span>
                                    </span>
                                    <span class="mt-1.5 text-xs font-medium" :class="file2Name ? 'text-emerald-700' : 'text-slate-500'" x-text="file2Name ? 'File terpilih: ' + file2Name : 'Belum ada file dipilih'"></span>
                                </label>
                            </div>
                        </template>
                    </div>
                </x-owner.card>

                {{-- Langkah 4: Kontak Darurat (1 Kolom Lurus) --}}
                <x-owner.card :title="$invite ? 'Kontak Darurat' : '4. Kontak Darurat (Keluarga / Wali)'" note="Orang yang dapat dihubungi pengelola dalam keadaan mendesak.">
                    <div class="space-y-4 p-4 sm:p-5">
                        <div>
                            <label class="{{ $lbl }}">Nama Lengkap Kontak Darurat</label>
                            <input name="emergency_name" value="{{ old('emergency_name') }}" placeholder="Contoh: Ibu Siti Aminah" required class="{{ $in }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Hubungan dengan Penghuni</label>
                            <input name="emergency_relation" value="{{ old('emergency_relation') }}" placeholder="Contoh: Ibu Kandung / Ayah / Kakak" required class="{{ $in }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Nomor Telepon / WhatsApp Darurat</label>
                            <input name="emergency_phone" value="{{ old('emergency_phone') }}" type="tel" inputmode="tel" placeholder="Contoh: 0812xxxxxxxx" required class="{{ $in }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Alamat Kontak Darurat <span x-show="daily" class="font-normal text-slate-400">(Opsional)</span></label>
                            <input name="emergency_address" value="{{ old('emergency_address') }}" placeholder="Masukkan alamat tempat tinggal kontak darurat" :required="!daily" class="{{ $in }}">
                        </div>
                    </div>
                </x-owner.card>

                {{-- Langkah 5: Rencana Masuk & Pembayaran (1 Kolom Lurus) --}}
                <x-owner.card :title="$invite ? 'Metode Pembayaran Berikutnya' : '5. Jadwal Masuk & Metode Pembayaran'">
                    <div class="space-y-4 p-4 sm:p-5">
                        @if (!$invite)
                            <div>
                                <label class="{{ $lbl }}">Tanggal Mulai Masuk Kos</label>
                                <input type="date" name="start_date" x-model="start" required class="{{ $in }}">
                            </div>
                        @endif

                        <template x-if="daily">
                            <div>
                                <label class="{{ $lbl }}">Tanggal Keluar Kos</label>
                                <input type="date" name="end_date" x-model="end" required class="{{ $in }}">
                            </div>
                        </template>

                        <div>
                            <label class="{{ $lbl }}">Rencana Metode Pembayaran</label>
                            <select name="payment_method" class="{{ $in }}">
                                <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer Bank</option>
                                <option value="cash" @selected(old('payment_method') === 'cash')>Tunai (Cash)</option>
                            </select>
                        </div>

                        <p x-show="daily" x-cloak class="rounded-lg bg-slate-50 p-3 text-sm font-medium text-navy" x-text="nights > 0 ? 'Durasi menginap: ' + nights + ' malam × ' + rp(rate()) + ' = ' + rp(total) : 'Pilih tanggal masuk dan keluar untuk menghitung total biaya.'"></p>
                    </div>
                </x-owner.card>

                {{-- Langkah 6: Peraturan & Tanda Tangan --}}
                <x-owner.card :title="$invite ? 'Peraturan Kos & Persetujuan' : '6. Peraturan Kos & Pernyataan Persetujuan'">
                    <div class="space-y-4 p-4 sm:p-5 text-sm">
                        <div class="max-h-64 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/70 p-4 leading-relaxed text-slate-700">
                            <ol class="list-decimal space-y-2 pl-5">
                                <template x-for="r in rules[plan]" :key="r">
                                    <li x-text="r"></li>
                                </template>
                            </ol>
                            <p class="mt-3 border-t border-slate-200 pt-2.5 text-xs text-slate-500">Kontak keadaan darurat / pengaduan: {{ $emergency }}</p>
                        </div>

                        <p class="leading-relaxed text-slate-700">{{ $pledge }}</p>

                        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-brand/30 bg-brand-50/40 p-3.5 font-medium text-navy">
                            <input type="checkbox" name="consent" value="1" required class="mt-0.5 h-4 w-4 accent-brand">
                            <span>Saya telah membaca seluruh peraturan kos di atas dan menyetujuinya, termasuk menerima pengingat tagihan serta kuitansi resmi melalui WhatsApp.</span>
                        </label>

                        @if ($invite)
                            <label class="flex items-start gap-2 rounded-lg border border-brand/30 p-3">
                                <input type="checkbox" name="handover_consent" value="1" required class="mt-1 h-4 w-4 accent-brand">
                                <span>Saya menyetujui penerusan sewa dan deposit sesuai rincian pengalihan di atas, tanpa pembayaran awal baru.</span>
                            </label>
                        @endif
                        <div class="pt-1">
                            <x-signature-pad name="signature" label="Tanda Tangan Calon Penghuni (Goreskan di kotak bawah)" />
                            <p class="mt-1.5 text-xs text-slate-500">Batam, {{ now('Asia/Jakarta')->translatedFormat('j F Y') }}. Tanda tangan ini akan tersimpan pada dokumen pendaftaran Anda.</p>
                        </div>
                    </div>
                </x-owner.card>

                {{-- Bilah Kirim Bawah --}}
                <div class="sticky bottom-0 -mx-4 flex items-center justify-between gap-3 border-t border-slate-200 bg-white/95 px-4 py-3.5 backdrop-blur-xs sm:mx-0 sm:rounded-xl sm:border sm:shadow-sm">
                    <div>
                        @if ($invite)
                            <div class="text-xs font-medium text-slate-500">Pembayaran awal baru</div>
                            <div class="text-base font-bold text-navy">Rp0</div>
                        @else
                        <div class="text-xs font-medium text-slate-500" x-text="!room ? 'Pilih kamar terlebih dahulu' : (daily ? 'Perkiraan total biaya' : 'Total pembayaran awal')"></div>
                        <div class="text-base font-bold text-navy sm:text-lg" x-text="total ? rp(total) : '—'"></div>
                        @endif
                    </div>
                    <button :disabled="!room" class="rounded-lg bg-brand px-6 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-40">
                        {{ $invite ? 'Kirim Pendaftaran' : 'Kirim Pengajuan' }}
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-site.layout>