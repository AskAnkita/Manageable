<?php

use App\Http\Controllers\ApiCredentialController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailTemplateController;
use App\Http\Controllers\EventTypeController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\SettingsController;
use App\Models\EventType;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $demoEventType = EventType::with('user')->oldest('id')->first();

    return view('welcome', [
        'demoBookingUrl' => $demoEventType
            ? route('booking.show', ['user' => $demoEventType->user, 'eventType' => $demoEventType->slug])
            : null,
    ]);
})->name('home');

Route::view('/pricing', 'marketing.pricing')->name('pricing');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
| The owner's dashboard. v1 has no staff or admin roles: an account is a single
| owner, and every query inside this group is scoped to their own rows.
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');

    Route::resource('event-types', EventTypeController::class)->except('show');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/settings/availability', [SettingsController::class, 'updateAvailability'])
        ->name('settings.availability.update');
    Route::get('/settings/branding', [SettingsController::class, 'editBranding'])
        ->name('settings.branding.edit');
    Route::post('/settings/branding', [SettingsController::class, 'updateBranding'])
        ->name('settings.branding.update');

    /*
    | The confirmation email editor. `preview` renders the saved template into
    | the editor's frame, `preview/draft` renders the form as it stands without
    | saving, and `test` posts the same form to send one to the owner.
    */
    Route::get('/settings/email-template', [EmailTemplateController::class, 'edit'])
        ->name('settings.email-template.edit');
    Route::post('/settings/email-template', [EmailTemplateController::class, 'update'])
        ->name('settings.email-template.update');
    Route::get('/settings/email-template/preview', [EmailTemplateController::class, 'preview'])
        ->name('settings.email-template.preview');
    Route::post('/settings/email-template/preview', [EmailTemplateController::class, 'previewDraft'])
        ->name('settings.email-template.preview.draft');
    Route::post('/settings/email-template/test', [EmailTemplateController::class, 'test'])
        ->middleware('throttle:6,1')
        ->name('settings.email-template.test');

    Route::get('/developers', [ApiCredentialController::class, 'index'])->name('api-credentials.index');
    Route::post('/developers', [ApiCredentialController::class, 'store'])->name('api-credentials.store');
    Route::delete('/developers/{apiCredential}', [ApiCredentialController::class, 'destroy'])
        ->name('api-credentials.destroy');
});

Route::get('/book/{user}/{eventType:slug}', [PublicBookingController::class, 'show'])
    ->name('booking.show')
    ->scopeBindings();

Route::post('/book/{user}/{eventType:slug}', [PublicBookingController::class, 'store'])
    ->name('booking.store')
    ->scopeBindings();

Route::get('/booked/{booking:cancel_token}', [PublicBookingController::class, 'confirmed'])
    ->name('booking.confirmed');
