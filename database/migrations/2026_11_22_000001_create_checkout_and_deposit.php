<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('checkouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->foreignId('rental_id')->unique()->constrained()->restrictOnDelete();
            $t->string('status', 10)->default('draft'); // draft | done (a cancelled draft is simply removed)
            $t->date('planned_end');
            $t->date('inspection_date')->nullable();
            $t->text('condition_notes')->nullable();
            $t->json('photos')->nullable();
            $t->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('finalized_at')->nullable();
            $t->timestamps();
        });

        Schema::create('checkout_damages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->foreignId('checkout_id')->constrained()->cascadeOnDelete();
            $t->foreignId('maintenance_record_id')->nullable()->constrained()->nullOnDelete();
            $t->string('description', 160);
            $t->unsignedBigInteger('cost');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['checkout_id', 'maintenance_record_id']); // a ticket can be imported only once
        });

        // The settlement is the permanent record: original deposit, deductions, refund, shortfall.
        Schema::create('deposit_settlements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->foreignId('rental_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('checkout_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('deposit_amount');
            $t->unsignedBigInteger('deducted')->default(0);   // damage deducted from the deposit (never above the deposit)
            $t->unsignedBigInteger('refund')->default(0);
            $t->unsignedBigInteger('shortfall')->default(0);  // damage beyond the deposit: shown, not decided automatically
            $t->string('method', 10)->nullable();             // cash | transfer (null when nothing is refunded)
            $t->date('settled_on');
            $t->string('number', 30)->nullable()->unique();
            $t->string('token', 40)->unique();
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposit_settlements');
        Schema::dropIfExists('checkout_damages');
        Schema::dropIfExists('checkouts');
    }
};
