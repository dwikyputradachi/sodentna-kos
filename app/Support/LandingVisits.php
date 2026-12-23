<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

final class LandingVisits
{
    public static function summary(int $pid): ?array
    {
        try {
            $today = now()->timezone('Asia/Jakarta')->startOfDay();
            $daily = DB::table('landing_visit_daily')->where('property_id', $pid)
                ->whereBetween('visited_on', [$today->copy()->subDays(29)->toDateString(), $today->toDateString()])
                ->pluck('visits', 'visited_on');
            $week = [];
            foreach (range(6, 0) as $offset) {
                $day = $today->copy()->subDays($offset);
                $week[] = ['label' => $day->format('d/m'), 'visits' => (int) ($daily[$day->toDateString()] ?? 0)];
            }

            return ['today' => $week[6]['visits'], 'week' => array_sum(array_column($week, 'visits')), 'month' => (int) $daily->sum(), 'daily' => $week];
        } catch (Throwable) {
            return null; // analytics must never break the owner dashboard
        }
    }
}
