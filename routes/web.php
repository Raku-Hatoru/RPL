<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffApiController;

// Default redirect to help testing quickly
Route::get('/', function () {
    return redirect('/pak-raden/1/dine-in');
});

// Customer Routes (Public)
Route::post('/order/checkout', [CustomerController::class, 'checkout'])->name('order.checkout');

// Staff Authentication Routes
Route::get('/staff', [StaffController::class, 'showLogin'])->name('login');
Route::post('/staff/login', [StaffController::class, 'login'])->name('staff.login');
Route::post('/staff/logout', [StaffController::class, 'logout'])->name('staff.logout');

// Staff Dashboard & API Routes (Protected)
Route::middleware(['auth'])->group(function () {
    Route::get('/staff/dashboard', [StaffController::class, 'dashboard'])->name('staff.dashboard');
    Route::get('/staff/menu', [StaffController::class, 'menu'])->name('staff.menu');
    
    // API endpoints for dashboard operations (polled & triggered via Fetch API)
    Route::get('/api/staff/orders', [StaffApiController::class, 'getOrders'])->name('api.staff.orders');
    Route::post('/api/staff/orders/{order}/status', [StaffApiController::class, 'updateStatus'])->name('api.staff.orders.status');
    Route::post('/api/staff/orders/{order}/pay', [StaffApiController::class, 'markAsPaid'])->name('api.staff.orders.pay');
    Route::post('/api/staff/products/{product}/toggle-availability', [StaffApiController::class, 'toggleProductAvailability'])->name('api.staff.products.toggle');
});

// Customer menu routes use broad path parameters, so keep them after fixed staff/API routes.
Route::get('/{app_id}/{tableNumber}/{mode}/order/{order}', [CustomerController::class, 'orderStatus'])->name('customer.order_status');
Route::get('/{app_id}/{tableNumber}/{mode}', [CustomerController::class, 'menu'])->name('customer.menu');
