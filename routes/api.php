<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Support\Facades\Route;

// Auth routes (require tenant header but not authentication)
Route::middleware([ResolveTenant::class])->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);
});

// Protected routes (require both tenant header and authentication)
Route::middleware(['auth:sanctum', ResolveTenant::class])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Products
    Route::apiResource('products', ProductController::class);

    // Customers
    Route::apiResource('customers', CustomerController::class);

    // Orders
    Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show']);
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('/daily-sales', [ReportController::class, 'dailySales']);
        Route::get('/top-selling-products', [ReportController::class, 'topSellingProducts']);
        Route::get('/low-stock-products', [ReportController::class, 'lowStockProducts']);
    });

    Route::get('/dashboard-stats', function() {
        return [
            'products' => \App\Models\Product::count(),
            'customers' => \App\Models\Customer::count(),
            'orders' => \App\Models\Order::count(),
        ];
    });
});
