@props(['c'])
@if ($c)
    <div class="space-y-2 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm">
        <div class="font-semibold text-amber-800">{{ $c['reset'] ? 'Kata sandi baru dibuat' : 'Akun penghuni dibuat' }} — hanya tampil sekali</div>
        <p class="text-amber-900">Salin atau kirim sekarang. Setelah halaman ini ditutup kata sandi tidak bisa dilihat lagi, tetapi bisa dibuat ulang kapan saja.</p>
        <dl class="grid grid-cols-3 items-center gap-2 rounded-md bg-white p-3">
            <dt class="text-slate-500">Nama pengguna</dt><dd class="col-span-2 flex items-center gap-2 font-medium">{{ $c['username'] }} <x-copy :text="$c['username']" /></dd>
            <dt class="text-slate-500">Kata sandi</dt><dd class="col-span-2 flex items-center gap-2"><code class="rounded bg-slate-100 px-2 py-1 text-base font-semibold tracking-wide">{{ $c['password'] }}</code> <x-copy :text="$c['password']" /></dd>
        </dl>
        <a href="{{ $c['wa'] }}" target="_blank" rel="noopener" class="inline-block rounded-md bg-brand px-3 py-2 font-medium text-white hover:bg-brand-700">Kirim via WhatsApp</a>
        <span class="ml-1 text-xs text-slate-500">Penghuni bisa mengganti kata sandi sendiri di menu Profil.</span>
    </div>
@endif
