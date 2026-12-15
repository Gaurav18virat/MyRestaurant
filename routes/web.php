<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Customer;
use App\Http\Controllers\Owner;
use App\Http\Controllers\PublicSite;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer portal (public — no login needed for browsing)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicSite\HomeController::class, 'index'])->name('home');
Route::get('/restaurants', [PublicSite\RestaurantController::class, 'index'])->name('restaurants.index');
Route::get('/r/{slug}', [PublicSite\RestaurantController::class, 'show'])->name('restaurant.show');
Route::post('/r/{slug}/reviews', [PublicSite\ReviewController::class, 'store'])->middleware('throttle:reviews')->name('reviews.store');
Route::get('/updates', [PublicSite\HomeController::class, 'updates'])->name('updates');
Route::get('/scan', [PublicSite\HomeController::class, 'scan'])->name('scan');
Route::view('/offline', 'public.offline')->name('offline');

// Table QR flow — the token is a 48-char random secret, never the table id.
Route::get('/t/{token}', [PublicSite\TableQrController::class, 'show'])->where('token', '[A-Za-z0-9]{48}')->name('qr.table');
Route::post('/t/{token}/reserve', [PublicSite\TableQrController::class, 'reserve'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:qr')->name('qr.reserve');
Route::post('/t/{token}/khata', [PublicSite\TableQrController::class, 'khata'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:qr')->name('qr.khata');
// Table QR ordering
Route::where(['token' => '[A-Za-z0-9]{48}'])->group(function () {
    Route::get('/t/{token}/menu', [PublicSite\TableOrderController::class, 'menu'])->name('qr.menu');
    Route::post('/t/{token}/order', [PublicSite\TableOrderController::class, 'place'])->middleware('throttle:qr-order')->name('qr.order.place');
    Route::get('/t/{token}/order', [PublicSite\TableOrderController::class, 'show'])->name('qr.order');
    Route::get('/t/{token}/order/status', [PublicSite\TableOrderController::class, 'status'])->name('qr.order.status');
    Route::get('/t/{token}/seats', [PublicSite\TableOrderController::class, 'seats'])->name('qr.seats');
});

// Customer Khata account (mobile OTP)
Route::middleware('guest:customer')->group(function () {
    Route::get('/khata/login', [Customer\OtpLoginController::class, 'show'])->name('customer.login');
    Route::post('/khata/otp', [Customer\OtpLoginController::class, 'send'])->middleware('throttle:otp-send')->name('customer.otp.send');
    Route::get('/khata/verify', [Customer\OtpLoginController::class, 'verifyForm'])->name('customer.otp.verify.form');
    Route::post('/khata/verify', [Customer\OtpLoginController::class, 'verify'])->middleware('throttle:otp-verify')->name('customer.otp.verify');
});
Route::middleware(['auth:customer', 'customer.active'])->group(function () {
    Route::get('/my-khata', [Customer\KhataController::class, 'index'])->name('customer.khata');
    Route::get('/my-khata/{account}', [Customer\KhataController::class, 'show'])->whereNumber('account')->name('customer.khata.show');
    Route::post('/my-khata/logout', [Customer\OtpLoginController::class, 'logout'])->name('customer.logout');
    Route::get('/favorites', [Customer\FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorites/{restaurant}', [Customer\FavoriteController::class, 'toggle'])->whereNumber('restaurant')->name('favorites.toggle');
});

/*
|--------------------------------------------------------------------------
| Password reset (owners & admins share the users table)
|--------------------------------------------------------------------------
*/
Route::get('/forgot-password', [Auth\PasswordResetController::class, 'request'])->name('password.request');
Route::post('/forgot-password', [Auth\PasswordResetController::class, 'email'])->middleware('throttle:login')->name('password.email');
Route::get('/reset-password/{token}', [Auth\PasswordResetController::class, 'reset'])->name('password.reset');
Route::post('/reset-password', [Auth\PasswordResetController::class, 'update'])->middleware('throttle:login')->name('password.update');

/*
|--------------------------------------------------------------------------
| Restaurant owner portal
|--------------------------------------------------------------------------
*/
Route::prefix('owner')->name('owner.')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('/login', [Auth\OwnerAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [Auth\OwnerAuthController::class, 'login'])->middleware('throttle:login');
        Route::get('/register', [Auth\OwnerAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [Auth\OwnerAuthController::class, 'register'])->middleware('throttle:register');
    });

    Route::middleware(['auth:web', 'role:owner', 'restaurant.owns'])->group(function () {
        Route::post('/logout', [Auth\OwnerAuthController::class, 'logout'])->name('logout');
        Route::get('/', [Owner\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/notifications', [Owner\DashboardController::class, 'notifications'])->name('notifications');
        Route::get('/activity', [Owner\DashboardController::class, 'activity'])->name('activity');

        Route::get('/profile', [Owner\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [Owner\ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/image/{type}', [Owner\ProfileController::class, 'uploadImage'])->whereIn('type', ['logo', 'cover'])->name('profile.image');
        Route::delete('/profile/image/{type}', [Owner\ProfileController::class, 'deleteImage'])->whereIn('type', ['logo', 'cover'])->name('profile.image.delete');
        Route::put('/account/password', [Owner\ProfileController::class, 'password'])->name('account.password');

        Route::middleware('restaurant.approved')->group(function () {
            // Regular price menu
            Route::resource('menu-categories', Owner\MenuCategoryController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['menu-categories' => 'menuCategory']);
            Route::resource('menu', Owner\MenuItemController::class)->except(['show'])->parameters(['menu' => 'menuItem']);
            Route::patch('/menu/{menuItem}/toggle', [Owner\MenuItemController::class, 'toggle'])->name('menu.toggle');

            // Today's special / daily menu
            Route::post('/daily-menu/copy', [Owner\DailyMenuController::class, 'copy'])->name('daily-menu.copy');
            Route::resource('daily-menu', Owner\DailyMenuController::class)->except(['show'])->parameters(['daily-menu' => 'dailyMenuItem']);
            Route::patch('/daily-menu/{dailyMenuItem}/toggle/{field}', [Owner\DailyMenuController::class, 'toggle'])->whereIn('field', ['is_available', 'is_active'])->name('daily-menu.toggle');

            // Hours, holidays, open/closed
            Route::get('/hours', [Owner\HoursController::class, 'edit'])->name('hours.edit');
            Route::put('/hours', [Owner\HoursController::class, 'update'])->name('hours.update');
            Route::put('/hours/status', [Owner\HoursController::class, 'status'])->name('hours.status');
            Route::post('/holidays', [Owner\HoursController::class, 'storeHoliday'])->name('holidays.store');
            Route::delete('/holidays/{holiday}', [Owner\HoursController::class, 'destroyHoliday'])->name('holidays.destroy');

            Route::resource('offers', Owner\OfferController::class)->except(['show']);
            Route::resource('announcements', Owner\AnnouncementController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::get('/gallery', [Owner\GalleryController::class, 'index'])->name('gallery.index');
            Route::post('/gallery', [Owner\GalleryController::class, 'store'])->name('gallery.store');
            Route::delete('/gallery/{image}', [Owner\GalleryController::class, 'destroy'])->name('gallery.destroy');
            Route::get('/reviews', [Owner\ReviewController::class, 'index'])->name('reviews.index');

            // Tables & QR
            Route::get('/tables/status', [Owner\TableController::class, 'status'])->name('tables.status');
            Route::get('/tables/print', [Owner\TableController::class, 'printAll'])->name('tables.print-all');
            Route::resource('tables', Owner\TableController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::get('/tables/{table}/qr', [Owner\TableController::class, 'qr'])->name('tables.qr');
            Route::get('/tables/{table}/qr.png', [Owner\TableController::class, 'qrPng'])->name('tables.qr.png');
            Route::get('/tables/{table}/print', [Owner\TableController::class, 'print'])->name('tables.print');
            Route::post('/tables/{table}/regenerate', [Owner\TableController::class, 'regenerate'])->name('tables.regenerate');
            Route::post('/tables/{table}/action', [Owner\TableController::class, 'action'])->name('tables.action');
            Route::get('/reservations', [Owner\TableController::class, 'reservations'])->name('reservations.index');

            // Table QR orders (live board + ring)
            Route::get('/orders', [Owner\OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/board', [Owner\OrderController::class, 'board'])->name('orders.board');
            Route::get('/orders/poll', [Owner\OrderController::class, 'poll'])->name('orders.poll');
            Route::put('/orders/settings', [Owner\OrderController::class, 'settings'])->name('orders.settings');
            Route::post('/orders/{order}/action', [Owner\OrderController::class, 'action'])->name('orders.action');
            Route::post('/orders/{order}/complete', [Owner\OrderController::class, 'complete'])->name('orders.complete');
            Route::get('/orders/{order}/bill', [Owner\OrderController::class, 'bill'])->name('orders.bill');
            Route::delete('/orders/{order}/items/{item}', [Owner\OrderController::class, 'removeItem'])->scopeBindings()->name('orders.items.destroy');

            // Khata Book
            Route::get('/customers', [Owner\KhataController::class, 'customers'])->name('customers.index');
            Route::get('/khata', [Owner\KhataController::class, 'index'])->name('khata.index');
            Route::post('/khata', [Owner\KhataController::class, 'store'])->name('khata.store');
            Route::put('/khata/transactions/{transaction}', [Owner\KhataController::class, 'updateTransaction'])->name('khata.transaction.update');
            Route::get('/khata/{account}', [Owner\KhataController::class, 'show'])->name('khata.show');
            Route::put('/khata/{account}', [Owner\KhataController::class, 'update'])->name('khata.update');
            Route::post('/khata/{account}/purchase', [Owner\KhataController::class, 'purchase'])->name('khata.purchase');
            Route::post('/khata/{account}/payment', [Owner\KhataController::class, 'payment'])->name('khata.payment');
            Route::get('/khata/{account}/ledger.pdf', [Owner\KhataController::class, 'ledgerPdf'])->name('khata.ledger');

            Route::get('/theme', [Owner\ThemeController::class, 'edit'])->name('theme.edit');
            Route::put('/theme', [Owner\ThemeController::class, 'update'])->name('theme.update');

            // Earnings & Reports — password re-confirmation required
            Route::get('/finance/confirm', [Owner\FinanceController::class, 'confirmForm'])->name('finance.confirm');
            Route::post('/finance/confirm', [Owner\FinanceController::class, 'confirm'])->middleware('throttle:finance');
            Route::post('/finance/lock', [Owner\FinanceController::class, 'lock'])->name('finance.lock');
            Route::middleware('finance.confirm')->group(function () {
                Route::get('/earnings', [Owner\FinanceController::class, 'index'])->name('earnings.index');
                Route::post('/earnings', [Owner\FinanceController::class, 'store'])->name('earnings.store');
                Route::get('/earnings/export/{format}', [Owner\FinanceController::class, 'export'])->whereIn('format', ['pdf', 'excel'])->name('earnings.export');
            });
        });
    });
});

/*
|--------------------------------------------------------------------------
| Super admin portal
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [Auth\AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [Auth\AdminAuthController::class, 'login'])->middleware('throttle:login');
    });

    Route::middleware(['auth:admin', 'role:admin'])->group(function () {
        Route::post('/logout', [Auth\AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/notifications', [Admin\DashboardController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/read', [Admin\DashboardController::class, 'markRead'])->name('notifications.read');
        Route::get('/account', [Admin\DashboardController::class, 'account'])->name('account');
        Route::put('/account/password', [Admin\DashboardController::class, 'password'])->name('account.password');

        Route::middleware('admin.can:manage_restaurants')->group(function () {
            Route::get('/restaurants', [Admin\RestaurantController::class, 'index'])->name('restaurants.index');
            Route::get('/restaurants/{restaurant}', [Admin\RestaurantController::class, 'show'])->name('restaurants.show');
            Route::get('/restaurants/{restaurant}/edit', [Admin\RestaurantController::class, 'edit'])->name('restaurants.edit');
            Route::put('/restaurants/{restaurant}', [Admin\RestaurantController::class, 'update'])->name('restaurants.update');
            Route::delete('/restaurants/{restaurant}', [Admin\RestaurantController::class, 'destroy'])->name('restaurants.destroy');
            Route::post('/restaurants/{restaurant}/status', [Admin\RestaurantController::class, 'status'])->name('restaurants.status');
        });

        Route::middleware('admin.can:manage_customers')->group(function () {
            Route::get('/customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
            Route::get('/customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
            Route::patch('/customers/{customer}/toggle', [Admin\CustomerController::class, 'toggle'])->name('customers.toggle');
            Route::delete('/customers/{customer}', [Admin\CustomerController::class, 'destroy'])->name('customers.destroy');
        });

        Route::middleware('admin.can:manage_reviews')->group(function () {
            Route::get('/reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
            Route::patch('/reviews/{review}', [Admin\ReviewController::class, 'update'])->name('reviews.update');
            Route::delete('/reviews/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');
        });

        Route::resource('categories', Admin\CategoryController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('admin.can:manage_categories');
        Route::resource('themes', Admin\ThemeController::class)->except(['show'])->middleware('admin.can:manage_themes');
        Route::post('/themes/{theme}/default', [Admin\ThemeController::class, 'makeDefault'])->middleware('admin.can:manage_themes')->name('themes.default');

        Route::middleware('admin.can:manage_settings')->group(function () {
            Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        });

        Route::middleware('admin.can:view_reports')->group(function () {
            Route::get('/statistics', [Admin\DashboardController::class, 'statistics'])->name('statistics');
            Route::get('/audit-logs', [Admin\LogController::class, 'audit'])->name('logs.audit');
            Route::get('/login-activity', [Admin\LogController::class, 'logins'])->name('logs.logins');
        });

        Route::resource('admins', Admin\AdminUserController::class)->except(['show'])->middleware('role:super_admin');
    });
});
