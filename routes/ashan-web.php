<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pages written by Hemal (loaded by AshanIntegrationServiceProvider)
|--------------------------------------------------------------------------
| The two admin pages use Walisignhe's layout (layouts.admin). Their menu
| entries already exist in her sidebar: "Portfolio" and "Reviews".
*/

Route::get('/packages', function () {
    return view('packages');
});

Route::get('/testimonials', function () {
    return view('testimonials');
});

Route::get('/admin/portfolio', function () {
    return view('admin.portfolio');
});

Route::get('/admin/reviews', function () {
    return view('admin.reviews');
});

// Walisignhe's Chatbot Settings page. Her own routes/web.php normally defines this URL; this copy only
// exists so the page opens in a project that does not have her route yet. It needs her view file
// (resources/views/admin/chatbot-settings.blade.php) and does nothing when that file is missing.
if (view()->exists('admin.chatbot-settings')) {
    Route::get('/admin/chatbot-settings', function () {
        return view('admin.chatbot-settings');
    });
}
