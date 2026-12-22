<?php

namespace App\Console\Commands;

use App\Support\Whatsapp\BotSender;
use App\Support\Whatsapp\OwnerDigest;
use Illuminate\Console\Command;

class SendOwnerAlerts extends Command
{
    protected $signature = 'sodentna:owner-alerts';

    protected $description = 'Kirim ringkasan tugas baru yang perlu diperiksa pemilik';

    public function handle(OwnerDigest $digest, BotSender $sender): int
    {
        $result = $digest->run($sender);
        $this->info(match ($result) {
            true => 'Ringkasan diserahkan ke bot.',
            false => 'Periksa log WA. Ringkasan tidak dikirim ulang otomatis.',
            null => 'Tidak ada pengiriman saat ini.',
        });

        return $result === false ? self::FAILURE : self::SUCCESS;
    }
}
