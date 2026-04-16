<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ContainerController;

// Group route untuk containers
Route::prefix('containers')->group(function () {
    Route::get('/', [ContainerController::class, 'index']);
    Route::post('/', [ContainerController::class, 'store']);
    Route::get('/search', [ContainerController::class, 'search']); // Harus di atas {id}
    
    Route::get('/{id}/logs', [ContainerController::class, 'logs']);
    Route::patch('/{id}/archive', [ContainerController::class, 'archive']);
    Route::delete('/{id}', [ContainerController::class, 'destroy']);
});