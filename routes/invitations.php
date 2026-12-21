<?php

use App\Http\Controllers\Admin\ChannelSettingsController;
use App\Http\Controllers\Admin\DiningTableController;
use App\Http\Controllers\Admin\TableCategoryController;
use App\Http\Controllers\BookingInvitationController;
use App\Http\Controllers\PublicInvitationController;

// Public Invitation acceptance & food selection
Route::get('/invite/{token}', [PublicInvitationController::class, 'show'])->name('public.invitations.show');
Route::post('/invite/{token}', [PublicInvitationController::class, 'accept'])->name('public.invitations.accept');

// Authenticated Account Booking Invitations & Food Invoicing
Route::middleware(['auth', 'verified', 'noindex'])->prefix('account')->name('account.')->group(function () {
    Route::get('/bookings/{booking}/invitations', [BookingInvitationController::class, 'index'])->name('bookings.invitations.index');
    Route::post('/bookings/{booking}/invitations', [BookingInvitationController::class, 'store'])->name('bookings.invitations.store');
    Route::delete('/bookings/{booking}/invitations/{invitation}', [BookingInvitationController::class, 'destroy'])->name('bookings.invitations.destroy');
    Route::post('/bookings/{booking}/invitations/{invitation}/suspend', [BookingInvitationController::class, 'suspend'])->name('bookings.invitations.suspend');
    Route::post('/bookings/{booking}/food-invoice', [BookingInvitationController::class, 'generateInvoice'])->name('bookings.food-invoice.store');
});

// Admin Dining Tables, Table Categories & Channel Settings
Route::middleware(['auth', 'verified', 'noindex', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::match(['post', 'put', 'delete'], '/dining-tables/images/{image}', [DiningTableController::class, 'destroyImage'])->name('dining-tables.images.destroy');
    Route::resource('dining-tables', DiningTableController::class)->except('show');
    Route::resource('table-categories', TableCategoryController::class);
    Route::post('/channels/settings', [ChannelSettingsController::class, 'update'])->name('channels.settings');
});
