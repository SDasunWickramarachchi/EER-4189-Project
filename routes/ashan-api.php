<?php

// Loaded by AshanIntegrationServiceProvider with the "api" middleware and the /api prefix.
// (Hemal's routes live in their own file so teammates' routes/web.php stays untouched.)

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Api\PortfolioController;
use App\Http\Controllers\Api\PortfolioImageController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\TestimonialController;
use App\Http\Controllers\Api\ChatbotAdminController;
use App\Http\Controllers\Api\ChatbotPublicController;
use App\Http\Middleware\EnsureAdmin;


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


// CHATBOT (public): bot name + ACTIVE answers/flows, date check, save a chat turn.
// The log route is throttled (60 turns per minute per IP) so nobody can flood the database.
Route::get('/chatbot/config', [ChatbotPublicController::class, 'config']);
Route::get('/chatbot/availability', [ChatbotPublicController::class, 'availability'])->middleware('throttle:30,1');
Route::post('/chatbot/log', [ChatbotPublicController::class, 'log'])->middleware('throttle:60,1');


/*
|--------------------------------------------------------------------------
| ADMIN routes (need the admin key, see EnsureAdmin middleware)
| URL example: POST /api/admin/packages
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware(EnsureAdmin::class)->group(function () {

    // Dashboard summary: numbers and lists (counts, upcoming sessions, ...).
    // NOTE: the URL is /dashboard-summary on purpose. /api/admin/dashboard belongs to the
    // team's admin dashboard page (routes/web.php) and must not be shadowed by this route.
    Route::get('/dashboard-summary', [DashboardController::class, 'index']);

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
    Route::post('/testimonials/import-google', [TestimonialController::class, 'importGoogle'])->middleware('throttle:5,1');
    Route::post('/testimonials', [TestimonialController::class, 'adminStore']);
    Route::put('/testimonials/{id}', [TestimonialController::class, 'update']);
    Route::delete('/testimonials/{id}', [TestimonialController::class, 'destroy']);

    // Chatbot admin (Walisignhe's Chatbot Settings page)
    Route::prefix('chatbot')->group(function () {
        Route::get('/settings', [ChatbotAdminController::class, 'settings']);
        Route::put('/settings', [ChatbotAdminController::class, 'saveSettings']);
        Route::get('/stats', [ChatbotAdminController::class, 'stats']);

        Route::get('/conversations', [ChatbotAdminController::class, 'conversations']);
        Route::get('/conversations/{id}', [ChatbotAdminController::class, 'conversation']);
        Route::patch('/conversations/{id}', [ChatbotAdminController::class, 'updateConversation']);
        Route::delete('/conversations/{id}', [ChatbotAdminController::class, 'destroyConversation']);

        Route::get('/answers', [ChatbotAdminController::class, 'answers']);
        Route::post('/answers', [ChatbotAdminController::class, 'storeAnswer']);
        Route::put('/answers/{id}', [ChatbotAdminController::class, 'updateAnswer']);
        Route::patch('/answers/{id}/active', [ChatbotAdminController::class, 'setAnswerActive']);
        Route::delete('/answers/{id}', [ChatbotAdminController::class, 'destroyAnswer']);

        Route::get('/flows', [ChatbotAdminController::class, 'flows']);
        Route::post('/flows', [ChatbotAdminController::class, 'storeFlow']);
        Route::put('/flows/{id}', [ChatbotAdminController::class, 'updateFlow']);
        Route::patch('/flows/{id}/active', [ChatbotAdminController::class, 'setFlowActive']);
        Route::delete('/flows/{id}', [ChatbotAdminController::class, 'destroyFlow']);
    });
});
