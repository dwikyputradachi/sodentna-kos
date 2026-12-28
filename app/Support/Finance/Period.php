<?php

namespace App\Support\Finance;

use App\Support\BillingSchedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Cashflow dates are inclusive, based on WIB. Old month/year links remain supported. */
class Period
{
    public static function resolve(Request $r): array
    {
        $tz = BillingSchedule::TZ;
        $today = Carbon::today($tz);
        $query = $r->query();
        $year = $query['tahun'] ?? null;
        $month = $query['bulan'] ?? null;

        if ($r->query->has('dari') || $r->query->has('sampai')) {
            $validator = Validator::make($query, [
                'dari' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
                'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari', 'before_or_equal:2100-12-31'],
            ], [
                'dari.required' => 'Pilih tanggal mulai.',
                'sampai.required' => 'Pilih tanggal akhir.',
                'dari.date_format' => 'Tanggal mulai tidak valid.',
                'sampai.date_format' => 'Tanggal akhir tidak valid.',
                'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
                'dari.after_or_equal' => 'Tanggal mulai paling awal 1 Januari 2000.',
                'dari.before_or_equal' => 'Tanggal mulai paling akhir 31 Desember 2100.',
                'sampai.before_or_equal' => 'Tanggal akhir paling akhir 31 Desember 2100.',
            ]);
            if ($validator->fails()) {
                // Redirect to the clean page, never back to an invalid export URL.
                throw (new ValidationException($validator))->redirectTo(route($r->routeIs('owner.finance') ? 'owner.finance' : 'owner.reports'));
            }
            $data = $validator->validated();
            $from = Carbon::createFromFormat('!Y-m-d', $data['dari'], $tz);
            $to = Carbon::createFromFormat('!Y-m-d', $data['sampai'], $tz);
        } elseif (is_scalar($year) && preg_match('/^\d{4}$/D', (string) $year)
            && (int) $year >= 2000 && (int) $year <= 2100) {
            $from = Carbon::create((int) $year, 1, 1, 0, 0, 0, $tz);
            $to = $from->copy()->endOfYear()->startOfDay();
        } elseif (is_string($month) && preg_match('/^(20\d{2}|2100)-(0[1-9]|1[0-2])$/D', $month)) {
            $from = Carbon::createFromFormat('!Y-m', $month, $tz);
            $to = $from->copy()->endOfMonth()->startOfDay();
        } else {
            $from = $today->copy()->startOfMonth();
            $to = $today;
        }

        return [
            'from' => $from, 'to' => $to,
            'label' => $from->format('d/m/Y').' – '.$to->format('d/m/Y'),
            'key' => $from->toDateString().'_sampai_'.$to->toDateString(),
            'query' => ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()],
        ];
    }
}
