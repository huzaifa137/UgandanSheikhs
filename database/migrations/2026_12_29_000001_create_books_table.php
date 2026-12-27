<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $t) {
            $t->id();
            $t->string('code', 100)->unique();
            $t->foreignId('sheikh_id')->constrained('sheikhs');
            $t->foreignId('topic_id')->nullable()->constrained('topics')->nullOnDelete();
            $t->string('title', 191);
            foreach (['titleAr', 'author', 'publisher'] as $text) {
                $t->string($text, 191)->default('');
            }
            $t->string('language', 30)->default('Arabic');
            $t->string('level', 30)->default('Beginner');
            $t->text('description')->nullable();
            $t->unsignedSmallInteger('pages')->default(1);
            $t->smallInteger('pageOffset')->default(0);
            $t->unsignedBigInteger('fileSize')->default(0);
            $t->string('file_path');
            $t->string('cover')->nullable();
            $t->string('status', 10)->default('Draft');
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
        Schema::dropIfExists('books');
    }
};
