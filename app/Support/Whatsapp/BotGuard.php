<?php

namespace App\Support\Whatsapp;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/** A single persistent gate for every request to the shared bot, across workers and properties. */
final class BotGuard
{
    private static function now(): int
    {
        return now()->timestamp;
    }

    private static function allowed(object $row, int $now): bool
    {
        if ($row->paused_until > $now || $row->available_at > $now) {
            return false;
        }

        $attempts = DB::table('whatsapp_api_attempts');
        return (clone $attempts)->where('attempted_at', '>', $now - 3600)->count() < (int) config('whatsapp.guard.per_hour', 10)
            && $attempts->where('attempted_at', '>', $now - 86400)->count() < (int) config('whatsapp.guard.per_day', 60);
    }

    public static function paused(): bool
    {
        try {
            $row = DB::table('whatsapp_bot_guard')->find(1);
            return ! $row || $row->paused_until > self::now() || Cache::has('sodentna:wa:rate-limited');
        } catch (Throwable) {
            return true; // missing migration or unavailable DB: never send unguarded
        }
    }

    public static function ready(): bool
    {
        try {
            $row = DB::table('whatsapp_bot_guard')->find(1);
            return $row && ! Cache::has('sodentna:wa:rate-limited') && self::allowed($row, self::now());
        } catch (Throwable) {
            return false;
        }
    }

    public static function reserve(): ?int
    {
        try {
            return DB::transaction(function () {
                // InnoDB locks the same existing row for every caller, BEFORE inspecting the budget.
                $row = DB::table('whatsapp_bot_guard')->lockForUpdate()->find(1);
                $now = self::now();
                if (! $row || Cache::has('sodentna:wa:rate-limited') || ! self::allowed($row, $now)) {
                    return null;
                }
                $gap = (int) config('whatsapp.guard.gap_seconds', 60);
                // Tests can use a zero gap; production always outlasts the HTTP timeout.
                if ($gap > 0) {
                    $gap = max(60, $gap, (int) config('whatsapp.bot.timeout', 10) + 5);
                }
                DB::table('whatsapp_bot_guard')->where('id', 1)->update(['available_at' => $now + $gap]);

                return DB::table('whatsapp_api_attempts')->insertGetId(['attempted_at' => $now]);
            });
        } catch (Throwable) {
            return null;
        }
    }

    public static function finish(int $id, string $status, ?int $httpStatus = null, int $pause = 0): void
    {
        try {
            DB::transaction(function () use ($id, $status, $httpStatus, $pause) {
                if ($pause > 0) {
                    $row = DB::table('whatsapp_bot_guard')->lockForUpdate()->find(1);
                    if ($httpStatus === 429 && DB::table('whatsapp_api_attempts')
                        ->where('id', '!=', $id)->where('http_status', 429)
                        ->where('attempted_at', '>', self::now() - 86400)->exists()) {
                        // A second provider limit within a day means stop for a full day.
                        $pause = max($pause, 86400);
                    }
                    if ($row) {
                        DB::table('whatsapp_bot_guard')->where('id', 1)->update([
                            'paused_until' => max((int) $row->paused_until, self::now() + $pause),
                        ]);
                    }
                }
                DB::table('whatsapp_api_attempts')->where('id', $id)->update(['status' => $status, 'http_status' => $httpStatus]);
            });
        } catch (Throwable) {
            // The reservation remains counted even if writing the outcome fails. No HTTP retry.
            if ($pause > 0) {
                try {
                    Cache::put('sodentna:wa:rate-limited', true, $pause);
                } catch (Throwable) {
                    // The database gate already fails closed when unavailable.
                }
            }
        }
    }
}
