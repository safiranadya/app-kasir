<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\StockLogController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('api.auth')->group(function (): void {
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{category}', [CategoryController::class, 'show']);

    Route::get('/menus', [MenuController::class, 'index']);
    Route::get('/menus/{menu}', [MenuController::class, 'show']);

    Route::middleware('role:admin,kasir')->group(function (): void {
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
        Route::post('/orders/{order}/pay', [OrderController::class, 'pay']);
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
    });

    Route::middleware('role:admin')->group(function (): void {
        Route::post('/menus/{menu}/stock', [MenuController::class, 'addStock']);
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);
        Route::get('/stock-logs', [StockLogController::class, 'index']);
    });
});
