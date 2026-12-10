
<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
Route::get('/barcode', [DashboardController::class, 'barcodeGenerator'])->name('barcode.index');
Route::post('/barcode/generate', [DashboardController::class, 'generateQr'])->name('barcode.generate');
Route::delete('/barcode/qr/{generatedQr}', [DashboardController::class, 'destroyQr'])->name('barcode.qr.destroy');

Route::get('/live-data', [DashboardController::class, 'liveData'])->name('live.data');
Route::post('/reset-logs', [DashboardController::class, 'resetLogs'])->name('logs.reset');
Route::post('/batches', [DashboardController::class, 'storeBatch'])->name('batches.store');
Route::post('/products', [DashboardController::class, 'storeProduct'])->name('products.store');
Route::delete('/products/{product}', [DashboardController::class, 'destroyProduct'])->name('products.destroy');
Route::get('/export-excel', [DashboardController::class, 'exportExcel'])->name('export.excel');
Route::get('/export-pdf', [DashboardController::class, 'exportPdf'])->name('export.pdf');
