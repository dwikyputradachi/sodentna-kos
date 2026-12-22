@if ($rental && $first && $rental->status === 'reserved')
    <div class="rounded-xl bg-amber-50 p-4 text-sm text-amber-950">
        Pembayaran awal sebesar <strong>{{ \App\Support\Owner\Fmt::rp($first['total']) }}</strong> belum memiliki nomor tagihan.
        Tunggu tagihan dari pengelola sebelum melakukan transfer.
    </div>
@endif
