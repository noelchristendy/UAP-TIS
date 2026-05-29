<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContainerController;
use App\Http\Middleware\RoleMiddleware;

Route::prefix('v1')->group(function () {
    
    // Endpoint Autentikasi (Bebas diakses untuk login)
    Route::post('/login', [AuthController::class, 'login']);

    // Area Wajib Login (Token JWT harus disertakan)
    Route::middleware('auth:api')->group(function () {
        
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // Implementasi API Gateway (Semua request masuk ke prefix ini)
        Route::prefix('gateway/containers')->group(function () {
            
            // Akses Publik untuk yang sudah login (Admin & User)
            Route::get('/', [ContainerController::class, 'index']);
            Route::get('/search', [ContainerController::class, 'search']);
            Route::get('/{id}/logs', [ContainerController::class, 'logs']);

            // Akses Eksklusif Admin (Menggunakan RoleMiddleware)
            Route::middleware([RoleMiddleware::class.':admin'])->group(function () {
                Route::post('/', [ContainerController::class, 'store']);
                Route::patch('/{id}/archive', [ContainerController::class, 'archive']);
                Route::delete('/{id}', [ContainerController::class, 'destroy']);
            });
            
        });
    });
});