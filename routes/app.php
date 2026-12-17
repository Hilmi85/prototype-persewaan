<?php

use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BundleController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactSettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IndexController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemVariantController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\RecommendationRuleController;
use App\Http\Controllers\RentalBookingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RiasController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [IndexController::class, 'index'])->name('home');

Route::get('/katalog', [IndexController::class, 'catalog'])->name('catalog');
Route::get('/katalog/{item}', [IndexController::class, 'showItem'])->name('catalog.show');

Route::get('/bundle/{bundle}', [IndexController::class, 'showBundle'])->name('bundle.show');

Route::get('/cek-ketersediaan-varian', [AvailabilityController::class, 'variant'])->name('availability.variant');

Route::get('/aksesoris', [IndexController::class, 'accessories'])->name('accessories.index');
Route::get('/rias', [RiasController::class, 'index'])->name('rias.index');

/*
|--------------------------------------------------------------------------
| Customer Recommendation Routes
|--------------------------------------------------------------------------
*/

Route::get('/rekomendasi', [RecommendationController::class, 'index'])->name('recommendation.index');
Route::post('/rekomendasi', [RecommendationController::class, 'recommend'])
    ->middleware('throttle:20,1')
    ->name('recommendation.process');

/*
|--------------------------------------------------------------------------
| Customer Cart Routes
|--------------------------------------------------------------------------
*/

Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');

Route::post('/keranjang/tambah/{item}', [CartController::class, 'add'])->name('cart.add');

Route::post('/keranjang/update-tanggal', [CartController::class, 'updateDates'])->name('cart.updateDates');
Route::post('/keranjang/update/{key}', [CartController::class, 'update'])->name('cart.update');

Route::delete('/keranjang/hapus/{key}', [CartController::class, 'remove'])->name('cart.remove');
Route::delete('/keranjang/kosongkan', [CartController::class, 'clear'])->name('cart.clear');

/*
|--------------------------------------------------------------------------
| Customer Checkout Routes
|--------------------------------------------------------------------------
*/

Route::get('/checkout/keranjang', [CheckoutController::class, 'showCartCheckout'])->name('checkout.cart.show');
Route::post('/checkout/keranjang', [CheckoutController::class, 'storeCartCheckout'])->name('checkout.cart.store');

Route::get('/checkout/bundle/{bundle}', [CheckoutController::class, 'showBundleCheckout'])->name('checkout.bundle.show');
Route::post('/checkout/bundle/{bundle}', [CheckoutController::class, 'storeBundleCheckout'])->name('checkout.bundle.store');

Route::get('/checkout/success/{orderCode}', [CheckoutController::class, 'success'])
    ->middleware('throttle:30,1')
    ->name('checkout.success');
Route::get('/checkout/status/{orderCode}', [CheckoutController::class, 'paymentStatus'])
    ->middleware('throttle:30,1')
    ->name('checkout.payment.status');
Route::get('/checkout/receipt/{orderCode}', [CheckoutController::class, 'receipt'])
    ->middleware('throttle:30,1')
    ->name('checkout.receipt');

/*
|--------------------------------------------------------------------------
| Customer Order Tracking Routes
|--------------------------------------------------------------------------
*/

Route::get('/cek-pesanan', [OrderTrackingController::class, 'index'])->name('order.track.index');
Route::post('/cek-pesanan', [OrderTrackingController::class, 'check'])
    ->middleware('throttle:10,1')
    ->name('order.track.check');

/*
|--------------------------------------------------------------------------
| Midtrans Notification Route
|--------------------------------------------------------------------------
|
| Route ini harus tetap berada di luar middleware auth admin karena
| dipanggil langsung oleh server Midtrans.
|
*/

Route::post('/midtrans/notification', [PaymentController::class, 'midtransNotification'])->name('midtrans.notification');

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'role:admin',
    'cache.headers:no_store;no_cache;must_revalidate;max_age=0;private',
])->prefix('admin')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Admin Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Admin Master Data
    |--------------------------------------------------------------------------
    */

    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('roles', RoleController::class)->except(['show']);
    Route::resource('users', UserController::class)->except(['show']);

    /*
    |--------------------------------------------------------------------------
    | Admin Items
    |--------------------------------------------------------------------------
    */

    Route::post('/items/{item}/toggle-status', [ItemController::class, 'updateStatus'])->name('items.updateStatus');

    Route::resource('items', ItemController::class)->except(['show']);

    /*
    |--------------------------------------------------------------------------
    | Admin Item Variants
    |--------------------------------------------------------------------------
    |
    | Route khusus diletakkan sebelum resource route.
    | Parameter itemVariant disamakan dengan nama parameter controller.
    |
    */

    Route::get('/item-variants/stock/history', [ItemVariantController::class, 'stockHistory'])->name('item-variants.stockHistory');

    Route::patch('/item-variants/{itemVariant}/stock', [ItemVariantController::class, 'updateStock'])->name('item-variants.updateStock');

    Route::resource('item-variants', ItemVariantController::class)
        ->except(['show'])
        ->parameters([
            'item-variants' => 'itemVariant',
        ]);

    /*
    |--------------------------------------------------------------------------
    | Admin Bundles
    |--------------------------------------------------------------------------
    */

    Route::resource('bundles', BundleController::class)->except(['show']);

    /*
    |--------------------------------------------------------------------------
    | Admin Recommendation Rules
    |--------------------------------------------------------------------------
    |
    | Route aktivasi wajib tersedia karena halaman index rule menggunakan:
    |
    | route('recommendation-rules.activate', $rule)
    |
    | Route aktivasi ditempatkan sebelum resource route.
    | Parameter recommendationRule disamakan dengan controller:
    |
    | RecommendationRule $recommendationRule
    |
    */

    Route::patch(
        '/recommendation-rules/{recommendationRule}/activate',
        [RecommendationRuleController::class, 'activate']
    )->name('recommendation-rules.activate');

    Route::resource('recommendation-rules', RecommendationRuleController::class)
        ->except(['show'])
        ->parameters([
            'recommendation-rules' => 'recommendationRule',
        ]);

    /*
    |--------------------------------------------------------------------------
    | Admin Contact Settings
    |--------------------------------------------------------------------------
    */

    Route::resource('contact-settings', ContactSettingController::class)
        ->except(['show'])
        ->parameters([
            'contact-settings' => 'contactSetting',
        ]);

    /*
    |--------------------------------------------------------------------------
    | Admin Orders
    |--------------------------------------------------------------------------
    |
    | Route aksi khusus ditempatkan sebelum resource orders.
    |
    */

    Route::post('/orders/expire-pending', [OrderController::class, 'expirePendingOrders'])->name('orders.expirePending');

    Route::post('/orders/{order}/expire', [OrderController::class, 'expireSingle'])->name('orders.expireSingle');

    Route::post('/orders/{order}/update-status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');

    Route::resource('orders', OrderController::class)->only([
        'index',
        'show',
    ]);

    /*
    |--------------------------------------------------------------------------
    | Admin Rental Bookings
    |--------------------------------------------------------------------------
    |
    | Route pengembalian ditempatkan sebelum resource route.
    | Parameter rentalBooking disamakan dengan controller.
    |
    */

    Route::patch(
        '/rental-bookings/{rentalBooking}/return',
        [RentalBookingController::class, 'returnItems']
    )->name('rental-bookings.return');

    Route::resource('rental-bookings', RentalBookingController::class)
        ->except(['show'])
        ->parameters([
            'rental-bookings' => 'rentalBooking',
        ]);

    /*
    |--------------------------------------------------------------------------
    | Admin Reports
    |--------------------------------------------------------------------------
    */

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    Route::get('/reports/transactions/pdf', [ReportController::class, 'transactionsPdf'])->name('reports.transactions.pdf');

    Route::get('/reports/rentals/pdf', [ReportController::class, 'rentalsPdf'])->name('reports.rentals.pdf');

    Route::get('/reports/returns/pdf', [ReportController::class, 'returnsPdf'])->name('reports.returns.pdf');

    /*
    |--------------------------------------------------------------------------
    | Admin Payments
    |--------------------------------------------------------------------------
    */

    Route::resource('payments', PaymentController::class)->except(['show']);
});
