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
        return BotGuard::paused();
    }

    public function send(string $phone, string $message): SendResult
    {
        if (! self::configured()) return new SendResult(false, 'Bot belum dikonfigurasi di file .env.');

        // Count UTF-16 code units (also safe for APIs using JavaScript string length).
        if (strlen(mb_convert_encoding($message, 'UTF-16LE', 'UTF-8')) / 2 > 300) {
            return new SendResult(false, 'Pesan melebihi 300 karakter. Gunakan tombol WhatsApp manual.');
        }
        $attempt = BotGuard::reserve();
        if ($attempt === null) {
            return new SendResult(false, 'Bot sedang menunggu giliran atau dijeda otomatis. Coba lagi nanti.', deferred: true);
        }
        try {
            $res = Http::withHeaders(['x-api-key' => config('whatsapp.bot.key')])->acceptJson()->asJson()
                ->withoutRedirecting()->timeout((int) config('whatsapp.bot.timeout', 10))
                ->post(config('whatsapp.bot.url'), ['pesan' => $message, 'nomor' => $phone]);
        } catch (\Throwable $e) {
            BotGuard::finish($attempt, 'uncertain', pause: 900);
            return new SendResult(false, 'Koneksi bot bermasalah. Periksa WhatsApp sebelum mengirim ulang.', uncertain: true);
        }

        if ($res->status() === 429) {
            $after = (string) $res->header('Retry-After');
            $seconds = max(3600, ctype_digit($after) ? (int) $after : ((strtotime($after) ?: 0) - now()->timestamp));
            BotGuard::finish($attempt, 'failed', 429, $seconds);
            return new SendResult(false, 'HTTP 429. Bot dijeda otomatis minimal satu jam.');
        }
        if (! $res->successful()) {
            $uncertain = $res->serverError() || $res->status() === 408;
            BotGuard::finish($attempt, $uncertain ? 'uncertain' : 'failed', $res->status(), in_array($res->status(), [401, 403], true) ? 3600 : 900);
            return new SendResult(false, 'Bot menjawab HTTP ' . $res->status() . '. Periksa sebelum mengirim ulang.', uncertain: $uncertain);
        }

        $json = $res->json();
        if (is_array($json)) {
            $flag = $json['success'] ?? $json['status'] ?? null;
            if ($flag === false || (is_string($flag) && in_array(strtolower($flag), ['error', 'failed', 'gagal', 'false'], true))) {
                $reason = $json['message'] ?? $json['pesan'] ?? $json['error'] ?? '';
                $error = is_string($reason) && str_contains(strtolower($reason), 'nomor tidak valid')
                    ? 'Bot menolak: nomor tidak valid.' : 'Bot menolak permintaan.';
                BotGuard::finish($attempt, 'failed', $res->status());
                return new SendResult(false, $error);
            }
        }

        BotGuard::finish($attempt, 'sent', $res->status());
        return new SendResult(true);
    }
}
