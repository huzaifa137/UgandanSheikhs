<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\LectureController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\OfficialCollectionController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\AudioController;
use App\Http\Controllers\BookFileController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Listener\AccountController;
use App\Http\Controllers\Listener\EngagementController;
use App\Http\Controllers\Listener\CollectionController;
use App\Http\Controllers\Listener\AuthController as ListenerAuthController;
use App\Http\Middleware\LocalOnly;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('login', 'auth.login')->name('login');

// Listener pages. They still show sample data; later patches give them controllers.
foreach ([
    'discover', 'search', 'artist', 'album', 'track', 'playlist', 'books', 'book', 'reader',
    'library', 'liked', 'following', 'history', 'downloads', 'offline', 'settings', 'help',
] as $page) {
    Route::view($page, $page)->name($page);
}

foreach (['register', 'forgot-password', 'reset-password'] as $page) {
    Route::view($page, "auth.$page")->name($page);
}
Route::view('privacy', 'legal.privacy')->name('privacy');
Route::view('terms', 'legal.terms')->name('terms');
// Google Play asks for a web page where an account can be deleted.
Route::view('delete-account', 'delete-account')->name('delete-account');

Route::get('audio/{code}', [AudioController::class, 'stream'])->name('audio');
Route::get('audio/{code}/download', [AudioController::class, 'download'])->middleware('throttle:30,1,limit1')->name('audio.download');

Route::get('book-file/{code}', [BookFileController::class, 'read'])->name('book.file');
Route::get('book-file/{code}/download', [BookFileController::class, 'download'])->middleware('throttle:30,1,limit2')->name('book.download');

Route::get('comments/{code}', [CommentController::class, 'index'])->name('comments');

// Listener accounts.
Route::post('login', [ListenerAuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
Route::post('register', [ListenerAuthController::class, 'register'])->middleware('throttle:register')->name('register.store');
Route::post('forgot-password', [ListenerAuthController::class, 'sendReset'])->middleware('throttle:mail')->name('password.email');
Route::post('reset-password', [ListenerAuthController::class, 'reset'])->middleware('throttle:mail')->name('password.store');
Route::get('email/verify/{id}/{hash}', [ListenerAuthController::class, 'verify'])
    ->middleware(['signed', 'throttle:12,1,limit3'])->whereNumber('id')->name('verification.verify');

Route::middleware('listener')->group(function () {
    Route::post('me/{kind}/{ref}', [EngagementController::class, 'save'])->whereIn('kind', ['like', 'follow', 'history'])
        ->middleware('throttle:120,1,limit4')->name('me.save');
    Route::post('comments/{code}', [CommentController::class, 'store'])->middleware(['listener:verified', 'throttle:6,1,limit5'])->name('comments.store');
    Route::post('comment/{comment}/{action}', [CommentController::class, 'act'])->whereIn('action', ['report', 'block', 'delete'])
        ->middleware('throttle:20,1,limit6')->name('comments.act');
    Route::middleware(['listener:verified', 'throttle:60,1,limit7'])->prefix('me/collections')->group(function () {
        Route::post('/', [CollectionController::class, 'store'])->name('collections.store');
        Route::post('{id}/{action}', [CollectionController::class, 'update'])->whereNumber('id')->whereIn('action', ['toggle', 'delete'])->name('collections.update');
    });
    Route::view('verify-email', 'auth.verify-email')->name('verify-email');
    Route::post('logout', [ListenerAuthController::class, 'logout'])->name('logout');
    Route::post('email/resend', [ListenerAuthController::class, 'resendVerification'])->middleware('throttle:mail')->name('verification.send');
    Route::post('account/delete', [AccountController::class, 'destroy'])->middleware('throttle:6,1,limit8')->name('account.destroy');
    Route::view('profile', 'profile')->middleware('listener:verified')->name('profile');
    Route::post('account', [AccountController::class, 'update'])->middleware(['listener:verified', 'throttle:10,1,limit9'])->name('account.update');
});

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
        Route::post('password', [AuthController::class, 'updatePassword'])->middleware('throttle:6,1,limit10')->name('password.update');

        // Who may open each page: App\Support\Permissions.
        foreach (array_keys(Permissions::PAGES) as $page) {
            Route::view($page, "admin.$page")->middleware("staff.page:$page")->name($page);
        }

        // The upload page became the lecture editor.
        Route::get('tracks-upload', fn () => redirect()->route('admin.lecture-editor'));

        // Lectures: same addresses as the other catalog items, so the admin tables work unchanged.
        Route::prefix('catalog/track')->name('lecture.')->group(function () {
            Route::post('/', [LectureController::class, 'save'])->name('store');
            Route::post('{code}', [LectureController::class, 'save']);
            Route::put('{code}', [LectureController::class, 'save'])->name('update');
            Route::delete('{code}', [LectureController::class, 'destroy'])->name('destroy');
            Route::post('{code}/restore', [LectureController::class, 'restore'])->name('restore');
            Route::delete('{code}/force', [LectureController::class, 'purge'])->name('purge');
        });

        Route::prefix('catalog/book')->name('book.')->group(function () {
            Route::post('/', [BookController::class, 'save'])->name('store');
            Route::put('{code}', [BookController::class, 'save'])->name('update');
            Route::delete('{code}', [BookController::class, 'destroy'])->name('destroy');
            Route::post('{code}/restore', [BookController::class, 'restore'])->name('restore');
            Route::delete('{code}/force', [BookController::class, 'purge'])->name('purge');
        });

        Route::controller(CommentController::class)->prefix('catalog/comment/{id}')->whereNumber('id')->group(function () {
            Route::put('/', 'moderate');
            Route::delete('/', 'moderate');
            Route::post('restore', 'moderate');
            Route::delete('force', 'moderate');
        });

        Route::put('catalog/user/{user}', [ModerationController::class, 'listener'])->whereNumber('user');
        Route::delete('catalog/user/{user}', [ModerationController::class, 'destroyListener'])->whereNumber('user');
        Route::match(['post', 'delete'], 'words', [ModerationController::class, 'word']);
        Route::post('warnings', [ModerationController::class, 'warn']);

        // Settings, homepage lists and curated collections. The controllers check the role.
        Route::put('settings/{section}', [SettingController::class, 'update'])
            ->whereIn('section', [...\App\Support\Shared::SECTIONS, 'featured']);
        Route::delete('settings/featured', [SettingController::class, 'resetFeatured']);
        Route::controller(OfficialCollectionController::class)->prefix('collections')->group(function () {
            Route::post('/', 'store');
            Route::post('{collection}/toggle', 'toggle')->whereNumber('collection');
            Route::delete('{collection}', 'destroy')->whereNumber('collection');
        });

        // Topics, sheikhs and series. The controller checks what the role and owner allow.
        Route::prefix('catalog/{kind}')->whereIn('kind', ['genre', 'artist', 'album'])->name('catalog.')->group(function () {
            Route::post('/', [CatalogController::class, 'store'])->name('store');
            Route::put('{code}', [CatalogController::class, 'update'])->name('update');
            Route::delete('{code}', [CatalogController::class, 'destroy'])->name('destroy');
            Route::post('{code}/restore', [CatalogController::class, 'restore'])->name('restore');
            Route::delete('{code}/force', [CatalogController::class, 'purge'])->name('purge');
        });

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
