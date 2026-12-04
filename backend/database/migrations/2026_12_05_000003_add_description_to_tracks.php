<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* The lecture editor has a description box but the table had no column for it. Additive only (catalog schema stays 1). */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('tracks', function (Blueprint $t) {
            $t->text('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tracks', function (Blueprint $t) {
            $t->dropColumn('description');
        });
    }
};
