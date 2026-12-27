<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "code" is the permanent id the pages and links use; it never changes.
        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('slug', 100)->unique();
            $table->string('name', 100)->unique();
            $table->string('color', 7)->default('#0E7F5C');
            $this->trash($table);
        });

        Schema::create('sheikhs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('name', 120);
            $table->string('city', 80)->default('');
            $table->string('country', 80)->default('Uganda');
            $table->text('bio')->nullable();
            $table->string('image')->nullable();
            $table->string('status', 10)->default('Published');
            $table->boolean('featured')->default(false);
            $table->boolean('verified')->default(false);
            $this->trash($table);
        });

        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->foreignId('sheikh_id')->constrained('sheikhs');
            $table->foreignId('topic_id')->nullable()->constrained('topics')->nullOnDelete();
            $table->string('title', 191);
            $table->string('type', 30)->default('Series');
            $table->unsignedSmallInteger('year');
            $table->text('description')->nullable();
            $table->string('publisher', 120)->default('');
            $table->string('copyright', 191)->default('');
            $table->string('image')->nullable();
            $table->string('status', 10)->default('Published');
            $table->boolean('featured')->default(false);
            $table->json('book_ids')->nullable(); // books move to the database in patch 8
            $this->trash($table);
        });
    }

    private function trash(Blueprint $table): void
    {
        $table->timestamps();
        $table->softDeletes();
        $table->string('deleted_by', 100)->nullable();
    }

    public function down(): void
    {
        Schema::dropIfExists('series');
        Schema::dropIfExists('sheikhs');
        Schema::dropIfExists('topics');
    }
};
