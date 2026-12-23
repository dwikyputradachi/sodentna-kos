<?php

namespace App\Console\Commands;

use App\Support\Whatsapp\BotGuard;
use App\Support\Whatsapp\BotSender;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class CheckWhatsApp extends Command
{
    protected $signature = 'sodentna:cek-wa';
    protected $description = 'Periksa pengaman dan riwayat bot tanpa mengirim pesan';

    public function handle(): int
    {
        $this->info('Pemeriksaan saja — tidak mengirim pesan WhatsApp.');
        if (! Schema::hasTable('whatsapp_bot_guard') || ! Schema::hasTable('whatsapp_api_attempts')) {
            $this->warn('Tabel pengaman belum siap. Bot tidak akan mengirim tanpa pengaman.');
            return self::FAILURE;
        }
        $row = DB::table('whatsapp_bot_guard')->find(1);
        if (! $row) {
            $this->warn('Pengaman belum siap.');
            return self::FAILURE;
        }
        $this->line('Konfigurasi: '.(BotSender::configured() ? 'tersedia' : 'belum lengkap'));
        $this->line('Status: '.(BotGuard::paused() ? 'dijeda' : (BotGuard::ready() ? 'siap' : 'menunggu giliran')));
        if ($row->paused_until > now()->timestamp) {
            $this->line('Jeda sampai: '.\Carbon\Carbon::createFromTimestamp($row->paused_until, 'Asia/Jakarta')->format('d/m/Y H:i').' WIB');
        }
        $attempts = DB::table('whatsapp_api_attempts');
        $this->line('Percobaan tercatat 1 jam: '.(clone $attempts)->where('attempted_at', '>', now()->timestamp - 3600)->count().'/'.config('whatsapp.guard.per_hour'));
        $day = $attempts->where('attempted_at', '>', now()->timestamp - 86400);
        $this->line('Percobaan tercatat 24 jam: '.(clone $day)->count().'/'.config('whatsapp.guard.per_day'));
        $this->table(['Hasil (24 jam)', 'HTTP', 'Jumlah'], $day->selectRaw('status, http_status, COUNT(*) as jumlah')->groupBy('status', 'http_status')->get()
            ->map(fn ($r) => [$r->status, $r->http_status ?? '—', $r->jumlah])->all());
        $this->line('Catatan di atas dihitung sejak pengaman baru dipasang. Riwayat lama tetap ada di Pengiriman WhatsApp.');
        return self::SUCCESS;
    }
}
