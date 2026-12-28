<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What the admin used to keep in one browser: settings, featured lists, curated collections, warnings. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 40)->primary();
            $t->json('value');
            $t->timestamps();
        });
        Schema::create('official_collections', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('description', 300)->default('');
            $t->json('items');
            $t->timestamps();
        });
        Schema::create('warnings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('comment_id')->nullable()->constrained()->nullOnDelete();
            $t->string('staff_name');
            $t->string('message', 1000);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warnings');
        Schema::dropIfExists('official_collections');
        Schema::dropIfExists('settings');
    }
};
