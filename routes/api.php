<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\TicketController;
use Illuminate\Support\Facades\Route;

/*
| REST API v1 — autentikasi Bearer token (Laravel Sanctum).
| Dokumentasi lengkap: docs/developer/api.md
*/
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/auth/token', [AuthController::class, 'token'])->middleware('throttle:login')->name('auth.token');
    // Webhook gateway: diverifikasi dengan HMAC, bukan token user.
    Route::post('/payments/callback/{gateway}', [PaymentController::class, 'callback'])->middleware('throttle:public')->name('payments.callback');

    Route::middleware(['auth:sanctum', 'active', 'maintenance', 'throttle:api', 'module:core-api'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::delete('/auth/token', [AuthController::class, 'revoke'])->name('auth.revoke');

        Route::get('/services', [CatalogController::class, 'services'])->middleware('can:services.view')->name('services');
        Route::get('/services/{service}', [CatalogController::class, 'service'])->middleware('can:services.view')->name('services.show');
        Route::get('/availability', [CatalogController::class, 'availability'])->middleware('can:schedules.view')->name('availability');
        Route::post('/quote', [CatalogController::class, 'quote'])->middleware('can:bookings.create')->name('quote');

        Route::get('/bookings', [BookingController::class, 'index'])->middleware('can:bookings.view')->name('bookings.index');
        Route::post('/bookings', [BookingController::class, 'store'])->middleware('can:bookings.create')->name('bookings.store');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->middleware('can:bookings.view')->name('bookings.show');
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->middleware(['can:bookings.cancel', 'module:core-refund'])->name('bookings.cancel');
        Route::post('/bookings/{booking}/reschedule', [BookingController::class, 'reschedule'])->middleware(['can:bookings.reschedule', 'module:core-refund'])->name('bookings.reschedule');
        Route::post('/bookings/{booking}/refunds', [BookingController::class, 'refund'])->middleware(['can:refunds.request', 'module:core-refund'])->name('bookings.refund');

        Route::post('/bookings/{booking}/payments', [PaymentController::class, 'store'])->middleware(['can:payments.create', 'module:core-payment'])->name('payments.store');
        Route::get('/payments/{payment:reference}', [PaymentController::class, 'show'])->middleware('can:payments.view')->name('payments.show');

        Route::post('/bookings/{booking}/tickets', [TicketController::class, 'issue'])->middleware(['can:tickets.issue', 'module:core-ticketing'])->name('tickets.issue');
        Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->middleware('can:tickets.view')->name('tickets.show');
        Route::post('/tickets/validate', [TicketController::class, 'validateToken'])->middleware(['can:tickets.validate', 'module:core-ticketing'])->name('tickets.validate');

        Route::get('/customers', [CustomerController::class, 'index'])->middleware('can:customers.view')->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'store'])->middleware('can:customers.manage')->name('customers.store');
    });
});
