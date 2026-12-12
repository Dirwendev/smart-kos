<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CameraController;
use App\Http\Controllers\CctvController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeaseController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UtilityBillController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    // Kamar & penghuni
    Route::resource('rooms', RoomController::class);
    Route::resource('tenants', TenantController::class);
    Route::resource('leases', LeaseController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::post('leases/{lease}/checkout', [LeaseController::class, 'checkout'])->name('leases.checkout');

    // Tagihan & pembayaran
    Route::post('invoices/generate', [InvoiceController::class, 'generate'])->name('invoices.generate');
    Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    Route::post('invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void');
    Route::resource('invoices', InvoiceController::class)->only(['index', 'show', 'update', 'destroy']);
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');

    // Listrik & air bangunan, pengeluaran, laporan
    Route::resource('utilities', UtilityBillController::class)->except('show');
    Route::resource('expenses', ExpenseController::class)->except('show');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');

    // CCTV & keamanan
    Route::prefix('cctv')->name('cctv.')->group(function () {
        Route::get('/', [CctvController::class, 'index'])->name('index');
        Route::get('cameras/{camera}/snapshot', [CctvController::class, 'snapshot'])->name('snapshot');
        Route::get('cameras/{camera}/stream', [CctvController::class, 'stream'])->name('stream');
        Route::get('events', [CctvController::class, 'events'])->name('events');
        Route::post('events', [CctvController::class, 'storeEvent'])->name('events.store');
        Route::post('events/acknowledge-all', [CctvController::class, 'acknowledgeAll'])->name('events.ackAll');
        Route::post('events/{event}/acknowledge', [CctvController::class, 'acknowledge'])->name('events.ack');
        Route::get('events/{event}/snapshot', [CctvController::class, 'eventSnapshot'])->name('events.snapshot');
    });

    // Khusus pemilik
    Route::middleware('owner')->group(function () {
        Route::resource('cameras', CameraController::class)->except('show');
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/reset', [SettingController::class, 'reset'])->name('settings.reset');
        Route::resource('users', UserController::class)->except('show');
    });
});
