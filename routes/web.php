
<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// HALAMAN DASHBOARD
Route::get('/', [DashboardController::class, 'index'])
    ->name('dashboard');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard.index');

// HALAMAN GENERATOR BARCODE
Route::get('/barcode', [DashboardController::class, 'barcode'])
    ->name('barcode.index');

// DATA LIVE DASHBOARD
Route::get('/live-data', [DashboardController::class, 'liveData'])
    ->name('live.data');

// RESET LOG
Route::post('/reset-logs', [DashboardController::class, 'resetLogs'])
    ->name('logs.reset');

// MASTER BATCH DAN PRODUK
Route::post('/batches', [DashboardController::class, 'storeBatch'])
    ->name('batches.store');

Route::post('/products', [DashboardController::class, 'storeProduct'])
    ->name('products.store');

// EXPORT CSV
Route::get('/export-csv', [DashboardController::class, 'exportCsv'])
    ->name('export.csv');
