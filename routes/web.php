<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/google/redirect', [AuthController::class, 'googleRedirect']);
Route::get('/auth/google/callback', [AuthController::class, 'googleCallback']);

// SPA Vue: semua rute lain dilayani view yang sama
Route::view('/{any?}', 'app')->where('any', '^(?!api|auth|sanctum|up|images|logos|build|storage).*$');
