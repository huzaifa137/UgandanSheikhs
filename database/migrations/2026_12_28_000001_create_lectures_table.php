<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lectures', function (Blueprint $t) {
            $t->id();
            $t->string('code', 100)->unique();
            $t->foreignId('sheikh_id')->constrained('sheikhs');
            $t->foreignId('series_id')->nullable()->constrained('series')->nullOnDelete();
            $t->foreignId('topic_id')->nullable()->constrained('topics')->nullOnDelete();
            $t->string('title', 191);
            $t->text('description')->nullable();
            $t->unsignedSmallInteger('year');
            $t->unsignedInteger('position')->default(0);
            $t->unsignedInteger('duration')->default(0);
            $t->string('audio_path')->nullable();
            $t->string('status', 10)->default('Draft');
            $t->timestamp('publish_at')->nullable();
            $t->boolean('downloadable')->default(true);
            $t->boolean('featured')->default(false);
            $t->unsignedInteger('downloads')->default(0);
            $t->timestamps();
            $t->softDeletes();
            $t->string('deleted_by', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lectures');
    }
};
