@php
    $line = fn ($label, $value) => '<div class="flex items-baseline gap-2 py-[3px]"><div class="w-56 shrink-0">' . e($label) . '</div><div class="shrink-0">:</div><div class="grow border-b border-dotted border-black/80 pb-[1px] leading-snug">' . ($value !== null && $value !== '' ? e($value) : '&nbsp;') . '</div></div>';
    $box = fn ($on) => '<span class="inline-block w-4 text-[14px] leading-none">' . ($on ? '☒' : '☐') . '</span>';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Formulir {{ $f['names'][0] ?? '' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 20mm;
        }
        body {
            font-family: 'Times New Roman', Georgia, serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        @media print {
            .no-print { display: none !important; }
            .sheet {
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: none !important;
                min-height: auto !important;
            }
        }
    </style>
</head>
<body class="bg-slate-200/80 py-6 px-4 text-[13.5px] leading-[1.45] text-black antialiased print:bg-white print:p-0">

    {{-- Toolbar Preview (Hilang saat Print) --}}
    <div class="no-print mx-auto mb-4 flex max-w-[210mm] flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm shadow-2xs" style="font-family: system-ui, -apple-system, sans-serif">
        <span class="text-xs text-slate-600 sm:text-sm">
            {{ $f['blank'] ? 'Formulir terisi dari data penghuni. Cetak lalu minta tanda tangan langsung.' : 'Formulir bertanda tangan digital (3 halaman A4).' }}
        </span>
        <a href="{{ request()->fullUrlWithQuery(['unduh' => 1]) }}" class="shrink-0 rounded-md bg-teal-700 px-4 py-2 text-xs font-semibold text-white">Unduh PDF</a>
        <button type="button" onclick="window.print()" class="shrink-0 rounded-md bg-teal-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-800 sm:text-sm">
            Cetak
        </button>
    </div>

    {{-- HALAMAN 1: KOP + BAGIAN A, B, C --}}
    <article class="sheet mx-auto mb-6 min-h-[297mm] max-w-[210mm] bg-white px-[20mm] py-[18mm] shadow-md print:mb-0">
        <header class="mb-6 border-b-2 border-black pb-3 text-center">
            <h1 class="text-[16px] font-bold leading-snug tracking-wide uppercase">
                FORMULIR<br>
                DATA PENGHUNI &amp; PERATURAN<br>
                {{ strtoupper($f['property']) }}
            </h1>
            <p class="mt-1 text-[12px]">Alamat: {{ $f['address'] }}</p>
        </header>

        {{-- A. DATA PRIBADI PENGHUNI --}}
        <section class="mb-5">
            <h2 class="mb-1.5 text-[13.5px] font-bold uppercase">A. DATA PRIBADI PENGHUNI</h2>
            @if (count($f['names']) > 1)
                {!! $line('Nama Lengkap 1', $f['names'][0]) !!}
                {!! $line('Nama Lengkap 2', $f['names'][1]) !!}
            @else
                {!! $line('Nama Lengkap', $f['names'][0] ?? '') !!}
            @endif
            {!! $line('Tempat / Tanggal Lahir', trim(($f['birthPlace'] ?? '') . ($f['birthDate'] ? ', ' . $f['birthDate'] : ''), ', ')) !!}
            {!! $line('Alamat Asal', $f['originAddress']) !!}
            {!! $line('No. KTP / Identitas', $f['idNumber']) !!}
            {!! $line('No. Telepon / WhatsApp', $f['phone']) !!}
            {!! $line('Agama', $f['religion']) !!}

            <div class="flex items-baseline gap-2 py-[3px]">
                <div class="w-56 shrink-0">Pekerjaan / Status</div>
                <div class="shrink-0">:</div>
                <div class="flex grow flex-wrap items-baseline gap-x-6 gap-y-1">
                    <span class="inline-flex items-center gap-1">{!! $box($f['job']['mahasiswa']) !!} Mahasiswa</span>
                    <span class="inline-flex items-center gap-1">{!! $box($f['job']['karyawan']) !!} Karyawan</span>
                    <span class="inline-flex grow items-baseline gap-1">
                        {!! $box($f['job']['otherChecked']) !!} Lainnya:
                        <span class="min-w-[130px] grow border-b border-dotted border-black/80 pb-[1px]">{{ $f['job']['other'] }}&nbsp;</span>
                    </span>
                </div>
            </div>

            {!! $line('Nama Instansi / Kampus / Perusahaan', $f['institution']) !!}
        </section>

        {{-- B. DATA KONTAK DARURAT --}}
        <section class="mb-5">
            <h2 class="mb-1.5 text-[13.5px] font-bold uppercase">B. DATA KONTAK DARURAT</h2>
            {!! $line('Nama Kontak Darurat', $f['emergency']['name']) !!}
            {!! $line('Hubungan', $f['emergency']['relation']) !!}
            {!! $line('No. Telepon Darurat', $f['emergency']['phone']) !!}
            {!! $line('Alamat Kontak Darurat', $f['emergency']['address']) !!}
        </section>

        {{-- C. DATA KAMAR, SEWA & DEPOSIT --}}
        <section>
            <h2 class="mb-1.5 text-[13.5px] font-bold uppercase">C. DATA KAMAR, SEWA &amp; DEPOSIT</h2>
            {!! $line('Nomor Kamar', $f['room']) !!}
            {!! $line($f['end'] ? 'Tanggal Masuk – Keluar' : 'Tanggal Masuk', $f['end'] ? $f['start'] . ' – ' . $f['end'] : $f['start']) !!}
            {!! $line($f['mode'] === 'daily' ? 'Biaya Sewa Harian' : 'Biaya Sewa Bulanan', $f['rate']) !!}
            {!! $line('Deposit', $f['deposit']) !!}

            <div class="flex items-baseline gap-2 py-[3px]">
                <div class="w-56 shrink-0">Metode Pembayaran</div>
                <div class="shrink-0">:</div>
                <div class="flex grow items-baseline gap-8">
                    <span class="inline-flex items-center gap-1">{!! $box($f['payment'] === 'cash') !!} Tunai</span>
                    <span class="inline-flex items-center gap-1">{!! $box($f['payment'] === 'transfer') !!} Transfer</span>
                </div>
            </div>
        </section>
    </article>

    {{-- HALAMAN 2: BAGIAN D (PERATURAN) --}}
    <article class="sheet mx-auto mb-6 min-h-[297mm] max-w-[210mm] bg-white px-[20mm] py-[18mm] shadow-md print:mb-0 print:break-before-page">
        <section>
            <h2 class="mb-3 text-[13.5px] font-bold uppercase">D. PERATURAN KOS-KOSAN (BEBAS / CAMPUR)</h2>
            <ol class="list-decimal space-y-1.5 pl-5 text-justify text-[13px] leading-[1.45]">
                @foreach ($f['rules'] as $rule)
                    <li class="pl-1">{{ $rule }}</li>
                @endforeach
            </ol>

            <div class="mt-5 text-[13px]">
                <div>Keadaan darurat / pengaduan:</div>
                <div class="mt-0.5 font-bold">{{ $f['emergencyPhone'] }}</div>
            </div>
        </section>
    </article>

    {{-- HALAMAN 3: BAGIAN E (PERNYATAAN & TANDA TANGAN) --}}
    <article class="sheet mx-auto flex min-h-[297mm] max-w-[210mm] flex-col justify-between bg-white px-[20mm] py-[18mm] shadow-md print:break-before-page">
        <section>
            <h2 class="mb-3 text-[13.5px] font-bold uppercase">E. PERNYATAAN PENGHUNI</h2>
            <p class="text-justify leading-[1.6]">{{ $f['pledge'] }}</p>

            <p class="mt-8 text-right">
                {{ $f['city'] }}, {{ $f['date'] ?: '........................................' }}
            </p>

            <div class="mt-6 grid grid-cols-2 gap-12 text-center">
                <div>
                    <div>Tanda Tangan Penghuni</div>
                    <div class="mx-auto my-2 flex h-24 items-center justify-center">
                        @if ($f['signature'])
                            <img src="{{ $f['signature'] }}" alt="Tanda tangan penghuni" class="max-h-24 object-contain">
                        @endif
                    </div>
                    <div>
                        (<span class="inline-block min-w-[185px] border-b border-dotted border-black/80 pb-[1px]">{{ $f['names'][0] ?? '' }}&nbsp;</span>)
                    </div>
                </div>

                <div>
                    <div>Tanda Tangan Pemilik</div>
                    <div class="mx-auto my-2 flex h-24 items-center justify-center">
                        @if ($f['ownerSignature'])
                            <img src="{{ $f['ownerSignature'] }}" alt="Tanda tangan pemilik" class="max-h-24 object-contain">
                        @endif
                    </div>
                    <div class="font-bold">({{ $f['ownerName'] }})</div>
                </div>
            </div>
        </section>

        @if ($f['consent'])
            <footer class="mt-10 border-t border-slate-300 pt-2 text-[10px] text-slate-600" style="font-family: system-ui, sans-serif">
                Formulir ini disetujui dan ditandatangani secara digital oleh penghuni pada {{ $f['consent'] }}. Kode pengajuan {{ $f['code'] }}.
            </footer>
        @endif
    </article>

@if (!empty($f['handover']))
    <article class="sheet mx-auto mb-6 min-h-[297mm] max-w-[210mm] bg-white px-[20mm] py-[18mm] shadow-md print:mb-0 print:break-before-page">
        <h1 class="mb-4 text-center text-lg font-bold">PERNYATAAN PENGALIHAN SEWA</h1>
        @include('owner._handover-statement')
    </article>
@endif
</body>
</html>