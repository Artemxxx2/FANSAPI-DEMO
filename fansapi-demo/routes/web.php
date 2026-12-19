<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\StripePaymentController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');
Route::get('/stripe', [StripePaymentController::class, 'show'])->name('stripe');
Route::post('/stripe/checkout', [StripePaymentController::class, 'checkout'])->name('stripe.checkout');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/payments/{payment}/refund', [AdminDashboardController::class, 'refund'])->name('payments.refund');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    });
});

require __DIR__.'/settings.php';
