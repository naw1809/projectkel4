<?php

use Illuminate\Support\Facades\Route;
use App\Models\User;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ObatController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\SatuanController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\PermintaanObatController;
use App\Http\Controllers\PharmacareAdminController;

/*
|--------------------------------------------------------------------------
| Backoffice & Admin Routes
|--------------------------------------------------------------------------
|*/

Route::middleware(['auth', 'backoffice'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Profile
    Route::get('/profile', [UserController::class, 'profile'])->name('profile');
    Route::put('/profile', [UserController::class, 'updateProfile'])->name('profile.update'); 

    // Admin Only Routes
    Route::middleware('admin')->group(function () {
        // User Management
        Route::resource('users', UserController::class)->except(['show']);

        // Kategori
        Route::resource('kategori', KategoriController::class)->except(['show']);

        // Satuan
        Route::resource('satuan', SatuanController::class)->except(['show']);

        // Obat Management (Admin Only)
        Route::resource('obat', ObatController::class)->except(['index', 'show']);

        // Reports
        Route::prefix('reports')->group(function () {
            Route::get('/stock', [ReportController::class, 'stockReport'])->name('reports.stock');
            Route::get('/stock/download', [ReportController::class, 'downloadStockReport'])->name('reports.stock.download');
            Route::get('/transactions', [ReportController::class, 'transactionReport'])->name('reports.transactions');
            Route::get('/transactions/download', [ReportController::class, 'downloadTransactionReport'])->name('reports.transactions.download');
            Route::get('/requests', [ReportController::class, 'requestReport'])->name('reports.requests');
            Route::get('/requests/download', [ReportController::class, 'downloadRequestReport'])->name('reports.requests.download');
        });

        Route::resource('transactions', TransactionController::class)->only(['index', 'create', 'store']);

        // PHARMACARE ADMIN ROUTES
        Route::get('/pharmacare', [PharmacareAdminController::class, 'index'])->name('admin.pharmacare.index');
        Route::get('/pharmacare/transactions', [PharmacareAdminController::class, 'transactions'])->name('admin.pharmacare.transactions');
        Route::get('/pharmacare/transaction-logs', [PharmacareAdminController::class, 'transactionLogs'])->name('admin.pharmacare.transaction-logs');
        Route::put('/pharmacare/transactions/{id}', [PharmacareAdminController::class, 'updateTransaction'])->name('admin.pharmacare.transactions.update');
        Route::get('/pharmacare/customers', [PharmacareAdminController::class, 'customers'])->name('admin.pharmacare.customers');
        Route::put('/pharmacare/customers/{id}', [PharmacareAdminController::class, 'updateCustomer'])->name('admin.pharmacare.customers.update');
        Route::post('/pharmacare/approve/{userId}', [PharmacareAdminController::class, 'approvePrescription'])->name('admin.pharmacare.approve');
        Route::post('/pharmacare/paylater/{userId}', [PharmacareAdminController::class, 'updatePaylater'])->name('admin.pharmacare.paylater');
    });

    // Obat (Accessible by Staff & Admin)
    Route::get('/obat', [ObatController::class, 'index'])->name('obat.index');
    Route::get('/obat/{obat}', [ObatController::class, 'show'])->name('obat.show');

    // Permintaan Obat
    Route::resource('permintaan-obat', PermintaanObatController::class)->except(['edit', 'update', 'destroy']);
    Route::post('/permintaan-obat/{permintaan}/approve', [PermintaanObatController::class, 'approve'])->name('permintaan-obat.approve');
    Route::post('/permintaan-obat/{permintaan}/reject', [PermintaanObatController::class, 'reject'])->name('permintaan-obat.reject');
});
