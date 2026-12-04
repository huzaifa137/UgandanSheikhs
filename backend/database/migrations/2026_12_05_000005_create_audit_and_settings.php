<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Step 4c-3b: the admin's audit log and settings live in MySQL instead of one browser. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->string('client_id', 64)->nullable()->unique();   // the admin app's own entry id: a retried push can never log twice
            $t->timestamp('at')->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('by', 120);                                // name and role are stamped by the SERVER from the session
            $t->string('role', 20)->nullable();
            $t->string('action', 120);
            $t->string('kind', 40)->nullable()->index();
            $t->string('item_id', 96)->nullable();
            $t->string('label', 255)->nullable();
            $t->text('detail')->nullable();
        });

        Schema::create('admin_settings', function (Blueprint $t) {
            $t->string('section', 40)->primary();
            $t->longText('value');                                // JSON, already cleaned by SettingsSchema
            $t->unsignedBigInteger('updated_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_settings');
        Schema::dropIfExists('audit_logs');
    }
};
