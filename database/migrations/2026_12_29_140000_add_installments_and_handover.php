<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('invoices', fn (Blueprint $t) => $t->date('deposit_due_date')->nullable());
        Schema::table('payments', function (Blueprint $t) {
            $t->unsignedBigInteger('remaining_rent_after')->nullable();
            $t->unsignedBigInteger('remaining_deposit_after')->nullable();
            $t->date('deposit_due_snapshot')->nullable();
            $t->foreignId('replaces_payment_id')->nullable()->constrained('payments')->restrictOnDelete();
        });
        Schema::table('message_logs', function (Blueprint $t) {
            $t->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $t->date('stage_date')->nullable();
        });
        Schema::create('rental_handovers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->restrictOnDelete();
            $t->foreignId('from_rental_id')->unique()->constrained('rentals')->restrictOnDelete();
            $t->foreignId('to_rental_id')->unique()->constrained('rentals')->restrictOnDelete();
            $t->date('handed_over_on');
            $t->unsignedBigInteger('deposit_amount');
            $t->date('next_due_date');
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_handovers');
        Schema::table('message_logs', function (Blueprint $t) {
            $t->dropConstrainedForeignId('payment_id');
            $t->dropColumn('stage_date');
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('replaces_payment_id');
            $t->dropColumn(['remaining_rent_after','remaining_deposit_after','deposit_due_snapshot']);
        });
        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn('deposit_due_date'));
    }
};
