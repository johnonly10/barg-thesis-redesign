<?php

use App\Http\Controllers\Shared\DataPrivacyController;
use App\Http\Controllers\Shared\NotificationController;
use App\Http\Controllers\Shared\ReviewController;
use App\Http\Controllers\User\CheckoutController;
use App\Http\Controllers\User\FacilityReservationController;
use App\Http\Controllers\User\OrderController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Signed-in customers (students, employees and non-employees)
|--------------------------------------------------------------------------
| Loaded with the "auth", "verified" and AuthUser middleware.
*/

Route::controller(ProfileController::class)->group(function () {
    Route::get('/account-dashboard', 'dashboard')->name('user.index');
    Route::get('/user/profile', 'show')->name('user.profile');
    Route::get('/user/profile/edit/{id}', 'edit')->name('user.profile.edit');
    Route::put('/user/profile/update', 'update')->name('user.profile.update');
    Route::get('/user/profile-image/edit', 'editImage')->name('user.profile.image.edit');
    Route::put('/user/profile-image/update', 'updateImage')->name('user.profile.image.update');
    Route::delete('/user/profile-image/delete', 'destroyImage')->name('user.profile.image.delete');
    Route::get('/colleges/{college}/courses', 'collegeCourses')->name('colleges.courses');
});

Route::get('/data-privacy-notice', [DataPrivacyController::class, 'show'])->name('data-privacy.notice');
Route::match(['get', 'post'], '/data-privacy-notice/accept', [DataPrivacyController::class, 'accept'])->name('data-privacy.accept');

// Wishlist and reviews
Route::get('/wishlist', [WishlistController::class, 'index'])->name('user.wishlist');
Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])->name('user.wishlist.toggle');
Route::post('/reviews/products/{product}', [ReviewController::class, 'product'])->name('reviews.product');
Route::post('/reviews/facilities/{facility}', [ReviewController::class, 'facility'])->name('reviews.facility');

// Orders. A second click waits for the first one, and then finds an empty cart.
Route::controller(OrderController::class)->group(function () {
    Route::get('/account-order', 'index')->name('user.orders');
    Route::get('/account-order/{order_id}/details', 'show')->name('user.order.details');
    Route::get('/order-history', 'history')->name('user.order.history');
    Route::post('/user/order/{order_id}/rebook', 'rebook')->name('user.order.rebook');
});

Route::controller(CheckoutController::class)->group(function () {
    Route::get('/checkout', 'show')->name('cart.checkout');
    Route::post('/place-an-order', 'store')->block(10, 10)->name('cart.place.an.order');
    Route::get('/api/slots', 'availableSlots')->name('slots.available');
});

// Facility reservations
Route::controller(FacilityReservationController::class)->group(function () {
    Route::post('/reserve', 'reserve')->name('facility.reserve');
    Route::get('/user/checkout', 'checkout')->name('facility.checkout');
    Route::post('user/facilities/place-reservation', 'store')->block(10, 10)->name('user.facilities.placeReservation');
    Route::get('/user/reservations', 'index')->name('user.reservations');
    Route::get('/user/reservations/{payment_id}/details', 'show')->name('user.reservation_details');
    Route::get('/user/reservation-history', 'history')->name('user.reservations_history');
});

Route::controller(NotificationController::class)->prefix('notifications')->name('notifications.')->group(base_path('routes/notifications.php'));
