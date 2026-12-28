<?php

use App\Http\Controllers\Api\BikeController;
use App\Http\Middleware\CheckAccessToken;
use App\Http\Middleware\RequireVerifiedEmail;
use App\Http\Resources\ProfileResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', RequireVerifiedEmail::class])->name('api.')->group(function (): void {
    Route::middleware([CheckAccessToken::using('read'), 'throttle:60,1,api-read'])->group(function (): void {
        Route::apiResource('bikes', BikeController::class)->only('index', 'show');
        Route::get('profiles/{user:username}', fn (User $user): ProfileResource => new ProfileResource($user))->name('profiles.show');
        Route::get('me', fn (Request $request): ProfileResource => new ProfileResource($request->user()))->name('me');
    });

    Route::apiResource('bikes', BikeController::class)->only('store', 'update', 'destroy')
        ->middleware([CheckAccessToken::using('write'), 'throttle:12,1']);
});
