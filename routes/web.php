<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{AuthController, DashboardController, ProductController, CustomerController, SupplierController, SaleController, CatalogController};

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware(['auth'])->group(function () {
    Route::get('/', DashboardController::class)->middleware('role:superadmin,admin,karyawan,pelanggan')->name('dashboard');
    Route::get('/katalog', [CatalogController::class, 'index'])->middleware('role:pelanggan')->name('catalog.index');
    Route::get('/riwayat-saya', [CatalogController::class, 'history'])->middleware('role:pelanggan')->name('catalog.history');
    Route::middleware('role:superadmin,admin')->group(function () {
        Route::resource('products', ProductController::class)->except(['show']);
        Route::resource('customers', CustomerController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('suppliers', SupplierController::class)->only(['index', 'store', 'update', 'destroy']);
    });
    Route::middleware('role:superadmin,admin,karyawan')->group(function () {
        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
        Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    });
});
