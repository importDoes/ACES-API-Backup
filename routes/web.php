<?php

use Illuminate\Support\Facades\Route;

// React application entry point
Route::get('/', function () {
    return view('welcome');
});

// React frontend routes fallback
Route::get('/{any}', function () {
    return view('welcome');
})->where('any', '.*');
