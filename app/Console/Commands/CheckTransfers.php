<?php

namespace App\Console\Commands;

use App\Models\Property;
use App\Models\TransferProof;
use App\Support\Whatsapp\BotSender;
use App\Support\Whatsapp\OwnerDigest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class CheckTransfers extends Command
{
    protected $signature = 'sodentna:cek-transfer';

    protected $description = 'Periksa konfigurasi transfer tanpa mengirim WA atau menampilkan nomor rekening';

    public function handle(): int
    {
        $this->table(['ID', 'Properti aktif'], Property::where('is_active', true)->get(['id', 'name'])->toArray());
        $pid = (int) config('sodentna.property_id');
        $ready = $pid > 0 && Property::where('is_active', true)->whereKey($pid)->exists();
        $this->line('ID terpilih '.($ready ? $pid : 'belum valid'));
        $this->line('Tabel baru '.(Schema::hasTable('transfer_proofs') && Schema::hasTable('owner_alerts') && Schema::hasTable('payment_accounts') ? 'siap' : 'belum dimigrasi'));
        foreach (Property::where('is_active', true)->get() as $property) {
            $this->line('Rekening properti #'.$property->id.' '.(Schema::hasTable('payment_accounts') && TransferProof::bankReady($property->id) ? 'terisi, cek kembali di portal' : 'belum siap'));
        }
        $this->line('Ringkasan WA '.($ready && OwnerDigest::enabled($pid) ? 'dikonfigurasi, cek cron' : 'nonaktif atau belum lengkap'));
        if (BotSender::configured() && BotSender::paused()) {
            $this->warn('Bot sedang dijeda otomatis atau pengaman belum siap.');
        }
        foreach (['tenant.transfer.store', 'owner.transfer.review', 'transfer.show', 'tenant.bills', 'owner.billing', 'owner.applications', 'owner.payment-settings'] as $name) {
            if (! Route::has($name)) {
                $this->error('Route belum ada: '.$name);

                return self::FAILURE;
            }
        }
        $this->info('Route pembayaran tersedia. Pemeriksaan ini tidak mengirim pesan.');

        return self::SUCCESS;
    }
}
