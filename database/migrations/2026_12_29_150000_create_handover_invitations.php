<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handover_invitations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->restrictOnDelete();
            $t->foreignId('rental_id')->constrained()->restrictOnDelete();
            $t->foreignId('room_id')->constrained()->restrictOnDelete();
            $t->string('phone', 20);
            $t->string('predecessor_name');
            $t->date('handed_over_on');
            $t->date('next_due_date');
            $t->unsignedBigInteger('rate');
            $t->unsignedBigInteger('deposit_amount');
            $t->unsignedTinyInteger('occupants');
            $t->timestamp('expires_at');
            $t->timestamp('revoked_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::table('rental_applications', function (Blueprint $t) {
            $t->foreignId('handover_invitation_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rental_applications', function (Blueprint $t) {
            $t->dropConstrainedForeignId('handover_invitation_id');
        });
        Schema::dropIfExists('handover_invitations');
    }
};
