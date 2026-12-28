<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\BikeController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\ShareImageController;
use App\Http\Controllers\TwoFactorController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', GalleryController::class)->name('home');
Route::get('/@{user:username}', GalleryController::class)->name('profile');
Route::get('/bikes/{bike}', [BikeController::class, 'show'])->whereNumber('bike')->name('bikes.show');
Route::view('/developers', 'developers')->name('developers');

Route::withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])->group(function (): void {
    Route::get('/share/riders/{user:username}.jpg', [ShareImageController::class, 'profile'])->name('share.profile');
    Route::get('/share/bikes/{bike}.jpg', [ShareImageController::class, 'bike'])->whereNumber('bike')->name('share.bike');
});

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth', ['register' => false])->name('login');
    Route::view('/register', 'auth', ['register' => true])->name('register');
    Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:8,1');
    Route::view('/forgot-password', 'forgot-password')->name('password.request');
    Route::post('/forgot-password', [AccountController::class, 'sendResetLink'])->middleware('throttle:5,10,forgot')->name('password.email');
    Route::view('/reset-password/{token}', 'reset-password', headers: ['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer'])->name('password.reset');
    Route::post('/reset-password', [AccountController::class, 'resetPassword'])->middleware('throttle:8,1,reset')->name('password.update');
    Route::get('/two-factor', [TwoFactorController::class, 'challenge'])->name('challenge');
    Route::post('/two-factor', [TwoFactorController::class, 'verify'])->middleware('throttle:two-factor');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:5,10');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])->middleware('throttle:3,10,verification')->name('verification.send');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1,verify'])->name('verification.verify');
    Route::view('/settings', 'settings')->name('settings');
    Route::put('/settings', [AccountController::class, 'update'])->middleware('throttle:12,1');
    Route::get('/settings/security', [TwoFactorController::class, 'index'])->name('security');
    Route::put('/settings/security/password', [AccountController::class, 'password'])->name('security.password')->middleware('throttle:5,1,password');
    Route::post('/settings/security/setup', [TwoFactorController::class, 'start'])->name('security.start')->middleware('throttle:5,1,setup');
    Route::delete('/settings/security/setup', [TwoFactorController::class, 'cancel'])->name('security.cancel');
    Route::post('/settings/security', [TwoFactorController::class, 'update'])->middleware('throttle:5,1,security');
    Route::get('/settings/tokens', [ApiTokenController::class, 'index'])->name('tokens.index');
    Route::post('/settings/tokens', [ApiTokenController::class, 'store'])->name('tokens.store')->middleware('throttle:5,1,tokens');
    Route::delete('/settings/tokens/{token}', [ApiTokenController::class, 'destroy'])->name('tokens.destroy');
    Route::get('/bikes/create', [BikeController::class, 'create'])->name('bikes.create');
    Route::get('/bikes/{bike}/edit', [BikeController::class, 'edit'])->name('bikes.edit');
    Route::post('/bikes/check-photo', [BikeController::class, 'checkPhoto'])->middleware('throttle:24,1,bike-photo')->name('bikes.check-photo');
    Route::post('/bikes', [BikeController::class, 'save'])->name('bikes.store')->middleware('throttle:12,1');
    Route::put('/bikes/{bike}', [BikeController::class, 'save'])->name('bikes.update')->middleware('throttle:12,1');
    Route::delete('/bikes/{bike}', [BikeController::class, 'destroy'])->name('bikes.destroy');
});
