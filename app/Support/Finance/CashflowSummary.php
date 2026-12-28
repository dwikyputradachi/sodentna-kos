<?php

namespace App\Support\Finance;

use App\Support\Owner\Fmt;
use Carbon\Carbon;

class CashflowSummary
{
    /** Cash only: purchasing stock is counted via its expense, not again when used. */
    public static function outgoing(array $statement): array
    {
        $rows = $statement['entries']->reject(fn ($entry) => $entry['void'])
            ->where('kind', 'expense')->groupBy('category')
            ->map(fn ($group) => (int) $group->sum('out'))->sortDesc()->all();

        if (isset($rows['Perlengkapan'])) {
            $rows['Logistik / perlengkapan'] = ($rows['Logistik / perlengkapan'] ?? 0) + $rows['Perlengkapan'];
            unset($rows['Perlengkapan']);
        }

        if ($statement['totals']['refund'] > 0) {
            $rows['Pengembalian deposit'] = ($rows['Pengembalian deposit'] ?? 0) + $statement['totals']['refund'];
        }

        return $rows;
    }

    /** Historical opening balances are not known before a user-configured baseline. */
    public static function coverage(array $period, ?string $openingDate): array
    {
        if (! $openingDate) {
            return ['balanceAvailable' => true, 'coverageNote' => null];
        }

        $start = Carbon::parse($openingDate, 'Asia/Jakarta')->startOfDay();
        $label = Fmt::date($start);

        if ($period['to']->lt($start)) {
            return ['balanceAvailable' => false, 'coverageNote' => 'Saldo belum tersedia untuk periode sebelum '.$label.' (tanggal saldo awal).'];
        }

        return ['balanceAvailable' => true, 'coverageNote' => $period['from']->lt($start)
            ? 'Perhitungan dimulai dari saldo awal pada '.$label.'. Transaksi sebelumnya tidak dihitung ulang.' : null];
    }
}
