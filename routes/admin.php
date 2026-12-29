<?php

use App\Http\Controllers\Admin\AddonController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CollegeController;
use App\Http\Controllers\Admin\ContactController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\ConversionReportController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DiscountController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\FacilityReportController;
use App\Http\Controllers\Admin\FacilityReservationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PositionController;
use App\Http\Controllers\Admin\ProductAttributeController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\ReportCenterController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReportPdfController;
use App\Http\Controllers\Admin\ReservationCalendarController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SignatureController;
use App\Http\Controllers\Admin\SlideController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Shared\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel (admins and directors)
|--------------------------------------------------------------------------
| Loaded with the "auth" and AuthAdmin middleware and the "/admin" prefix.
*/

Route::get('/', [DashboardController::class, 'index'])->name('admin.index');
Route::get('/categories', [CategoryController::class, 'index'])->name('admin.categories');
Route::get('/category/add', [CategoryController::class, 'create'])->name('admin.category.add');
Route::post('/category/store', [CategoryController::class, 'store'])->name('admin.category.store');
Route::get('/category/edit/{id}', [CategoryController::class, 'edit'])->name('admin.category.edit');
Route::put('/category/update', [CategoryController::class, 'update'])->name('admin.category.update');
Route::delete('/category/{id}/archive', [CategoryController::class, 'archive'])->name('admin.category.archive');
Route::get('/archived-categories', [CategoryController::class, 'archived'])->name('admin.archived-categories');
Route::put('/categories/{id}/restore', [CategoryController::class, 'restore'])->name('admin.category.restore');

Route::get('/search', SearchController::class)->name('admin.search');

// api
Route::get('/api/dashboard-data', [DashboardController::class, 'data'])->name('admin.api.dashboard-data');
Route::get('/api/months', [DashboardController::class, 'months'])->name('admin.api.months');
Route::get('/api/weeks', [DashboardController::class, 'weeks'])->name('admin.api.weeks');

Route::get('/profile', [AdminProfileController::class, 'show'])->name('admin.profile.index');
Route::put('/profile/update', [AdminProfileController::class, 'update'])->name('admin.profile.update');
Route::put('/phone/update', [AdminProfileController::class, 'updatePhone'])->name('admin.phone.update');
Route::post('/profile/update-image', [AdminProfileController::class, 'updateImage'])->name('admin.profile.update-image');

Route::get('/facilities', [FacilityController::class, 'index'])->name('admin.facilities.index');
Route::get('/facility/create', [FacilityController::class, 'create'])->name('admin.facility.create');
Route::post('/facility/store', [FacilityController::class, 'store'])->name('admin.facilities.store');
Route::get('/facility/edit/{id}', [FacilityController::class, 'edit'])->name('admin.facilities.edit');
Route::get('/facility/{facility}/details', [FacilityController::class, 'show'])->name('admin.facilities.show');
Route::patch('/facility/{facility}/status', [FacilityController::class, 'updateStatus'])->name('admin.facilities.status');
Route::put('/facility/update/{id}', [FacilityController::class, 'update'])->name('admin.facilities.update');

Route::get('/facilities/dashboard', [FacilityController::class, 'dashboard'])->name('admin.facilities.dashboard');

Route::get('/facility/reports', [FacilityReportController::class, 'index'])->name('admin.facility.reports');
Route::get('/facilities/reports/data', [FacilityReportController::class, 'data'])->name('admin.facility.reports.data');
Route::get('/facilities/reports/filter-options', [FacilityReportController::class, 'filterOptions'])->name('admin.facility.reports.filter-options');
Route::get('/facilities/reports/summary', [FacilityReportController::class, 'summary'])->name('admin.facility.reports.summary');

Route::get('/facility/reports/download-facility-pdf', [FacilityReportController::class, 'download'])->name('admin.facility.reports.downloadFacilityPdf');

// archive routes
Route::get('/facility/archive/show', [FacilityController::class, 'archived'])->name('admin.facilities.archive.index');
Route::delete('/facility/{id}/archive', [FacilityController::class, 'archive'])->name('admin.facilities.archive');
Route::post('/facility/restore', [FacilityController::class, 'restore'])->name('admin.facility.restore');

Route::resource('discounts', DiscountController::class)->except(['show', 'destroy']);

Route::put('discounts/{discount}/archive', [DiscountController::class, 'archive'])->name('discounts.archive');
Route::get('discounts/archived', [DiscountController::class, 'archived'])->name('discounts.archived');
Route::put('discounts/{discount}/restore', [DiscountController::class, 'restore'])->name('discounts.restore');
Route::post('discounts/restore-bulk', [DiscountController::class, 'restoreBulk'])->name('discounts.restore.bulk');

Route::resource('promotions', PromotionController::class)->except(['show', 'destroy'])->names('admin.promotions');
Route::put('promotions/{promotion}/toggle', [PromotionController::class, 'toggle'])->name('admin.promotions.toggle');
Route::get('/reviews', [ReviewController::class, 'index'])->name('admin.reviews');
Route::put('/reviews/{review}/toggle', [ReviewController::class, 'toggle'])->name('admin.reviews.toggle');
Route::get('/reports/conversions', ConversionReportController::class)->name('admin.reports.conversions');

// Admin notification routes
Route::controller(NotificationController::class)->prefix('notifications')->name('admin.notifications.')->group(base_path('routes/notifications.php'));

Route::get('/products', [ProductController::class, 'index'])->name('admin.products');
Route::get('/products/export', [ProductController::class, 'export'])->name('admin.products.export');
Route::post('/products/bulk', [ProductController::class, 'bulk'])->name('admin.products.bulk');
Route::get('/product/{product}/details', [ProductController::class, 'show'])->name('admin.products.show');
Route::get('/stock', [StockController::class, 'index'])->name('admin.stock.index');
Route::post('/product/{product}/stock', [StockController::class, 'store'])->name('admin.stock.store');
Route::get('/product/add', [ProductController::class, 'create'])->name('admin.product.add');
Route::post('/product/store', [ProductController::class, 'store'])->name('admin.product.store');
Route::get('/product/edit/{id}', [ProductController::class, 'edit'])->name('admin.product.edit');
Route::put('/product/update', [ProductController::class, 'update'])->name('admin.product.update');
Route::delete('/product/{id}/archived', [ProductController::class, 'archive'])->name('admin.product.archive');
Route::get('/archived-products', [ProductController::class, 'archived'])->name('admin.archived-products');
Route::post('/product/restore', [ProductController::class, 'restore'])->name('admin.product.restore');
Route::get('/products/search', [ProductController::class, 'search'])->name('admin.products.search');

Route::get('/product-attributes', [ProductAttributeController::class, 'index'])->name('admin.product-attributes');
Route::get('/product-attribute/add', [ProductAttributeController::class, 'create'])->name('admin.product-attribute-add');
Route::post('/product-attributes/store', [ProductAttributeController::class, 'store'])->name('admin.product.attribute.store');
Route::get('/product-attribute/edit/{id}', [ProductAttributeController::class, 'edit'])->name('admin.product.attribute.edit');
Route::put('/product-attribute/update', [ProductAttributeController::class, 'update'])->name('admin.product.attribute.update');

Route::put('product-attribute/archive/{id}', [ProductAttributeController::class, 'archive'])->name('admin.product-attribute.archive');
Route::get('archived-product-attributes', [ProductAttributeController::class, 'archived'])->name('admin.archived-attributes');
Route::put('product-attribute/restore/{id}', [ProductAttributeController::class, 'restore'])->name('admin.product-attribute.restore');
Route::get('/admin/archived-variants', [ProductVariantController::class, 'archived'])
    ->name('admin.archived-variants');

Route::put('/variant/restore/{id}', [ProductVariantController::class, 'restore'])
    ->name('admin.variant.restore');

Route::get('/orders', [OrderController::class, 'index'])->name('admin.orders');
Route::get('/order/{order_id}/details', [OrderController::class, 'show'])->name('admin.order.details');
Route::put('/order/update-status', [OrderController::class, 'updateStatus'])->name('admin.order.status.update');
Route::post('/order/{order_id}/complete-payment', [OrderController::class, 'completePayment'])->name('admin.order.complete-payment');
Route::get('/order/{order}/receipt-pdf', [OrderController::class, 'receipt'])->name('admin.order-receipt.pdf');

Route::get('/facilities/reservations', [FacilityReservationController::class, 'index'])->name('admin.facilities.reservations');
Route::get('/facilities/calendar', [ReservationCalendarController::class, 'index'])->name('admin.facilities.calendar');
Route::get('/facilities/calendar/data', [ReservationCalendarController::class, 'data'])->name('admin.facilities.calendar.data');
Route::get('/facilities/reservations/{id}', [FacilityReservationController::class, 'show'])->name('admin.facilities.reservations.show');
Route::patch('/facilities/reservations/{reservation}/status', [FacilityReservationController::class, 'update'])->name('admin.facilities.reservations.update');
Route::patch('/facilities/reservations/qualification/{id}/status', [FacilityReservationController::class, 'updateQualification'])->name('admin.facilities.reservations.qualification.update');
Route::put('/addon-payments/{id}', [FacilityReservationController::class, 'updateAddonPayment'])
    ->name('admin.addon-payments.update');

Route::get('/slide', [SlideController::class, 'index'])->name('admin.slides');
Route::get('/slide/add', [SlideController::class, 'create'])->name('admin.slide.add');
Route::post('/slide/store', [SlideController::class, 'store'])->name('admin.slide.store');
Route::get('/slide/{id}/edit', [SlideController::class, 'edit'])->name('admin.slide.edit');
Route::put('/slide/update', [SlideController::class, 'update'])->name('admin.slide.update');
Route::delete('/slide/{id}/delete', [SlideController::class, 'destroy'])->name('admin.slide.delete');

Route::get('/contact', [ContactController::class, 'index'])->name('admin.contacts');
Route::delete('/contact/{id}/delete', [ContactController::class, 'destroy'])->name('admin.contact.delete');
Route::post('/contact/{id}/reply', [ContactController::class, 'reply'])->name('admin.contact.reply');

Route::get('/courses-by-college/{college}', [UserManagementController::class, 'coursesByCollege'])->name('admin.courses.by.college');
Route::get('/users', [UserManagementController::class, 'index'])->name('admin.users');
Route::get('/user/filter', [UserManagementController::class, 'filter'])->name('admin.users.filter');
Route::get('/user/search', [UserManagementController::class, 'search'])->name('admin.users.search');
Route::get('/users/{id}/edit', [UserManagementController::class, 'edit'])->name('admin.users.edit');
Route::put('/users/{id}/update', [UserManagementController::class, 'update'])->name('admin.users.update');
Route::get('/add', [UserManagementController::class, 'create'])->name('admin.users.add');
Route::post('/store', [UserManagementController::class, 'store'])->name('admin.users.store');

// College routes
Route::get('/admin/colleges', [CollegeController::class, 'index'])->name('admin.colleges.index');
Route::get('/admin/college/create', [CollegeController::class, 'create'])->name('admin.colleges.create');
Route::post('/admin/colleges', [CollegeController::class, 'store'])->name('admin.colleges.store');
Route::get('/colleges/{id}/edit', [CollegeController::class, 'edit'])->name('admin.colleges.edit');
Route::put('/colleges/{id}', [CollegeController::class, 'update'])->name('admin.colleges.update');
Route::delete('/admin/colleges/{id}', [CollegeController::class, 'destroy'])->name('admin.colleges.destroy');
Route::get('/admin/colleges/archive', [CollegeController::class, 'archive'])->name('admin.colleges.archive');
Route::patch('/admin/colleges/{id}/restore', [CollegeController::class, 'restore'])->name('admin.colleges.restore');
Route::delete('/admin/colleges/{id}/force-delete', [CollegeController::class, 'forceDelete'])->name('admin.colleges.force-delete');

// Courses Routes
Route::get('courses', [CourseController::class, 'index'])->name('admin.courses.index');
Route::get('courses/create', [CourseController::class, 'create'])->name('admin.courses.create');
Route::post('courses', [CourseController::class, 'store'])->name('admin.courses.store');
Route::get('courses/{course}/edit', [CourseController::class, 'edit'])->name('admin.courses.edit');
Route::put('courses/{course}', [CourseController::class, 'update'])->name('admin.courses.update');
Route::delete('/courses/{id}', [CourseController::class, 'destroy'])->name('admin.courses.destroy');
Route::get('/courses/archive', [CourseController::class, 'archive'])->name('admin.courses.archive');
Route::patch('/courses/{id}/restore', [CourseController::class, 'restore'])->name('admin.courses.restore');
Route::delete('/courses/{id}/force-delete', [CourseController::class, 'forceDelete'])->name('admin.courses.force-delete');

// Position Routes
Route::get('positions', [PositionController::class, 'index'])->name('positions.index');
Route::get('positions/create', [PositionController::class, 'create'])->name('positions.create');
Route::post('positions', [PositionController::class, 'store'])->name('positions.store');
Route::get('positions/{position}/edit', [PositionController::class, 'edit'])->name('positions.edit');
Route::put('positions/{position}', [PositionController::class, 'update'])->name('positions.update');
Route::patch('positions/{position}', [PositionController::class, 'update'])->name('positions.update.partial');
Route::delete('positions/{position}', [PositionController::class, 'destroy'])->name('positions.destroy');
Route::get('positions/archive', [PositionController::class, 'archive'])->name('positions.archive');
Route::post('positions/{id}/restore', [PositionController::class, 'restore'])->name('positions.restore');
Route::delete('positions/{id}/force-delete', [PositionController::class, 'forceDelete'])->name('positions.forceDelete');

// Addons
Route::get('addons', [AddonController::class, 'index'])->name('admin.addons');
Route::get('addons/create', [AddonController::class, 'create'])->name('admin.addons.create');
Route::post('addons', [AddonController::class, 'store'])->name('admin.addons.store');
Route::get('/addons/{id}/edit', [AddonController::class, 'edit'])->name('admin.addons.edit');
Route::put('/addons/update/{id}', [AddonController::class, 'update'])->name('admin.addons.update');
Route::delete('/addons/{id}', [AddonController::class, 'destroy'])->name('admin.addons.destroy');

// Addon archive routes
Route::get('/addons/archive', [AddonController::class, 'archive'])->name('admin.addons.archive');
Route::patch('/addons/{id}/restore', [AddonController::class, 'restore'])->name('admin.addons.restore');
Route::delete('/addons/{id}/force-delete', [AddonController::class, 'forceDelete'])->name('admin.addons.force-delete');

//Validation for duplicate names in Addons
Route::get('/addons/get-names', [AddonController::class, 'names'])->name('admin.addons.getNames');

Route::controller(ReportCenterController::class)->prefix('report-center')->name('admin.report-center.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/{report}', 'show')->name('show');
    Route::get('/{report}/pdf', 'pdf')->name('pdf');
    Route::get('/{report}/csv', 'csv')->name('csv');
});

Route::get('/reports', [ReportController::class, 'sales'])->name('admin.reports');
Route::get('/report-user', [ReportController::class, 'users'])->name('admin.report-user');
Route::get('/report-product', [ReportController::class, 'products'])->name('admin.report-product');
Route::get('/admin/reports/product-list', [ReportController::class, 'productList'])->name('admin.report.product-list');
Route::get('/report-inventory', [ReportController::class, 'inventory'])->name('admin.report-inventory');
Route::get('/report-statements', [ReportController::class, 'billingStatements'])->name('admin.report-statements');
Route::get('/report-statement/{orderId}', [ReportController::class, 'billingStatement'])->name('admin.report-statement');

Route::get('/facility-statement', [ReportController::class, 'facilityStatement'])->name('admin.facility-statement');

Route::post('/report-statements/download', [ReportPdfController::class, 'billingStatements'])->name('admin.report-statements.download');
Route::post('/downloadPdf', [ReportPdfController::class, 'sales'])->name('admin.downloadPdf');
Route::post('/report-user/pdf', [ReportPdfController::class, 'users'])->name('admin.report-user.pdf');
Route::get('/report-inventory/pdf', [ReportPdfController::class, 'inventory'])->name('admin.report-inventory.pdf');
Route::get('/report-product/download', [ReportPdfController::class, 'products'])->name('admin.report-product.download');
Route::post('/admin/reports/product-list/download', [ReportPdfController::class, 'productList'])->name('admin.report.product-list.download');
Route::post('/sales-report/download', [ReportPdfController::class, 'salesByDate'])->name('admin.download-input-sales');
Route::post('/user-report/download', [ReportPdfController::class, 'usersByDate'])->name('admin.download-input-users');
Route::get('/facility-statement/download', [ReportPdfController::class, 'facilityStatement'])->name('admin.facility-statement.download');

Route::post('/sales-report', [ReportController::class, 'salesByDate'])->name('admin.generate-input-sales');
Route::get('/sales-report', [ReportController::class, 'salesByDate'])->name('admin.reports.input-sales');

Route::post('/user-report', [ReportController::class, 'usersByDate'])->name('admin.generate-input-users');
Route::get('/user-report', [ReportController::class, 'usersByDate']);

Route::redirect('/report/facilities', '/admin/facility/reports')->name('admin.report.facilities');

// Print Data
// Products
Route::redirect('/admin/reports/print/product', '/admin/report-product/download')->name('admin.report-product.print');

// signature
// In your web.php routes file
Route::resource('signatures', SignatureController::class)->except(['show'])->names([
    'index' => 'admin.signatures.index',
    'create' => 'admin.signatures.create',
    'store' => 'admin.signatures.store',
    'edit' => 'admin.signatures.edit',
    'update' => 'admin.signatures.update',
    'destroy' => 'admin.signatures.destroy'
]);

// Archive routes for signatures
Route::get('/admin/signatures/archive', [SignatureController::class, 'archive'])
    ->name('admin.signatures.archive');
Route::patch('/admin/signatures/{id}/restore', [SignatureController::class, 'restore'])
    ->name('admin.signatures.restore');
Route::delete('/admin/signatures/{id}/force-delete', [SignatureController::class, 'forceDelete'])
    ->name('admin.signatures.force-delete');
