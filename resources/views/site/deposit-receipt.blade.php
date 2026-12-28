@php use App\Support\Owner\Fmt; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Kuitansi {{ $s->number }}</title>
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
            <header class="border-b border-slate-200 pb-5 text-center">
                <img src="{{ asset('images/logo-mono-black.png') }}" alt="{{ $property->name }}" class="mx-auto mb-2.5 h-8 w-auto object-contain">
                <div class="text-xs text-slate-500">{{ $property->address }}</div>

                <div class="mt-4 inline-block rounded-md bg-slate-100 px-3 py-1 text-xs font-bold tracking-wider text-slate-900 uppercase print:bg-transparent print:p-0 print:text-sm">
                    KUITANSI PENGEMBALIAN DEPOSIT
                </div>
                <div class="mt-1 font-mono text-xs text-slate-500">Nomor {{ $s->number }}</div>
            </header>

            <dl class="grid grid-cols-3 gap-x-4 gap-y-2.5 py-5 text-sm">
                <dt class="text-slate-500">Dibayarkan kepada</dt>
                <dd class="col-span-2 font-semibold text-slate-900">
                    {{ $rental->tenant->name }}{{ $rental->co_occupant_name ? ' & ' . $rental->co_occupant_name : '' }}
                </dd>

                <dt class="text-slate-500">Kamar</dt>
                <dd class="col-span-2 text-slate-900">{{ $rental->room->code }}</dd>

                <dt class="text-slate-500">Masa sewa</dt>
                <dd class="col-span-2 text-slate-900">{{ Fmt::date($rental->start_date) }} – {{ Fmt::date($rental->end_date) }}</dd>

                @if ($s->method)
                    <dt class="text-slate-500">Metode</dt>
                    <dd class="col-span-2 text-slate-900">{{ $s->method === 'cash' ? 'Tunai' : 'Transfer' }}</dd>
                @endif

                <dt class="text-slate-500">Tanggal</dt>
                <dd class="col-span-2 text-slate-900">{{ Fmt::date($s->settled_on) }}</dd>
            </dl>

            <table class="w-full border-t border-slate-200 text-sm">
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <td class="py-3 text-slate-700">Deposit diterima</td>
                        <td class="py-3 text-right font-medium text-slate-900 tabular-nums">{{ Fmt::rp($s->deposit_amount) }}</td>
                    </tr>

                    @foreach ($damages as $dm)
                        <tr class="text-slate-600">
                            <td class="py-2.5 pl-3">Kerusakan: {{ $dm->description }}</td>
                            <td class="py-2.5 text-right text-red-600 tabular-nums">{{ Fmt::rp($dm->cost) }}</td>
                        </tr>
                    @endforeach

                    <tr><td class="py-2.5">Total potongan deposit</td><td class="py-2.5 text-right text-red-600">-{{ Fmt::rp($s->deducted) }}</td></tr>
                    @if ($s->adjustment_note)<tr><td colspan="2" class="py-2.5">Penyesuaian: {{ $s->adjustment_note }}</td></tr>@endif
                    @if ($s->shortfall > 0)
                        <tr>
                            <td class="py-2.5 pl-3 text-xs text-slate-500" colspan="2">
                                Biaya kerusakan melebihi deposit sebesar {{ Fmt::rp($s->shortfall) }}; biaya di luar deposit dicatat terpisah.
                            </td>
                        </tr>
                    @endif

                    <tr class="border-t-2 border-slate-200 font-bold">
                        <td class="py-3.5 text-slate-900 uppercase">DEPOSIT DIKEMBALIKAN</td>
                        <td class="py-3.5 text-right text-base text-navy tabular-nums">{{ Fmt::rp($s->refund) }}</td>
                    </tr>
                </tbody>
            </table>

            {{-- Footer & Tanda Tangan Pemilik --}}
            <footer class="mt-8 flex justify-end text-center text-xs text-slate-500">
                <div class="w-52">
                    <div>{{ Fmt::date($s->settled_on) }}</div>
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

        <a href="{{ route('receipt.deposit.pdf', $s->token) }}" class="no-print block w-full rounded-lg bg-brand px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-brand-700">Unduh PDF</a>
        <button type="button" onclick="window.print()" class="no-print w-full rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
            Cetak
        </button>
    </div>
</body>
</html>