<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name');
            $table->string('status', 10)->default('Active')->after('password');
        });

        // One row per device that ticked "Remember me". Only the hash of the token is stored.
        Schema::create('listener_remember_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listener_remember_tokens');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['username', 'status']));
    }
};
