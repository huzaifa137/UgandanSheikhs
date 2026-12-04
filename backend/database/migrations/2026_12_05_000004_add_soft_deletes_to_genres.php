<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Topics can now be moved to the trash and restored from the admin UI (Step 4c-2b, topics),
 | like sheikhs, series, lectures and books. The id (the slug) stays reserved after a delete.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('genres', 'deleted_at')) {
            Schema::table('genres', function (Blueprint $t) {
                $t->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('genres', 'deleted_at')) {
            Schema::table('genres', function (Blueprint $t) {
                $t->dropSoftDeletes();
            });
        }
    }
};
