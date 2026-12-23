<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_movements', function (Blueprint $t) {
            $t->unsignedBigInteger('item_ref')->nullable();
            $t->string('item_name', 80)->nullable();
            $t->string('item_unit', 20)->nullable();
            $t->index(['property_id', 'item_ref']);
        });

        // Preserve the historical identity before allowing the catalog record to be deleted.
        DB::table('inventory_movements')->select('id', 'inventory_item_id')->chunkById(200, function ($moves) {
            $items = DB::table('inventory_items')->whereIn('id', $moves->pluck('inventory_item_id'))->get(['id', 'name', 'unit'])->keyBy('id');
            foreach ($moves as $move) {
                $item = $items->get($move->inventory_item_id);
                DB::table('inventory_movements')->where('id', $move->id)->update([
                    'item_ref' => $move->inventory_item_id,
                    'item_name' => $item?->name ?? 'Barang',
                    'item_unit' => $item?->unit ?? 'pcs',
                ]);
            }
        });

        Schema::table('inventory_movements', function (Blueprint $t) {
            $t->dropForeign(['inventory_item_id']);
        });
        Schema::table('inventory_movements', function (Blueprint $t) {
            $t->unsignedBigInteger('inventory_item_id')->nullable()->change();
            $t->foreign('inventory_item_id')->references('id')->on('inventory_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('inventory_movements')->whereNull('inventory_item_id')->exists()) {
            throw new RuntimeException('Tidak dapat membatalkan migrasi: terdapat riwayat barang yang sudah dihapus. Riwayat keuangan harus dipertahankan.');
        }
        Schema::table('inventory_movements', function (Blueprint $t) {
            $t->dropForeign(['inventory_item_id']);
        });
        Schema::table('inventory_movements', function (Blueprint $t) {
            $t->unsignedBigInteger('inventory_item_id')->nullable(false)->change();
            $t->foreign('inventory_item_id')->references('id')->on('inventory_items')->restrictOnDelete();
            $t->dropIndex(['property_id', 'item_ref']);
            $t->dropColumn(['item_ref', 'item_name', 'item_unit']);
        });
    }
};
