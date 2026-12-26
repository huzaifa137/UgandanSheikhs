<?php

use App\Http\Middleware\LocalOnly;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('login', 'auth.login')->name('login');

Route::prefix('admin')->name('admin.')->middleware(LocalOnly::class)->group(function () {
    Route::view('login', 'admin.login')->name('login');
    Route::view('dashboard', 'admin.dashboard')->name('dashboard');
});

// Old "page.html" links (the JavaScript still builds some) go to the clean address.
$clean = function (Request $request) {
    $path = preg_replace('/(^|\/)index$/', '', preg_replace('/\.html$/', '', $request->path()));
    $query = $request->getQueryString();

    return redirect('/'.$path.($query ? "?$query" : ''));
};
Route::get('{page}.html', $clean)->where('page', '[a-z0-9-]+');
Route::get('admin/{page}.html', $clean)->where('page', '[a-z0-9-]+');
