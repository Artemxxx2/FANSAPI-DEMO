<?php

use App\Http\Controllers\StripePaymentController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');
Route::get('/stripe', [StripePaymentController::class, 'show'])->name('stripe');
Route::post('/stripe/checkout', [StripePaymentController::class, 'checkout'])->name('stripe.checkout');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
