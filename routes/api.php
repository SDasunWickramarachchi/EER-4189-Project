<?php

use App\Http\Controllers\Api\Admin\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware(['throttle:10,1', 'firebase.admin']);

    Route::middleware('firebase.admin')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
    });
});