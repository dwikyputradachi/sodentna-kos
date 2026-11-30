<?php

namespace App\Support\Kos;

/** Amount in Indonesian words, e.g. 500000 -> "lima ratus ribu rupiah". */
class Terbilang
{
    private const S = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    public static function number(int $n): string
    {
        return match (true) {
            $n < 12 => self::S[$n],
            $n < 20 => self::number($n - 10) . ' belas',
            $n < 100 => self::number(intdiv($n, 10)) . ' puluh' . ($n % 10 ? ' ' . self::number($n % 10) : ''),
            $n < 200 => 'seratus' . ($n - 100 ? ' ' . self::number($n - 100) : ''),
            $n < 1000 => self::number(intdiv($n, 100)) . ' ratus' . ($n % 100 ? ' ' . self::number($n % 100) : ''),
            $n < 2000 => 'seribu' . ($n - 1000 ? ' ' . self::number($n - 1000) : ''),
            $n < 1000000 => self::number(intdiv($n, 1000)) . ' ribu' . ($n % 1000 ? ' ' . self::number($n % 1000) : ''),
            $n < 1000000000 => self::number(intdiv($n, 1000000)) . ' juta' . ($n % 1000000 ? ' ' . self::number($n % 1000000) : ''),
            default => self::number(intdiv($n, 1000000000)) . ' miliar' . ($n % 1000000000 ? ' ' . self::number($n % 1000000000) : ''),
        };
    }

    public static function rupiah(int $n): string
    {
        return $n <= 0 ? 'nol rupiah' : self::number($n) . ' rupiah';
    }

    /** "Rp500.000 (lima ratus ribu rupiah)" as printed on the owner's form. */
    public static function money(int $n): string
    {
        return 'Rp' . number_format($n, 0, ',', '.') . ' (' . self::rupiah($n) . ')';
    }
}
