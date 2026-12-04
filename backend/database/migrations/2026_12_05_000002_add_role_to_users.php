<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Staff accounts for the admin UI: roles are the ones artistcamp/js/admin-core.js already knows
   (super_admin, editor, moderator, sheikh). A "sheikh" account is limited to its own sheikh_id. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 24)->default('editor');
            $t->string('sheikh_id', 96)->nullable();
            $t->string('status', 16)->default('Active');     // Active | Disabled
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['role', 'sheikh_id', 'status']);
        });
    }
};
