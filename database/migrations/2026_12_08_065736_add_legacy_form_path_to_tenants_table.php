<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {$table->string('legacy_form_path')->nullable()->after('id_doc_path');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {$table->dropColumn('legacy_form_path');
        });
    }
};