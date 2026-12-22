<?php

namespace App\Console\Commands;

use App\Support\Finance\MonthlyArchive;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanMonthlyArchives extends Command
{
    protected $signature = 'sodentna:clean-archives';

    protected $description = 'Bersihkan hanya file arsip sementara yang sudah lebih dari 24 jam';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $count = 0;
        foreach ($disk->files(MonthlyArchive::TEMP_DIR) as $path) {
            if (! preg_match('/^[0-9a-f-]{36}\.(zip|xlsx)$/D', basename($path))) {
                continue;
            }
            if ($disk->lastModified($path) < now()->subDay()->timestamp && $disk->delete($path)) {
                $count++;
            }
        }
        $this->info("File sementara dibersihkan: {$count}.");

        return self::SUCCESS;
    }
}
