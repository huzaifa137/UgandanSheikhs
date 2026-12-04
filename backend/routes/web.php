<?php

use App\Http\Controllers\Admin\SheikhController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');
Route::get('/login', [AuthController::class, 'form'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:6,1']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/sheikhs');
    Route::resource('sheikhs', SheikhController::class)->except('show')->parameters(['sheikhs' => 'artist']);
    Route::post('sheikhs/{artist}/toggle', [SheikhController::class, 'toggle'])->name('sheikhs.toggle');
    Route::post('export', [SheikhController::class, 'export'])->name('export');
});
