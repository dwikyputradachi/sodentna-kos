<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deposit_settlements', function (Blueprint $table) {
            $table->string('adjustment_note', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('deposit_settlements', fn (Blueprint $table) => $table->dropColumn('adjustment_note'));
    }
};
