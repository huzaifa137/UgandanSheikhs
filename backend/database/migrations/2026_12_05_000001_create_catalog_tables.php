<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Catalog tables (Step 4). Primary keys are STRING ids ("ssenjala", "alb-21", "trk-53", "book-1"):
 | they are the public ids inside catalog.json and inside every phone's likes/history/downloads,
 | so they must never change or be reused. New rows: slug or prefix + number, set by the admin code.
 | Naming in the UI: artists = sheikhs, albums = series, tracks = lectures.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('genres', function (Blueprint $t) {
            $t->string('id', 64)->primary();            // slug, e.g. "fiqh"
            $t->string('name');
            $t->string('color', 9)->default('#0E7F5C');
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('artists', function (Blueprint $t) {
            $t->string('id', 96)->primary();
            $t->string('name');
            $t->string('followers', 16)->default('0');
            $t->string('listeners', 16)->default('0');
            $t->string('genre')->default('Islamic Studies');
            $t->string('country')->default('Uganda');
            $t->string('city')->nullable();
            $t->boolean('verified')->default(false);
            $t->string('img')->nullable();              // relative path ("img/sheikhs/x.jpg") or https URL
            $t->string('cover')->nullable();
            $t->text('bio')->nullable();
            $t->string('status', 16)->default('Published')->index();   // Published | Draft
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('albums', function (Blueprint $t) {
            $t->string('id', 96)->primary();
            $t->string('title');
            $t->string('artist_id', 96)->index();
            $t->string('type', 32)->default('Series');
            $t->string('genre')->nullable();
            $t->unsignedSmallInteger('year')->nullable();
            $t->string('art')->nullable();
            $t->text('description')->nullable();
            $t->string('label')->default('Ugandan Sheikhs');
            $t->string('copyright')->nullable();
            $t->string('status', 16)->default('Published')->index();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('artist_id')->references('id')->on('artists')->cascadeOnUpdate();
        });

        Schema::create('tracks', function (Blueprint $t) {
            $t->string('id', 96)->primary();
            $t->string('title');
            $t->string('artist_id', 96)->index();
            $t->string('genre')->nullable();
            $t->unsignedInteger('duration')->default(0);   // seconds
            $t->unsignedBigInteger('plays')->default(0);
            $t->unsignedBigInteger('downloads')->default(0);
            $t->unsignedBigInteger('likes')->default(0);
            $t->boolean('explicit')->default(false);
            $t->boolean('downloadable')->default(true);
            $t->unsignedSmallInteger('year')->nullable();
            $t->string('art')->nullable();
            $t->json('audio')->nullable();                 // ["audio/trk-1.opus", "https://mirror/…"] resolved by js/media.js (Step 5)
            $t->json('book_ref')->nullable();              // {"bookId":"book-1","from":4,"to":44}
            $t->json('sync_points')->nullable();           // [{"t":0,"page":4}, …]
            $t->string('status', 16)->default('Published')->index();   // Published | Draft | Scheduled
            $t->timestamp('publish_at')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('artist_id')->references('id')->on('artists')->cascadeOnUpdate();
        });

        // A lecture can sit in more than one series; `sort` = its order inside that series.
        Schema::create('album_track', function (Blueprint $t) {
            $t->string('album_id', 96);
            $t->string('track_id', 96);
            $t->unsignedInteger('sort')->default(0);
            $t->primary(['album_id', 'track_id']);
            $t->foreign('album_id')->references('id')->on('albums')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('track_id')->references('id')->on('tracks')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('books', function (Blueprint $t) {
            $t->string('id', 96)->primary();
            $t->string('slug')->unique();
            $t->string('title');
            $t->string('title_ar')->nullable();
            $t->string('subtitle')->nullable();
            $t->string('subtitle_ar')->nullable();
            $t->string('author')->nullable();
            $t->string('author_ar')->nullable();
            $t->string('publisher')->nullable();
            $t->string('edition')->nullable();
            $t->string('language', 32)->default('Arabic');
            $t->string('dir', 3)->default('rtl');
            $t->string('topic')->nullable();
            $t->string('level', 32)->nullable();
            $t->string('format', 16)->default('PDF');
            $t->unsignedInteger('pages')->default(0);
            $t->integer('page_offset')->default(0);        // PDF page = printed page + page_offset
            $t->unsignedBigInteger('file_size')->default(0);
            $t->string('file')->nullable();
            $t->string('cover')->nullable();
            $t->boolean('scanned')->default(false);
            $t->string('sheikh_id', 96)->nullable()->index();
            $t->boolean('downloadable')->default(true);
            $t->string('status', 16)->default('Published')->index();
            $t->boolean('featured')->default(false);
            $t->string('added', 32)->nullable();           // display text, e.g. "Nov 2026"
            $t->unsignedBigInteger('readers')->default(0);
            $t->unsignedBigInteger('downloads')->default(0);
            $t->text('description')->nullable();
            $t->json('chapters')->nullable();              // nested contents tree, same shape the reader uses
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('book_series', function (Blueprint $t) {
            $t->string('book_id', 96);
            $t->string('album_id', 96);
            $t->unsignedInteger('sort')->default(0);
            $t->primary(['book_id', 'album_id']);
            $t->foreign('book_id')->references('id')->on('books')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('album_id')->references('id')->on('albums')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        foreach (['book_series', 'books', 'album_track', 'tracks', 'albums', 'artists', 'genres'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
