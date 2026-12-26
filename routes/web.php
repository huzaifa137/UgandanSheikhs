<?php

use Illuminate\Support\Facades\Route;

// Temporary start page. Patches 2 and 3 replace it with the real home page.
Route::view('/', 'foundation')->name('home');
