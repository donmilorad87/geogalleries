<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminLoginController;
use App\Http\Controllers\Admin\CompetitionController as AdminCompetitionController;
use App\Http\Controllers\Admin\EarningController;
use App\Http\Controllers\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentSettingsController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\StoreController as AdminStoreController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VenueController as AdminVenueController;
use App\Http\Controllers\Api\GalleryController as ApiGalleryController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\VenueController;
use App\Models\GeoGallery;
use App\Support\LocalizedRoutes;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/health', HealthController::class)->name('health');
Route::post('/locale/{locale}', LocaleController::class)->where('locale', '[a-z]{2,3}(-[A-Z]{2})?')->name('locale');

// Public pages: one address per language (App\Support\LocalizedRoutes; words in lang/{locale}/routes.php).
$word = fn (string $key) => LocalizedRoutes::pattern($key);
Route::get('/{p_galleries}', HomeController::class)->where('p_galleries', $word('galleries'))->name('galleries.index');
Route::get('/{p_galleries}/{gallery}', [GalleryController::class, 'show'])->where('p_galleries', $word('galleries'))->name('galleries.show');
Route::get('/{p_map}', [MapController::class, 'show'])->where('p_map', $word('map'))->name('map');
Route::get('/{p_competitions}', [CompetitionController::class, 'index'])->where('p_competitions', $word('competitions'))->name('competitions.index');
Route::get('/{p_competitions}/{competition}', [CompetitionController::class, 'show'])->where('p_competitions', $word('competitions'))->name('competitions.show');
Route::get('/{p_competitions}/{competition}/{p_galleries}/{gallery}', [CompetitionController::class, 'gallery'])
    ->where(['p_competitions' => $word('competitions'), 'p_galleries' => $word('galleries')])->name('competitions.galleries.show');
Route::get('/{p_faq}', [FaqController::class, 'index'])->where('p_faq', $word('faq'))->name('faq');
Route::get('/{p_store}', [StoreController::class, 'index'])->where('p_store', $word('store'))->name('store.index');
Route::get('/{p_store}/{product}', [StoreController::class, 'show'])->where('p_store', $word('store'))->name('store.show');

// Payment gateways calling back (CSRF-exempt in bootstrap/app.php; trusted only through their signatures).
Route::post('/payments/stripe/webhook', StripeWebhookController::class)->middleware('throttle:120,1')->name('payments.stripe.webhook');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items/{product}', [CartController::class, 'store'])->middleware('throttle:60,1')->name('cart.store');
Route::delete('/cart/items/{product}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::post('/payments/nestpay/{order}', [CheckoutController::class, 'nestpay'])->middleware('throttle:30,1')->name('payments.nestpay.callback');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])->middleware('throttle:6,1')->name('verification.send');
});

// Owner pages. A signed-in admin (guard "admin") uses them as the "Geo Galleries" site account (ActAsSiteAccount).
Route::middleware(['site.actor', 'auth', 'verified'])->group(function () {
    Route::get('/dashboard', [GalleryController::class, 'dashboard'])->name('dashboard');
    Route::get('/galleries/create', [GalleryController::class, 'create'])->name('galleries.create');
    Route::post('/galleries', [GalleryController::class, 'store'])->middleware('throttle:20,1')->name('galleries.store');
    Route::get('/galleries/{gallery}/edit', [GalleryController::class, 'edit'])->name('galleries.edit');
    Route::put('/galleries/{gallery}', [GalleryController::class, 'update'])->name('galleries.update');
    Route::delete('/galleries/{gallery}', [GalleryController::class, 'destroy'])->name('galleries.destroy');
    Route::post('/galleries/{gallery}/submit', [GalleryController::class, 'submit'])->name('galleries.submit');

    Route::get('/galleries/{gallery}/places/create', [PlaceController::class, 'create'])->name('places.create');
    Route::post('/galleries/{gallery}/places', [PlaceController::class, 'store'])->middleware('throttle:30,1')->name('places.store');
    Route::get('/places/{place}/edit', [PlaceController::class, 'edit'])->name('places.edit');
    Route::put('/places/{place}', [PlaceController::class, 'update'])->middleware('throttle:30,1')->name('places.update');
    Route::delete('/places/{place}', [PlaceController::class, 'destroy'])->name('places.destroy');

    Route::get('/venues/create', [VenueController::class, 'create'])->name('venues.create');
    Route::post('/venues', [VenueController::class, 'store'])->middleware('throttle:20,1')->name('venues.store');
    Route::get('/venues/{venue}/edit', [VenueController::class, 'edit'])->name('venues.edit');
    Route::put('/venues/{venue}', [VenueController::class, 'update'])->middleware('throttle:30,1')->name('venues.update');
    Route::delete('/venues/{venue}', [VenueController::class, 'destroy'])->name('venues.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/competitions/{competition}/entries', [CompetitionController::class, 'enter'])->name('competitions.entries.store');
    Route::post('/store/{product}/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('store.checkout');
    Route::post('/cart/checkout', [CheckoutController::class, 'cart'])->middleware('throttle:10,1')->name('cart.checkout');
    Route::get('/payments/{order}/return/{gateway}', [CheckoutController::class, 'complete'])->name('payments.return');
    Route::get('/payments/{order}/cancel', [CheckoutController::class, 'cancel'])->name('payments.cancel');
    Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/{order}/photos/{photo}', [PurchaseController::class, 'download'])->name('purchases.download');
    Route::post('/competitions/{competition}/votes', [CompetitionController::class, 'vote'])->middleware('throttle:30,1')->name('competitions.votes.store');
});

// The admin portal: its own accounts and login (guard "admin", App\Models\Admin), separate from the site's users.
Route::prefix('adminportal')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AdminLoginController::class, 'create'])->name('login');
        Route::post('/login', [AdminLoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::post('/logout', [AdminLoginController::class, 'destroy'])->name('logout');
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::get('/admins', [AdminAccountController::class, 'index'])->name('admins.index');
        Route::post('/admins', [AdminAccountController::class, 'store'])->name('admins.store');
        Route::delete('/admins/{admin}', [AdminAccountController::class, 'destroy'])->name('admins.destroy');
        Route::get('/galleries', [AdminGalleryController::class, 'index'])->name('galleries.index');
        Route::get('/faqs', [AdminFaqController::class, 'index'])->name('faqs.index');
        Route::get('/faqs/create', [AdminFaqController::class, 'create'])->name('faqs.create');
        Route::post('/faqs', [AdminFaqController::class, 'store'])->name('faqs.store');
        Route::get('/faqs/{faq}/edit', [AdminFaqController::class, 'edit'])->name('faqs.edit');
        Route::put('/faqs/{faq}', [AdminFaqController::class, 'update'])->name('faqs.update');
        Route::delete('/faqs/{faq}', [AdminFaqController::class, 'destroy'])->name('faqs.destroy');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/restore', [AdminUserController::class, 'restore'])->name('users.restore');
        Route::post('/users/{user}/block', [AdminUserController::class, 'block'])->name('users.block');
        Route::delete('/users/{user}/block', [AdminUserController::class, 'unblock'])->name('users.unblock');
        Route::post('/galleries/{gallery}/approve', [AdminController::class, 'approve'])->name('galleries.approve');
        Route::post('/galleries/{gallery}/reject', [AdminController::class, 'reject'])->name('galleries.reject');
        Route::get('/competitions', [AdminCompetitionController::class, 'index'])->name('competitions.index');
        Route::get('/competitions/{competition}/edit', [AdminCompetitionController::class, 'edit'])->name('competitions.edit');
        Route::put('/competitions/{competition}', [AdminCompetitionController::class, 'update'])->name('competitions.update');
        Route::get('/competitions/create', [AdminCompetitionController::class, 'create'])->name('competitions.create');
        Route::post('/competitions', [AdminCompetitionController::class, 'store'])->name('competitions.store');
        Route::get('/competitions/{competition}', [AdminCompetitionController::class, 'show'])->name('competitions.show');
        Route::delete('/competitions/{competition}', [AdminCompetitionController::class, 'destroy'])->name('competitions.destroy');
        Route::delete('/competitions/{competition}/entries/{entry}', [AdminCompetitionController::class, 'destroyEntry'])->name('competitions.entries.destroy');
        Route::get('/languages', [LanguageController::class, 'index'])->name('languages.index');
        Route::post('/languages', [LanguageController::class, 'store'])->name('languages.store');
        Route::get('/languages/{language}', [LanguageController::class, 'edit'])->name('languages.edit');
        Route::put('/languages/{language}', [LanguageController::class, 'update'])->name('languages.update');
        Route::patch('/languages/{language}/active', [LanguageController::class, 'toggle'])->name('languages.toggle');
        Route::delete('/languages/{language}', [LanguageController::class, 'destroy'])->name('languages.destroy');

        Route::get('/store/photos', [AdminStoreController::class, 'photos'])->name('store.photos');
        Route::post('/store/photos', [AdminStoreController::class, 'import'])->name('store.photos.store');
        Route::delete('/store/photos/{photo}', [AdminStoreController::class, 'destroy'])->name('store.photos.destroy');
        Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [AdminProductController::class, 'create'])->name('products.create');
        Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::post('/orders/{order}/refund', [AdminOrderController::class, 'refund'])->name('orders.refund');
        Route::get('/earnings', [EarningController::class, 'index'])->name('earnings.index');
        Route::post('/earnings/{author}/payout', [EarningController::class, 'payout'])->name('earnings.payout');
        Route::get('/payments', [PaymentSettingsController::class, 'edit'])->name('payments.edit');
        Route::put('/payments', [PaymentSettingsController::class, 'update'])->name('payments.update');
        Route::get('/venues', [AdminVenueController::class, 'index'])->name('venues.index');
        Route::put('/venues/listing', [AdminVenueController::class, 'listing'])->name('venues.listing');
        Route::post('/venues/{venue}/approve', [AdminVenueController::class, 'approve'])->name('venues.approve');
        Route::post('/venues/{venue}/reject', [AdminVenueController::class, 'reject'])->name('venues.reject');
        Route::put('/venues/{venue}/paid', [AdminVenueController::class, 'paid'])->name('venues.paid');
    });
});

// The old gallery address, in the visitor's language. Registered after /galleries/create so "create" is never a slug.
Route::get('/galleries/{gallery:slug}', fn (GeoGallery $gallery) => redirect()->route('galleries.show', $gallery, 301));

// JSON for the GeoViewer and the big map (same-origin; public data only).
Route::get('/api/galleries', [ApiGalleryController::class, 'index'])->name('api.galleries.index');
Route::get('/api/galleries/{gallery}', [ApiGalleryController::class, 'show'])->name('api.galleries.show');
Route::get('/api/map', [MapController::class, 'places'])->name('api.map');
