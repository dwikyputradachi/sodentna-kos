<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->date('moved_on')->nullable();
            $table->index(['property_id', 'moved_on']);
        });
        // Existing purchases already have a reliable date in the cash ledger.
        // Other historical movements only have the recording timestamp (UTC).
        DB::table('inventory_movements')->select('id', 'created_at')->chunkById(200, function ($moves) {
            $dates = DB::table('expenses')->whereIn('inventory_movement_id', $moves->pluck('id'))
                ->orderBy('id')->get(['inventory_movement_id', 'spent_on'])->keyBy('inventory_movement_id');
            foreach ($moves as $move) {
                $day = $dates->get($move->id)?->spent_on
                    ?? ($move->created_at ? Carbon::parse($move->created_at, 'UTC')->timezone('Asia/Jakarta')->toDateString() : null);
                DB::table('inventory_movements')->where('id', $move->id)->update(['moved_on' => $day]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropIndex(['property_id', 'moved_on']);
            $table->dropColumn('moved_on');
        });
    }
};
