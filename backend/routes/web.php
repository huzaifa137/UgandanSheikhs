<?php

use App\Http\Controllers\Admin\ApiAuditController;
use App\Http\Controllers\Admin\ApiAuthController;
use App\Http\Controllers\Admin\ApiBookController;
use App\Http\Controllers\Admin\ApiLectureController;
use App\Http\Controllers\Admin\ApiSeriesController;
use App\Http\Controllers\Admin\ApiSettingsController;
use App\Http\Controllers\Admin\ApiSheikhController;
use App\Http\Controllers\Admin\ApiStaffController;
use App\Http\Controllers\Admin\ApiTopicController;
use Illuminate\Support\Facades\Route;

/* The admin is the app's own UI (artistcamp/admin, copied to public/ui by `php artisan admin:ui`).
   The old Blade admin is gone: every old address now lands in the new UI. */
Route::redirect('/', '/ui/admin/login.html');
Route::redirect('/console', '/ui/admin/login.html');
Route::redirect('/login', '/ui/admin/login.html')->name('login');          // keeps the name Laravel's auth middleware looks for
Route::redirect('/admin', '/ui/admin/dashboard.html');
Route::get('/admin/sheikhs/{any?}', fn () => redirect('/ui/admin/artists.html'))->where('any', '.*');
Route::get('/admin/{any}', fn () => redirect('/ui/admin/dashboard.html'))->where('any', '.*');

Route::prefix('api/admin')->group(function () {
    Route::get('me', [ApiAuthController::class, 'me']);
    Route::post('login', [ApiAuthController::class, 'login'])->middleware('throttle:6,1');
    Route::post('logout', [ApiAuthController::class, 'logout']);

    /* everything below needs a signed-in, active account; the controller re-checks role + sheikh scope */
    Route::middleware('auth')->group(function () {
        Route::get('sheikhs', [ApiSheikhController::class, 'index']);
        Route::post('sheikhs', [ApiSheikhController::class, 'store']);
        Route::patch('sheikhs/{id}', [ApiSheikhController::class, 'update']);
        Route::delete('sheikhs/{id}', [ApiSheikhController::class, 'destroy']);
        Route::post('sheikhs/{id}/restore', [ApiSheikhController::class, 'restore']);
        Route::get('series', [ApiSeriesController::class, 'index']);
        Route::post('series', [ApiSeriesController::class, 'store']);
        Route::patch('series/{id}', [ApiSeriesController::class, 'update']);
        Route::delete('series/{id}', [ApiSeriesController::class, 'destroy']);
        Route::post('series/{id}/restore', [ApiSeriesController::class, 'restore']);
        Route::put('series/{id}/lectures/{track}', [ApiLectureController::class, 'place']);
        Route::delete('series/{id}/lectures/{track}', [ApiLectureController::class, 'unplace']);
        Route::get('lectures', [ApiLectureController::class, 'index']);
        Route::post('lectures', [ApiLectureController::class, 'store']);
        Route::patch('lectures/{id}', [ApiLectureController::class, 'update']);
        Route::delete('lectures/{id}', [ApiLectureController::class, 'destroy']);
        Route::post('lectures/{id}/restore', [ApiLectureController::class, 'restore']);
        Route::put('series/{id}/books/{book}', [ApiBookController::class, 'link']);
        Route::delete('series/{id}/books/{book}', [ApiBookController::class, 'unlink']);
        Route::get('books', [ApiBookController::class, 'index']);
        Route::post('books', [ApiBookController::class, 'store']);
        Route::patch('books/{id}', [ApiBookController::class, 'update']);
        Route::delete('books/{id}', [ApiBookController::class, 'destroy']);
        Route::post('books/{id}/restore', [ApiBookController::class, 'restore']);
        Route::get('topics', [ApiTopicController::class, 'index']);
        Route::post('topics', [ApiTopicController::class, 'store']);
        Route::patch('topics/{id}', [ApiTopicController::class, 'update']);
        Route::delete('topics/{id}', [ApiTopicController::class, 'destroy']);
        Route::post('topics/{id}/restore', [ApiTopicController::class, 'restore']);
        Route::post('password', [ApiAuthController::class, 'password'])->middleware('throttle:6,1');
        Route::get('staff', [ApiStaffController::class, 'index']);
        Route::post('staff', [ApiStaffController::class, 'store']);
        Route::patch('staff/{id}', [ApiStaffController::class, 'update']);
        Route::delete('staff/{id}', [ApiStaffController::class, 'destroy']);
        Route::post('staff/{id}/password', [ApiStaffController::class, 'resetPassword'])->middleware('throttle:10,1');
        Route::get('settings', [ApiSettingsController::class, 'index']);
        Route::put('settings/{section}', [ApiSettingsController::class, 'update']);
        Route::get('audit', [ApiAuditController::class, 'index']);
        Route::post('audit', [ApiAuditController::class, 'store'])->middleware('throttle:60,1');
        Route::post('export', [ApiSheikhController::class, 'export'])->middleware('throttle:6,1');
    });
});
