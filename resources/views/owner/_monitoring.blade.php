<section aria-label="Pantauan website dan WhatsApp" class="grid gap-3 lg:grid-cols-2">
    <x-owner.card title="Pengunjung website" note="Kunjungan ke halaman depan">
        @if ($visits === null)
            <p class="p-4 text-sm text-slate-600">Data kunjungan belum tersedia.</p>
        @else
            <div class="grid grid-cols-3 gap-2 p-4 text-sm">
                @foreach (['Hari ini' => 'today', '7 hari' => 'week', '30 hari' => 'month'] as $label => $key)
                    <div>
                        <p class="text-xs text-slate-500">{{ $label }}</p>
                        <p class="mt-1 text-xl font-semibold tabular-nums text-navy">{{ number_format($visits[$key], 0, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>
            <div class="space-y-2 border-t border-slate-100 px-4 py-3">
                @php $height = max(1, max(array_column($visits['daily'], 'visits'))); @endphp
                <div class="grid grid-cols-7 gap-2" aria-label="Kunjungan tujuh hari terakhir">
                    @foreach ($visits['daily'] as $day)
                        <div class="min-w-0 text-center text-xs">
                            <span class="font-semibold tabular-nums text-navy">{{ $day['visits'] }}</span>
                            <div class="mt-1 flex h-12 items-end justify-center rounded bg-slate-50">
                                <div class="w-3/4 rounded-t bg-brand" style="height: {{ (int) round($day['visits'] / $height * 100) }}%"></div>
                            </div>
                            <span class="text-slate-500">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500">Perkiraan kunjungan berdasarkan sesi browser.</p>
            </div>
        @endif
    </x-owner.card>
    <x-owner.card title="Pantauan WhatsApp" note="Pengiriman hari ini">
        <div class="space-y-3 p-4 text-sm">
            <p class="font-semibold {{ $waMonitoring['paused'] ? 'text-amber-800' : 'text-navy' }}">{{ $waMonitoring['status'] }}</p>
            <div class="grid grid-cols-2 gap-3">
                <div><p class="text-xs text-slate-500">Diterima bot</p><p class="mt-1 text-xl font-semibold text-emerald-700">{{ $waMonitoring['sent'] }}</p></div>
                <div><p class="text-xs text-slate-500">Perlu diperiksa</p><p class="mt-1 text-xl font-semibold {{ $waMonitoring['issues'] ? 'text-amber-800' : 'text-navy' }}">{{ $waMonitoring['issues'] }}</p></div>
            </div>
            <a href="{{ route('owner.whatsapp') }}" class="inline-flex rounded-lg border border-slate-200 px-3 py-2 font-semibold text-brand-700 hover:bg-slate-50">Lihat riwayat pengiriman →</a>
        </div>
    </x-owner.card>
</section>
