<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminTwoFactorController;
use App\Http\Controllers\StripePaymentController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');
Route::get('/stripe', [StripePaymentController::class, 'show'])->name('stripe');
Route::post('/stripe/checkout', [StripePaymentController::class, 'checkout'])
    ->middleware('throttle:10,1')
    ->name('stripe.checkout');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::get('/two-factor-challenge', [AdminAuthController::class, 'showTwoFactorChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [AdminAuthController::class, 'verifyTwoFactorChallenge'])->middleware('throttle:5,1')->name('two-factor.challenge.verify');

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/payments/{payment}/refund', [AdminDashboardController::class, 'refund'])->name('payments.refund');
        Route::post('/webhooks/{event}/retry', [AdminDashboardController::class, 'retryWebhook'])->name('webhooks.retry');
        Route::get('/two-factor', [AdminTwoFactorController::class, 'show'])->name('two-factor.show');
        Route::post('/two-factor/enable', [AdminTwoFactorController::class, 'enable'])->name('two-factor.enable');
        Route::post('/two-factor/confirm', [AdminTwoFactorController::class, 'confirm'])->name('two-factor.confirm');
        Route::delete('/two-factor', [AdminTwoFactorController::class, 'disable'])->name('two-factor.disable');
        Route::post('/two-factor/recovery-codes', [AdminTwoFactorController::class, 'regenerateRecoveryCodes'])->name('two-factor.recovery-codes');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    });
});

require __DIR__.'/settings.php';
