<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});

Route::get('/services', function () {
    return view('services');

});

Route::get('/booking', function () {
    return view('booking');
});

Route::get('/about', function () {
      return view('about');
});

Route::get('/admin', function () {
    return view('admin');
});

