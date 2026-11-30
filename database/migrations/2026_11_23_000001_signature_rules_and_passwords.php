<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // The signed registration form is evidence: keep the signature, the exact rules text that was shown, and when/where it was agreed.
        Schema::table('rental_applications', function (Blueprint $t) {
            $t->string('signature_path')->nullable();
            $t->longText('rules_text')->nullable();     // JSON array of the rules shown at that moment
            $t->string('consent_ip', 45)->nullable();
            $t->string('consent_ua', 255)->nullable();
        });

        // null = still using the password the manager sent; the portal gently asks them to change it.
        Schema::table('users', fn (Blueprint $t) => $t->timestamp('password_changed_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('password_changed_at'));
        Schema::table('rental_applications', fn (Blueprint $t) => $t->dropColumn(['signature_path', 'rules_text', 'consent_ip', 'consent_ua']));
    }
};
