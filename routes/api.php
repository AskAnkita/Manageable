<?php

use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\EventTypeController;
use Illuminate\Support\Facades\Route;

/*
| The public booking API. Every route is authenticated by an API credential
| (client ID + secret) issued from the dashboard, and is scoped to the account
| that credential belongs to — a key can never read or write another account.
*/

Route::middleware(['api.credential', 'throttle:120,1'])->prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/event-types', [EventTypeController::class, 'index'])->name('event-types.index');
    Route::get('/event-types/{slug}', [EventTypeController::class, 'show'])->name('event-types.show');
    Route::get('/event-types/{slug}/slots', [EventTypeController::class, 'slots'])->name('event-types.slots');

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::delete('/bookings/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');
});
