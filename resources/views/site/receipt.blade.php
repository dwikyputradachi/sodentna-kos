@php use App\Support\Owner\Fmt; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Kuitansi {{ $r->number }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: { DEFAULT: '#12294a' },
                        brand: { DEFAULT: '#0f9d94', 700: '#0b7a73' }
                    },
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        @page { size: A4 portrait; margin: 16mm; }
        @media print {
            body { background: #fff !important; padding: 0 !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-100/80 p-4 font-sans text-slate-800 antialiased">
    <div class="mx-auto max-w-xl space-y-4">
        <article class="rounded-xl border border-slate-200 bg-white px-7 py-8 shadow-2xs print:rounded-none print:border-0 print:p-0 print:shadow-none">
            @if ($voided)
                <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-center text-xs font-bold tracking-wide text-red-700 uppercase">
                    KUITANSI INI TELAH DIBATALKAN
                </div>
            @endif

            {{-- Header Kuitansi --}}
            <header class="border-b border-slate-200 pb-5 text-center">
                <img src="{{ asset('images/logo-mono-black.png') }}" alt="{{ $property->name }}" class="mx-auto mb-2.5 h-8 w-auto object-contain">
                <div class="text-xs text-slate-500">{{ $property->address }}</div>

                <div class="mt-4 inline-block rounded-md bg-slate-100 px-3 py-1 text-xs font-bold tracking-wider text-slate-900 uppercase print:bg-transparent print:p-0 print:text-sm">
                    KUITANSI PEMBAYARAN
                </div>
                <div class="mt-1 font-mono text-xs text-slate-500">Nomor {{ $r->number }}</div>
            </header>

            {{-- Detail Pembayar & Kamar --}}
            <dl class="grid grid-cols-3 gap-x-4 gap-y-2.5 py-5 text-sm">
                <dt class="text-slate-500">Telah terima dari</dt>
                <dd class="col-span-2 font-semibold text-slate-900">
                    {{ $i->rental->tenant->name }}{{ $i->rental->co_occupant_name ? ' & ' . $i->rental->co_occupant_name : '' }}
                </dd>

                <dt class="text-slate-500">Kamar</dt>
                <dd class="col-span-2 text-slate-900">{{ $i->rental->room->code }}</dd>

                <dt class="text-slate-500">Untuk pembayaran</dt>
                <dd class="col-span-2 text-slate-900">Sewa kamar — {{ $i->periodLabel() }}</dd>

                <dt class="text-slate-500">Metode</dt>
                <dd class="col-span-2 text-slate-900">{{ $p->methodLabel() }}</dd>

                <dt class="text-slate-500">Tanggal bayar</dt>
                <dd class="col-span-2 text-slate-900">{{ Fmt::date($p->paid_on) }}</dd>
            </dl>

            {{-- Rincian Nominal Pembayaran --}}
            <table class="w-full border-t border-slate-200 text-sm">
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <td class="py-3 text-slate-700">Sewa kamar</td>
                        <td class="py-3 text-right font-medium text-slate-900 tabular-nums">{{ Fmt::rp($p->rent_amount) }}</td>
                    </tr>

                    @if ($p->deposit_amount > 0)
                        <tr>
                            <td class="py-3 text-slate-700">Deposit (dana titipan)</td>
                            <td class="py-3 text-right font-medium text-slate-900 tabular-nums">{{ Fmt::rp($p->deposit_amount) }}</td>
                        </tr>
                    @endif

                    <tr class="border-t-2 border-slate-200 font-bold">
                        <td class="py-3.5 text-slate-900 uppercase">TOTAL</td>
                        <td class="py-3.5 text-right text-base text-navy tabular-nums">{{ Fmt::rp($p->amount) }}</td>
                    </tr>
                </tbody>
            </table>

            {{-- Footer & Tanda Tangan Pemilik --}}
            <footer class="mt-8 flex justify-end text-center text-xs text-slate-500">
                <div class="w-52">
                    <div>{{ Fmt::date($r->issued_on) }}</div>
                    <div class="my-2 flex h-16 items-center justify-center">
                        @if (!empty($ownerSignature))
                            <img src="{{ $ownerSignature }}" alt="Tanda tangan pengelola" class="max-h-16 object-contain">
                        @endif
                    </div>
                    <div class="font-semibold text-slate-800">{{ $ownerName }}</div>
                    <div class="text-[11px] text-slate-400">Pengelola {{ $property->name }}</div>
                </div>
            </footer>
        </article>

        <a href="{{ route('receipt.pdf', $r->token) }}" class="no-print block w-full rounded-lg bg-brand px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-brand-700">Unduh PDF</a>
        <button type="button" onclick="window.print()" class="no-print w-full rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
            Cetak
        </button>
    </div>
</body>
</html>