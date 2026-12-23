<?php

use App\Http\Controllers\Auth\AccountPasswordController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CameraController;
use App\Http\Controllers\CctvController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeaseController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReminderController;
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

    // Pendaftaran akun calon penyewa
    Route::get('/daftar', [RegisterController::class, 'show'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'register'])->middleware('throttle:register')->name('register.store');

    // Lupa password
    Route::get('/lupa-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'store'])->middleware('throttle:5,1')->name('password.store');
});

Route::middleware(['auth', 'nostore', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/portal', PortalController::class)->name('portal');
    Route::get('/akun/password', [AccountPasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/akun/password', [AccountPasswordController::class, 'update'])->name('account.password.update');

    // Verifikasi email penyewa
    Route::get('/verifikasi-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verifikasi-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/verifikasi-email/kirim', [EmailVerificationController::class, 'send'])->middleware('throttle:3,1')->name('verification.send');
});

// Semua halaman pengelolaan: hanya pemilik & admin
Route::middleware(['auth', 'nostore', 'active', 'staff'])->group(function () {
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
    Route::get('pengingat', [ReminderController::class, 'index'])->name('reminders.index');
    Route::post('pengingat/kirim', [ReminderController::class, 'send'])->middleware('throttle:10,1')->name('reminders.send');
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
        Route::get('audit', [AuditController::class, 'index'])->name('audit.index');
        Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
        Route::get('backups/{name}', [BackupController::class, 'download'])->name('backups.download');
    });
});
