<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});

Route::get('/services', function () {
    return view('services');
});

Route::get('/packages', function () {
    return view('packages');
});

Route::get('/testimonials', function () {
    return view('testimonials');
});
