<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Api\PortfolioController;
use App\Http\Controllers\Api\PortfolioImageController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\TestimonialController;


// API health check
Route::get('/health', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'Photography Website API is working!',
    ]);
});


/*
|--------------------------------------------------------------------------
| PUBLIC routes (anyone can use these)
|--------------------------------------------------------------------------
*/

// PACKAGES: active only
Route::get('/packages', [PackageController::class, 'index']);
Route::get('/packages/{id}', [PackageController::class, 'show']);

// PORTFOLIO: published only
Route::get('/portfolios', [PortfolioController::class, 'index']);
Route::get('/portfolios/{id}', [PortfolioController::class, 'show']);

// TESTIMONIALS: approved only
Route::get('/testimonials', [TestimonialController::class, 'index']);
Route::get('/testimonials/{id}', [TestimonialController::class, 'show']);

// Customers submit a testimonial (stays "pending" until the admin approves it).
// throttle:5,1 = max 5 submissions per minute per IP, to stop spam.
Route::post('/testimonials', [TestimonialController::class, 'store'])
    ->middleware('throttle:5,1');


/*
|--------------------------------------------------------------------------
| ADMIN routes (need the X-Admin-Key header, see EnsureAdmin middleware)
| URL example: POST /api/admin/packages
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware('admin')->group(function () {

    // Dashboard: all the numbers and lists for the admin home screen
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Packages
    Route::get('/packages', [PackageController::class, 'adminIndex']);
    Route::post('/packages', [PackageController::class, 'store']);
    Route::put('/packages/{id}', [PackageController::class, 'update']);
    Route::delete('/packages/{id}', [PackageController::class, 'destroy']);

    // Portfolio
    Route::get('/portfolios', [PortfolioController::class, 'adminIndex']);
    Route::post('/portfolios', [PortfolioController::class, 'store']);
    Route::put('/portfolios/{id}', [PortfolioController::class, 'update']);
    Route::delete('/portfolios/{id}', [PortfolioController::class, 'destroy']);

    // Portfolio photos (upload, remove, choose cover)
    Route::post('/portfolios/{id}/images', [PortfolioImageController::class, 'store']);
    Route::delete('/portfolios/{id}/images/{imageId}', [PortfolioImageController::class, 'destroy']);
    Route::put('/portfolios/{id}/cover', [PortfolioImageController::class, 'setCover']);

    // Testimonials (approve / reject = update status)
    Route::get('/testimonials', [TestimonialController::class, 'adminIndex']);
    Route::put('/testimonials/{id}', [TestimonialController::class, 'update']);
    Route::delete('/testimonials/{id}', [TestimonialController::class, 'destroy']);
});
