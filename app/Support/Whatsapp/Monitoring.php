<?php

namespace App\Support\Whatsapp;

use App\Models\MessageLog;

final class Monitoring
{
    public static function forProperty(int $pid): array
    {
        $start = now()->timezone('Asia/Jakarta')->startOfDay()->timezone(config('app.timezone'));
        $logs = MessageLog::withoutGlobalScopes()->where('property_id', $pid)->where('channel', 'whatsapp_bot');

        $today = (clone $logs)->where('created_at', '>=', $start)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $last = (clone $logs)->where('status', 'sent')->orderByDesc('created_at')->first();
        $configured = BotSender::configured();
        $paused = $configured && BotGuard::paused();
        $auto = AutoMessenger::enabled($pid) || OwnerDigest::enabled($pid);

        return [
            'status' => ! $configured ? 'Belum terhubung' : ($paused ? 'Dijeda otomatis' : ($auto ? (BotGuard::ready() ? 'Otomatis aktif' : 'Menunggu giliran') : 'Mode manual')),
            'paused' => $paused,
            'sent' => (int) ($today['sent'] ?? 0),
            'issues' => (int) ($today['failed'] ?? 0) + (int) ($today['uncertain'] ?? 0) + (int) ($today['sending'] ?? 0),
            'last' => $last?->created_at,
        ];
    }
}
