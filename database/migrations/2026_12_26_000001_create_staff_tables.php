<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email', 191)->unique();
            $table->string('password');
            $table->string('role', 20);
            // Sample sheikh id for now; patch 6 links it to the sheikhs table.
            $table->string('sheikh_ref', 100)->nullable();
            $table->string('status', 10)->default('Active');
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // Name and role are copied so the history survives removed accounts.
            $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('staff_name', 100);
            $table->string('role', 20)->default('');
            $table->string('action', 60);
            $table->string('kind', 30)->default('');
            $table->string('item_id', 60)->default('');
            $table->string('label', 191)->default('');
            $table->text('detail')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('staff');
    }
};
