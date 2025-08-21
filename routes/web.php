<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->file(public_path('index.html'));
});

Route::get('/dashboard', function () {
    return response()->file(public_path('dashboard.html'));
});

Route::fallback(function () {
    if (request()->is('api/*')) {
        return response()->json(['error' => 'API endpoint not found'], 404);
    }
    
    return response()->json(['error' => 'Not Found'], 404);
});
