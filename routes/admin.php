<?php

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MerchantController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\RiderCashOutController;
use App\Http\Controllers\Admin\RiderController;
use App\Http\Controllers\Admin\RiderSecurityTopUpController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin', 'cache.headers:private;no_store;no_cache;must_revalidate;max_age=0'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/merchants', [MerchantController::class, 'index'])->name('merchants.index');
    Route::get('/merchants/{store}', [MerchantController::class, 'show'])->name('merchants.show');
    Route::patch('/merchants/{store}/verify', [MerchantController::class, 'verify'])->name('merchants.verify');
    Route::patch('/merchants/{store}/unverify', [MerchantController::class, 'unverify'])->name('merchants.unverify');
    Route::patch('/merchants/{store}/ban', [MerchantController::class, 'ban'])->name('merchants.ban');
    Route::patch('/merchants/{store}/activate', [MerchantController::class, 'activate'])->name('merchants.activate');

    Route::get('/riders', [RiderController::class, 'index'])->name('riders.index');
    Route::get('/riders/{rider}', [RiderController::class, 'show'])->name('riders.show');
    Route::get('/riders/{rider}/license', [RiderController::class, 'license'])->name('riders.license');
    Route::patch('/riders/{rider}/verify', [RiderController::class, 'verify'])->name('riders.verify');
    Route::patch('/riders/{rider}/unverify', [RiderController::class, 'unverify'])->name('riders.unverify');
    Route::patch('/riders/{rider}/ban', [RiderController::class, 'ban'])->name('riders.ban');
    Route::patch('/riders/{rider}/activate', [RiderController::class, 'activate'])->name('riders.activate');

    Route::get('/security-top-ups', [RiderSecurityTopUpController::class, 'index'])->name('security-top-ups.index');
    Route::get('/security-top-ups/{topUp}/proof', [RiderSecurityTopUpController::class, 'proof'])->name('security-top-ups.proof');
    Route::patch('/security-top-ups/{topUp}/approve', [RiderSecurityTopUpController::class, 'approve'])->name('security-top-ups.approve');
    Route::patch('/security-top-ups/{topUp}/reject', [RiderSecurityTopUpController::class, 'reject'])->name('security-top-ups.reject');

    Route::get('/cash-outs', [RiderCashOutController::class, 'index'])->name('cash-outs.index');
    Route::patch('/cash-outs/{cashOut}/paid', [RiderCashOutController::class, 'markPaid'])->name('cash-outs.paid');
    Route::patch('/cash-outs/{cashOut}/reject', [RiderCashOutController::class, 'reject'])->name('cash-outs.reject');

    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::patch('/customers/{customer}/ban', [CustomerController::class, 'ban'])->name('customers.ban');
    Route::patch('/customers/{customer}/activate', [CustomerController::class, 'activate'])->name('customers.activate');

    Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
    Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');
    Route::patch('/promotions/{promotion}', [PromotionController::class, 'update'])->name('promotions.update');
    Route::patch('/promotions/{promotion}/toggle', [PromotionController::class, 'toggle'])->name('promotions.toggle');
});
