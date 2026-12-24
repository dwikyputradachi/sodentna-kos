@php use App\Support\Owner\Fmt; @endphp
<x-owner.layout title="Dokumen & Kuitansi" active="documents">
    <x-owner.header title="Dokumen & Kuitansi" subtitle="Simpan kuitansi, bukti transfer, dan rekap pembayaran bulanan." />

    @if (session('ok'))<p class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('ok') }}</p>@endif
    @if ($errors->any())<div role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    <section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('owner.documents') }}" class="flex flex-wrap items-end gap-2">
                <label class="block text-sm font-semibold text-navy">Bulan pembayaran
                    <input type="month" name="bulan" value="{{ $month['key'] }}" required class="mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                </label>
                <button class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-navy">Tampilkan</button>
            </form>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->role === \App\Models\User::OWNER)
                    <a href="{{ route('owner.documents.archive', ['bulan' => $month['key']]) }}" class="rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy">Unduh Arsip Bulanan (ZIP)</a>
                @endif
                <a href="{{ route('owner.documents.excel', ['bulan' => $month['key']]) }}" class="rounded-lg border border-brand px-4 py-2.5 text-sm font-semibold text-brand-700 hover:bg-brand-50">Unduh Rekap Excel</a>
            </div>
        </div>
        <p class="mt-3 text-xs text-slate-600">Unduhan mencakup seluruh bulan {{ $month['label'] }}, termasuk riwayat pembatalan. Arsip berisi kuitansi, bukti transfer yang tersimpan, dan rekap Excel. Simpan di folder keuangan pribadi.</p>
        <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">
            <div class="rounded-lg bg-slate-50 p-3">
                <p class="text-xs text-slate-600">Tunai</p>
                <p class="break-words text-base font-semibold text-navy">{{ Fmt::rp($cash) }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
                <p class="text-xs text-slate-600">Transfer</p>
                <p class="break-words text-base font-semibold text-navy">{{ Fmt::rp($transfer) }}</p>
            </div>
            <div class="col-span-2 rounded-lg bg-brand-50 p-3 sm:col-span-1">
                <p class="text-xs text-brand-700">Total {{ $count }} pembayaran sah</p>
                <p class="break-words text-base font-semibold text-navy">{{ Fmt::rp($cash + $transfer) }}</p>
            </div>
        </div>
    </section>

    <section class="space-y-3">
        <form method="GET" action="{{ route('owner.documents') }}" class="flex flex-wrap gap-2">
            <input type="hidden" name="bulan" value="{{ $month['key'] }}">
            <input type="search" name="q" value="{{ $q }}" maxlength="100" aria-label="Cari nomor kuitansi, nama, atau kamar" placeholder="Cari nama, kamar, nomor kuitansi" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm sm:w-80">
            <select name="metode" aria-label="Metode pembayaran" class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                <option value="">Semua metode</option>
                <option value="cash" @selected($method === 'cash')>Tunai</option>
                <option value="transfer" @selected($method === 'transfer')>Transfer</option>
            </select>
            <button class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold">Cari</button>
            @if ($q || $method)<a href="{{ route('owner.documents', ['bulan' => $month['key']]) }}" class="self-center text-sm font-semibold text-brand-700">Reset</a>@endif
        </form>
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="hidden grid-cols-[1.25fr_1fr_1.15fr_1.6fr] gap-4 bg-slate-50 px-4 py-3 text-sm font-medium text-slate-600 lg:grid">
                <span>Penghuni & kamar</span><span>Tanggal & metode</span><span>Pembayaran</span><span>Dokumen</span>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($payments as $payment)
                    @php $invoice = $payment->invoice; @endphp
                    <article class="grid gap-3 p-4 text-sm lg:grid-cols-[1.25fr_1fr_1.15fr_1.6fr] lg:gap-4">
                        <div class="min-w-0">
                            <p class="break-words font-semibold text-navy">{{ $invoice->rental->tenant->name }}</p>
                            <p class="mt-1 text-slate-600">Kamar {{ $invoice->rental->room->code }} · {{ $invoice->periodLabel() }}</p>
                        </div>
                        <div class="text-slate-600">
                            <p>{{ Fmt::date($payment->paid_on) }}</p><p>{{ $payment->methodLabel() }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="font-semibold text-navy {{ $payment->voided_at ? 'line-through' : '' }}">{{ Fmt::rp($payment->amount) }}</p>
                            <p class="break-all text-xs text-slate-600">{{ $payment->receipt?->number ?? 'Kuitansi tidak tersedia' }}</p>
                            @if ($payment->voided_at)
                                <p class="mt-1 text-xs font-semibold text-red-700">Dibatalkan · {{ Fmt::date($payment->voided_at->copy()->timezone('Asia/Jakarta')) }}</p>
                                <p class="break-words text-xs text-slate-600">{{ $payment->void_reason }}</p>
                            @endif
                        </div>
                        <div class="min-w-0 space-y-2">
                            @if ($payment->receipt)
                                <a href="{{ route('receipt.pdf', $payment->receipt->token) }}" class="inline-flex rounded-lg bg-brand-700 px-3 py-2 text-xs font-semibold text-white">Unduh Kuitansi PDF</a>
                                <a href="{{ $payment->receipt->url() }}" target="_blank" rel="noopener noreferrer" class="inline-flex px-2 py-2 text-xs font-semibold text-brand-700">Lihat</a>
                            @endif
                            @if ($payment->proof && \Illuminate\Support\Facades\Storage::disk('local')->exists($payment->proof->path))
                                <div class="flex flex-wrap items-center gap-3">
                                    <a href="{{ route('transfer.show', $payment->proof) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-brand-700">Lihat bukti transfer</a>
                                    <a href="{{ route('transfer.show', [$payment->proof, 'unduh' => 1]) }}" class="text-xs font-semibold text-brand-700">Unduh bukti</a>
                                </div>
                            @elseif ($payment->method === 'transfer')
                                <p class="text-xs text-slate-500">{{ \App\Support\Finance\MonthlyDocuments::proofStatus($payment) }}.</p>
                            @endif
                            @if ($payment->receipt && ! $payment->voided_at)
                                @include('owner._receipt-note-form', ['payment' => $payment])
                                <form method="POST" action="{{ route('owner.billing.send', [$invoice, 'receipt']) }}" target="_blank">@csrf
                                    <button class="text-xs font-semibold text-brand-700 hover:underline">Kirim via WhatsApp</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="p-6 text-center text-sm text-slate-600">Belum ada kuitansi untuk pencarian atau bulan ini.</p>
                @endforelse
            </div>
            @if ($payments->hasPages())<div class="border-t border-slate-100 p-3">{{ $payments->links() }}</div>@endif
        </div>
    </section>
</x-owner.layout>
