<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('maintenance_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->string('request_id', 40)->nullable(); // double-click guard
            $t->foreignId('room_id')->constrained()->restrictOnDelete();
            $t->foreignId('rental_id')->nullable()->constrained()->nullOnDelete(); // who lived there at the time -> history per tenant
            $t->string('title', 120);
            $t->string('category', 30);
            $t->string('severity', 10)->default('medium');     // low | medium | high
            $t->string('cause', 12)->default('unknown');       // unknown | normal_wear | tenant | facility | other
            $t->text('description')->nullable();
            $t->date('reported_on')->index();
            $t->string('reported_by_type', 10)->default('owner'); // owner | tenant
            $t->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 12)->default('reported')->index(); // reported | in_progress | done | cancelled
            $t->string('vendor', 80)->nullable();
            $t->unsignedBigInteger('cost')->default(0);
            $t->date('started_on')->nullable();
            $t->date('completed_on')->nullable();
            $t->json('photos')->nullable();
            $t->boolean('blocked_room')->default(false);
            $t->timestamps();
            $t->unique(['property_id', 'request_id']);
        });

        Schema::create('inventory_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('unit', 20)->default('pcs');
            $t->integer('stock')->default(0);
            $t->unsignedInteger('min_stock')->default(0); // reorder point
            $t->unsignedBigInteger('last_cost')->default(0); // last unit purchase price
            $t->string('location', 60)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['property_id', 'name']);
        });

        // Append-only stock ledger. delta: purchases +, usage -, count corrections +/-.
        Schema::create('inventory_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->string('request_id', 40)->nullable();
            $t->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $t->string('type', 10); // in | out | adjust
            $t->integer('delta');
            $t->integer('stock_after');
            $t->string('reason', 120)->nullable();
            $t->unsignedBigInteger('unit_cost')->nullable();
            $t->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('maintenance_record_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->unique(['property_id', 'request_id']);
        });

        Schema::table('expenses', function (Blueprint $t) {
            $t->foreignId('maintenance_record_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('inventory_movement_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $t) {
            $t->dropConstrainedForeignId('maintenance_record_id');
            $t->dropConstrainedForeignId('inventory_movement_id');
        });
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('maintenance_records');
    }
};
