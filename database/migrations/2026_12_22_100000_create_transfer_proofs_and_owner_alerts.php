<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_proofs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->restrictOnDelete();
            $t->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $t->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $t->string('path');
            $t->string('status', 12)->default('pending');
            // Only one pending proof per invoice. Reviewed rows keep their own history.
            $t->boolean('open_slot')->nullable()->default(true);
            $t->unique(['invoice_id', 'open_slot']);
            $t->foreignId('payment_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('reason', 200)->nullable();
            $t->timestamps();
            $t->index(['property_id', 'status']);
        });
        Schema::create('owner_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 16);
            $t->unsignedBigInteger('source_id');
            $t->unique(['property_id', 'kind', 'source_id']);
            $t->string('status', 12)->default('queued');
            $t->timestamp('claimed_at')->nullable();
            $t->timestamps();
            $t->index(['property_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_alerts');
        Schema::dropIfExists('transfer_proofs');
    }
};
