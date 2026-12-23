@props(['c'])
@if ($c)
    @php $botSent = $c['bot_sent'] ?? null; @endphp
    <div class="space-y-3 rounded-xl border {{ $botSent === true ? 'border-emerald-200 bg-emerald-50/70' : 'border-amber-300 bg-amber-50/80' }} p-5 text-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="font-semibold {{ $botSent === true ? 'text-emerald-900' : 'text-amber-900' }}">
                {{ $c['reset'] ? 'Kata sandi baru dibuat' : 'Akun penghuni dibuat' }} — hanya tampil sekali
            </div>

            @if ($botSent === true)
                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                    ✓ Terkirim otomatis via Bot WA
                </span>
            @elseif ($botSent === false)
                <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700">
                    Belum pasti terkirim — periksa WhatsApp sebelum kirim manual
                </span>
            @endif
        </div>

        <p class="text-xs leading-relaxed {{ $botSent === true ? 'text-emerald-800' : 'text-amber-900' }}">
            {{ $botSent === true
                ? 'Detail masuk portal sudah otomatis dikirim ke WhatsApp penghuni. Anda tetap dapat menyalin atau mengirim ulang secara manual bila perlu.'
                : 'Salin atau kirim sekarang. Setelah halaman ini ditutup kata sandi tidak bisa dilihat lagi, tetapi bisa dibuat ulang kapan saja.' }}
        </p>

        <dl class="grid grid-cols-3 items-center gap-2.5 rounded-lg border border-slate-200/80 bg-white p-3.5">
            <dt class="text-xs font-medium text-slate-500">Nama pengguna</dt>
            <dd class="col-span-2 flex items-center gap-2 font-mono text-sm font-semibold text-navy">
                <span>{{ $c['username'] }}</span>
                <x-copy :text="$c['username']" />
            </dd>

            <dt class="text-xs font-medium text-slate-500">Kata sandi</dt>
            <dd class="col-span-2 flex items-center gap-2">
                <code class="rounded-md bg-slate-100 px-2.5 py-1 font-mono text-sm font-bold tracking-wider text-navy">{{ $c['password'] }}</code>
                <x-copy :text="$c['password']" />
            </dd>
        </dl>

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <a href="{{ $c['wa'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-lg bg-brand px-3.5 py-2 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                {{ $botSent === true ? 'Kirim Ulang Manual via WhatsApp' : 'Kirim via WhatsApp' }}
            </a>
            <span class="text-xs text-slate-500">Penghuni bisa mengganti kata sandi sendiri di menu Profil.</span>
        </div>
    </div>
@endif