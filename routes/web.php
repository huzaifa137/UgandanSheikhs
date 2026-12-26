<?php

use App\Http\Middleware\LocalOnly;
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

Route::prefix('admin')->name('admin.')->middleware(LocalOnly::class)->group(function () {
    Route::view('login', 'admin.login')->name('login');

    foreach ([
        'dashboard', 'artists', 'albums', 'tracks', 'lecture-editor', 'books', 'genres', 'playlists', 'featured',
        'users', 'comments', 'moderation', 'reports', 'downloads', 'roles', 'audit', 'trash', 'settings',
    ] as $page) {
        Route::view($page, "admin.$page")->name($page);
    }

    // The upload page became the lecture editor.
    Route::get('tracks-upload', fn () => redirect()->route('admin.lecture-editor'));
});

// Old "page.html" links (the JavaScript still builds some) go to the clean address.
$clean = function (Request $request) {
    $path = preg_replace('/(^|\/)index$/', '', preg_replace('/\.html$/', '', $request->path()));
    $query = $request->getQueryString();

    return redirect('/'.$path.($query ? "?$query" : ''));
};
Route::get('{page}.html', $clean)->where('page', '[a-z0-9-]+');
Route::get('admin/{page}.html', $clean)->where('page', '[a-z0-9-]+');
