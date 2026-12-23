<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_bot_guard', function (Blueprint $t) {
            $t->unsignedTinyInteger('id')->primary();
            $t->unsignedBigInteger('available_at')->default(0);
            $t->unsignedBigInteger('paused_until')->default(0);
        });
        DB::table('whatsapp_bot_guard')->insert(['id' => 1]);
        Schema::create('whatsapp_api_attempts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('attempted_at')->index();
            $t->string('status', 12)->default('sending');
            $t->unsignedSmallInteger('http_status')->nullable();
        });
        Schema::create('landing_visit_daily', function (Blueprint $t) {
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->date('visited_on');
            $t->unsignedBigInteger('visits')->default(0);
            $t->primary(['property_id', 'visited_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_visit_daily');
        Schema::dropIfExists('whatsapp_api_attempts');
        Schema::dropIfExists('whatsapp_bot_guard');
    }
};
