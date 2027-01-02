<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JastipSessionController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OnSpotOrderController;
use App\Http\Controllers\OrderManagementController;
use App\Http\Controllers\PaymentSettingController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PublicJastipOrderController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SessionMenuController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicJastipOrderController::class, 'index'])->name('home');

// Public Jastip Ordering (no account required)
Route::prefix('jastip')->name('jastip.')->group(function () {
    Route::get('/', [PublicJastipOrderController::class, 'index'])->name('index');
    Route::get('pesan/{jastipSession}', [PublicJastipOrderController::class, 'show'])->name('show');
    Route::post('pesan/{jastipSession}', [PublicJastipOrderController::class, 'store'])->name('store')->middleware('throttle:jastip-order');
    Route::get('konfirmasi/{orderNumber}', [PublicJastipOrderController::class, 'confirmation'])->name('confirmation');
    Route::get('konfirmasi/{orderNumber}/bukti', [PublicJastipOrderController::class, 'receipt'])->name('receipt');
    Route::get('cek-pesanan', [PublicJastipOrderController::class, 'track'])->name('track')->middleware('throttle:jastip-track');
    Route::get('qris/{paymentSetting}/download', [PublicJastipOrderController::class, 'downloadQris'])->name('qris.download');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Users management
    Route::middleware('permission:users.view')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store')->middleware(['permission:users.create', 'throttle:15,1']);
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update')->middleware(['permission:users.edit', 'throttle:15,1']);
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy')->middleware('permission:users.delete');
    });

    // Roles management
    Route::middleware('permission:roles.view')->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store')->middleware(['permission:roles.create', 'throttle:15,1']);
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update')->middleware(['permission:roles.edit', 'throttle:15,1']);
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy')->middleware('permission:roles.delete');
    });

    // Permissions management
    Route::middleware('permission:permissions.view')->group(function () {
        Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::post('permissions', [PermissionController::class, 'store'])->name('permissions.store')->middleware('permission:permissions.create');
        Route::put('permissions/{permission}', [PermissionController::class, 'update'])->name('permissions.update')->middleware('permission:permissions.edit');
        Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy')->middleware('permission:permissions.delete');
    });

    // Activity Logs
    Route::middleware('permission:activities.view')->group(function () {
        Route::get('activities', [ActivityLogController::class, 'index'])->name('activities.index');
    });

    // Menus management
    Route::middleware('permission:menus.view')->group(function () {
        Route::get('menus', [MenuController::class, 'index'])->name('menus.index');
        Route::post('menus', [MenuController::class, 'store'])->name('menus.store')->middleware('permission:menus.create');
        Route::put('menus/{menu}', [MenuController::class, 'update'])->name('menus.update')->middleware('permission:menus.edit');
        Route::delete('menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy')->middleware('permission:menus.delete');
    });

    // Jastip Sessions & Session Menus management
    Route::prefix('jastip-sessions')->name('jastip-sessions.')->middleware('permission:jastip-sessions.view')->group(function () {
        Route::get('/', [JastipSessionController::class, 'index'])->name('index');
        Route::get('{jastipSession}', [JastipSessionController::class, 'show'])->name('show');

        Route::middleware('permission:jastip-sessions.manage')->group(function () {
            Route::post('/', [JastipSessionController::class, 'store'])->name('store');
            Route::put('{jastipSession}', [JastipSessionController::class, 'update'])->name('update');
            Route::post('{jastipSession}/open', [JastipSessionController::class, 'open'])->name('open');
            Route::post('{jastipSession}/close', [JastipSessionController::class, 'close'])->name('close');
            Route::delete('{jastipSession}', [JastipSessionController::class, 'destroy'])->name('destroy');

            Route::post('{jastipSession}/menus', [SessionMenuController::class, 'store'])->name('menus.store');
            Route::put('{jastipSession}/menus/{sessionMenu}', [SessionMenuController::class, 'update'])->name('menus.update');
            Route::delete('{jastipSession}/menus/{sessionMenu}', [SessionMenuController::class, 'destroy'])->name('menus.destroy');
        });
    });

    // Order management & payment verification (FR-04)
    Route::prefix('orders')->name('orders.')->middleware('permission:orders.view')->group(function () {
        Route::get('/', [OrderManagementController::class, 'index'])->name('index');
        Route::get('export', [OrderManagementController::class, 'export'])->name('export');
        Route::post('manual', [OrderManagementController::class, 'storeManual'])->name('manual.store')->middleware('permission:orders.process');
        Route::get('{order}', [OrderManagementController::class, 'show'])->name('show');
        Route::get('{order}/thermal', [OrderManagementController::class, 'thermalReceipt'])->name('thermal');
        Route::get('payments/{payment}/proof', [OrderManagementController::class, 'proof'])->name('payments.proof');
        Route::post('{order}/payments/{payment}/verify', [OrderManagementController::class, 'verifyPayment'])->name('payments.verify')->middleware('permission:orders.verify');
        Route::post('{order}/status', [OrderManagementController::class, 'updateStatus'])->name('status.update')->middleware('permission:orders.process');
    });

    // On the spot cashier (FR-05)
    Route::prefix('on-spot')->name('on-spot.')->middleware('permission:on-spot.create')->group(function () {
        Route::get('/', [OnSpotOrderController::class, 'index'])->name('create');
        Route::get('{jastipSession}', [OnSpotOrderController::class, 'create'])->name('session');
        Route::post('/', [OnSpotOrderController::class, 'store'])->name('store');
    });

    // Payment Settings master (Bank / QRIS)
    Route::prefix('payment-settings')->name('payment-settings.')->middleware('permission:jastip-sessions.manage')->group(function () {
        Route::get('/', [PaymentSettingController::class, 'index'])->name('index');
        Route::post('/', [PaymentSettingController::class, 'store'])->name('store');
        Route::put('{paymentSetting}', [PaymentSettingController::class, 'update'])->name('update');
        Route::delete('{paymentSetting}', [PaymentSettingController::class, 'destroy'])->name('destroy');
    });
});

require __DIR__.'/settings.php';
