<?php

use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\Shared\AboutController;
use App\Http\Controllers\Shared\ContactController;
use App\Http\Controllers\Shared\DocumentController;
use App\Http\Controllers\Shared\HomeController;
use App\Http\Controllers\Shared\SearchController;
use App\Http\Controllers\Shared\ShopController;
use App\Http\Controllers\User\CartController;
use App\Http\Controllers\User\CheckoutController;
use App\Http\Controllers\User\FacilityController;
use App\Http\Middleware\AuthAdmin;
use App\Http\Middleware\AuthUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public pages and authentication
|--------------------------------------------------------------------------
| Signed-in customers: routes/user.php. Admin panel: routes/admin.php.
*/

Auth::routes(['verify' => true]);

Route::get('auth/google', [SocialAuthController::class, 'redirectToGoogle'])->name('google-auth');
Route::get('auth/google/callback', [SocialAuthController::class, 'handleGoogleCallback'])->name('google-auth-callback');

Route::get('/', [HomeController::class, 'index'])->name('home.index');
Route::get('/about-us', [AboutController::class, 'index'])->name('about.index');
Route::get('/contact-us', [ContactController::class, 'create'])->name('home.contact');
Route::post('/contact-us', [ContactController::class, 'store'])->name('home.contact.store');
Route::get('/search', SearchController::class)->name('home.search');

Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{product_slug}/quick-view', [ShopController::class, 'quickView'])->name('shop.product.quick-view');
Route::get('/shop/{product_slug}', [ShopController::class, 'show'])->name('shop.product.details');

Route::get('/facilities/compare', [FacilityController::class, 'compare'])->name('facilities.compare');
Route::get('/user/facilities', [FacilityController::class, 'index'])->name('user.facilities.index');
Route::get('/user/facilities/{slug}', [FacilityController::class, 'show'])->name('user.facilities.details');

Route::controller(CartController::class)->prefix('cart')->group(function () {
    Route::get('/', 'index')->name('cart.index');
    Route::get('/drawer', 'drawer')->name('cart.drawer');
    Route::post('/coupon', 'applyCoupon')->middleware('throttle:20,1')->name('cart.coupon.apply');
    Route::delete('/coupon', 'removeCoupon')->name('cart.coupon.remove');
    Route::post('/add', 'store')->name('cart.add');
    Route::put('/qty/increase/{rowId}', 'increase');
    Route::put('/qty/decrease/{rowId}', 'decrease');
    Route::put('/update-variant/{rowId}', 'updateVariant')->name('cart.item.updateVariant');
    Route::delete('/remove/{rowId}', 'destroy')->name('cart.item.remove');
    Route::delete('/clear', 'clear')->name('cart.empty');
});
Route::get('/order-confirmation', [CheckoutController::class, 'confirmation'])->name('cart.order.confirmation');

Route::middleware('auth')->group(function () {
    Route::get('/password/set', [PasswordController::class, 'create'])->name('password.set');
    Route::post('/password/set', [PasswordController::class, 'store']);

    // Private files of a reservation, for staff and for the customer who sent them.
    Route::controller(DocumentController::class)->prefix('documents')->name('documents.')->group(function () {
        Route::get('/qualifications/{qualification}', 'qualification')->name('qualification');
        Route::get('/discount-proofs/{discount}', 'discountProof')->name('discount-proof');
        Route::get('/payments/{payment}/discount-proof', 'paymentProof')->name('payment-proof');
    });
});

Route::middleware(['auth', 'verified', AuthUser::class])->group(base_path('routes/user.php'));
Route::middleware(['auth', AuthAdmin::class])->prefix('admin')->group(base_path('routes/admin.php'));
