<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Middleware\LocalOnly;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('login', 'auth.login')->name('login');

// Listener pages. They still show sample data; later patches give them controllers.
foreach ([
    'discover', 'search', 'artist', 'album', 'track', 'playlist', 'books', 'book', 'reader',
    'library', 'liked', 'following', 'history', 'downloads', 'offline', 'profile', 'settings', 'help',
] as $page) {
    Route::view($page, $page)->name($page);
}

foreach (['register', 'forgot-password', 'reset-password', 'verify-email'] as $page) {
    Route::view($page, "auth.$page")->name($page);
}

// Design reference sheet: development machines only.
Route::view('states', 'states')->middleware(LocalOnly::class)->name('states');

Route::redirect('admin', 'admin/dashboard');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'show'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');

    Route::middleware('staff')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('ping', [AuthController::class, 'ping'])->name('ping');
        Route::get('password', [AuthController::class, 'password'])->name('password');
        Route::post('password', [AuthController::class, 'updatePassword'])->middleware('throttle:6,1')->name('password.update');

        // Who may open each page: App\Support\Permissions.
        foreach (array_keys(Permissions::PAGES) as $page) {
            Route::view($page, "admin.$page")->middleware("staff.page:$page")->name($page);
        }

        // The upload page became the lecture editor.
        Route::get('tracks-upload', fn () => redirect()->route('admin.lecture-editor'));

        Route::middleware('staff.page:roles')->prefix('staff')->name('staff.')->group(function () {
            Route::post('/', [StaffController::class, 'store'])->name('store');
            Route::put('{staff}', [StaffController::class, 'update'])->name('update');
            Route::delete('{staff}', [StaffController::class, 'destroy'])->name('destroy');
            Route::post('{staff}/password', [StaffController::class, 'resetPassword'])->name('reset');
        });
    });
});

// Old "page.html" links (the JavaScript still builds some) go to the clean address.
$clean = function (Request $request) {
    $path = preg_replace('/(^|\/)index$/', '', preg_replace('/\.html$/', '', $request->path()));
    $query = $request->getQueryString();

    return redirect('/'.$path.($query ? "?$query" : ''));
};
Route::get('{page}.html', $clean)->where('page', '[a-z0-9-]+');
Route::get('admin/{page}.html', $clean)->where('page', '[a-z0-9-]+');
