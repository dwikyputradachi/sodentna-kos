<?php

namespace App\Support\Whatsapp;

use Illuminate\Support\Facades\Http;

/**
 * Sends one text message through the owner's WhatsApp bot (POST {pesan, nomor}, header x-api-key).
 * Unofficial bot: treat every failure as normal and let the owner fall back to the manual button.
 */
class BotSender
{
    public static function configured(): bool
    {
        return filled(config('whatsapp.bot.url')) && filled(config('whatsapp.bot.key'));
    }

    public static function paused(): bool
    {
        return \Illuminate\Support\Facades\Cache::has('sodentna:wa:rate-limited');
    }

    public function send(string $phone, string $message): SendResult
    {
        if (! self::configured()) return new SendResult(false, 'Bot belum dikonfigurasi di file .env.');

        if (self::paused()) return new SendResult(false, 'Bot sedang dijeda setelah HTTP 429.', false);
        try {
            $res = Http::withHeaders(['x-api-key' => config('whatsapp.bot.key')])->acceptJson()->asJson()
                ->withoutRedirecting()->timeout((int) config('whatsapp.bot.timeout', 10))
                ->post(config('whatsapp.bot.url'), ['pesan' => $message, 'nomor' => $phone]);
        } catch (\Throwable $e) {
            return new SendResult(false, 'Tidak dapat terhubung ke bot (' . class_basename($e) . ').', false); // never echo the URL/key
        }

        if ($res->status() === 429) {
            $after = (string) $res->header('Retry-After');
            $seconds = max(3600, ctype_digit($after) ? (int) $after : ((strtotime($after) ?: 0) - time()));
            \Illuminate\Support\Facades\Cache::put('sodentna:wa:rate-limited', true, $seconds);
            return new SendResult(false, 'HTTP 429. Bot dijeda, cek status sebelum mengirim lagi.', false);
        }
        if (! $res->successful()) {
            return new SendResult(false, 'Bot menjawab HTTP ' . $res->status(), $res->serverError());
        }

        $json = $res->json();
        if (is_array($json)) {
            $flag = $json['success'] ?? $json['status'] ?? null;
            if ($flag === false || (is_string($flag) && in_array(strtolower($flag), ['error', 'failed', 'gagal', 'false'], true))) {
                $reason = $json['message'] ?? $json['pesan'] ?? $json['error'] ?? '';
                $error = is_string($reason) && str_contains(strtolower($reason), 'nomor tidak valid')
                    ? 'Bot menolak: nomor tidak valid.' : 'Bot menolak permintaan.';
                return new SendResult(false, $error, false);
            }
        }

        return new SendResult(true);
    }
}
