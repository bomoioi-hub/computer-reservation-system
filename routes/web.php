<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BrandingController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\PricingRuleController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BrandingAssetController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicFileController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\SandboxPaymentController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// ---------- Publik ----------
Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));
Route::get('/media/{path}', PublicFileController::class)->where('path', '[A-Za-z0-9._/-]+')->name('media');
Route::get('/branding/{file}', BrandingAssetController::class)->where('file', '[A-Za-z0-9._-]+')->name('branding.asset');

Route::middleware('installer')->prefix('install')->name('install.')->group(function () {
    Route::get('/', [InstallController::class, 'show'])->name('show');
    Route::post('/database', [InstallController::class, 'database'])->name('database');
    Route::post('/migrate', [InstallController::class, 'migrate'])->name('migrate');
    Route::post('/finish', [InstallController::class, 'finish'])->name('finish');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:public');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------- Terautentikasi ----------
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    // Reservasi
    Route::middleware('module:core-reservation')->group(function () {
        Route::get('/bookings', [BookingController::class, 'index'])->middleware('can:bookings.view')->name('bookings.index');
        Route::get('/bookings/new', [BookingController::class, 'create'])->middleware('can:bookings.create')->name('bookings.create');
        Route::post('/bookings/quote', [BookingController::class, 'quote'])->middleware('can:bookings.create')->name('bookings.quote');
        Route::post('/bookings', [BookingController::class, 'store'])->middleware('can:bookings.create')->name('bookings.store');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->middleware('can:bookings.view')->name('bookings.show');
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->middleware(['can:bookings.cancel', 'module:core-refund'])->name('bookings.cancel');
        Route::post('/bookings/{booking}/reschedule', [BookingController::class, 'reschedule'])->middleware(['can:bookings.reschedule', 'module:core-refund'])->name('bookings.reschedule');
        Route::post('/bookings/{booking}/complete', [BookingController::class, 'complete'])->middleware('can:bookings.checkin')->name('bookings.complete');

        Route::post('/bookings/{booking}/payments', [PaymentController::class, 'store'])->middleware(['can:payments.create', 'module:core-payment'])->name('payments.store');
        Route::post('/payments/{payment}/proof', [PaymentController::class, 'proof'])->middleware('can:payments.create')->name('payments.proof');
        Route::get('/payments', [PaymentController::class, 'index'])->middleware('can:payments.view')->name('payments.index');
        Route::get('/payments/{payment}/proof', [PaymentController::class, 'showProof'])->middleware('can:payments.view')->name('payments.proof.show');
        Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])->middleware('can:payments.verify')->name('payments.verify');

        Route::middleware('module:core-ticketing')->group(function () {
            Route::post('/bookings/{booking}/tickets', [TicketController::class, 'issue'])->middleware('can:tickets.issue')->name('tickets.issue');
            Route::get('/bookings/{booking}/tickets.pdf', [TicketController::class, 'pdf'])->middleware('can:tickets.view')->name('tickets.pdf');
            Route::get('/tickets', [TicketController::class, 'index'])->middleware('can:tickets.view')->name('tickets.index');
            Route::get('/tickets/validate', [TicketController::class, 'validateForm'])->middleware('can:tickets.validate')->name('tickets.validate');
            Route::post('/tickets/validate', [TicketController::class, 'validateToken'])->middleware('can:tickets.validate')->name('tickets.validate.post');
            Route::post('/tickets/{ticket}/reissue', [TicketController::class, 'reissue'])->middleware('can:tickets.reissue')->name('tickets.reissue');
        });

        Route::middleware('module:core-refund')->group(function () {
            Route::post('/bookings/{booking}/refunds', [RefundController::class, 'store'])->middleware('can:refunds.request')->name('refunds.store');
            Route::get('/refunds', [RefundController::class, 'index'])->middleware('can:refunds.view')->name('refunds.index');
            Route::post('/refunds/{refund}/approve', [RefundController::class, 'approve'])->middleware('can:refunds.approve')->name('refunds.approve');
            Route::post('/refunds/{refund}/reject', [RefundController::class, 'reject'])->middleware('can:refunds.approve')->name('refunds.reject');
            Route::post('/refunds/{refund}/execute', [RefundController::class, 'execute'])->middleware('can:refunds.execute')->name('refunds.execute');
        });
    });

    Route::get('/sandbox/pay/{reference}', [SandboxPaymentController::class, 'show'])->name('sandbox.pay');
    Route::post('/sandbox/pay/{reference}', [SandboxPaymentController::class, 'simulate'])->name('sandbox.simulate');

    // Pelanggan
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->middleware('can:customers.view')->name('customers.show');

    // Katalog & inventori
    Route::resource('services', ServiceController::class)->except(['show']);
    Route::delete('/services/{service}/images/{image}', [ServiceController::class, 'destroyImage'])->name('services.images.destroy');
    Route::get('/schedules', [ScheduleController::class, 'index'])->middleware('can:schedules.view')->name('schedules.index');
    Route::get('/schedules/create', [ScheduleController::class, 'create'])->middleware('can:schedules.manage')->name('schedules.create');
    Route::post('/schedules', [ScheduleController::class, 'store'])->middleware('can:schedules.manage')->name('schedules.store');
    Route::put('/schedules/{schedule}/status', [ScheduleController::class, 'status'])->middleware('can:schedules.manage')->name('schedules.status');
    Route::get('/availability', [ScheduleController::class, 'availability'])->middleware('can:schedules.view')->name('availability');
    Route::get('/inventory', [InventoryController::class, 'index'])->middleware('can:inventory.view')->name('inventory.index');
    Route::get('/inventory/{inventory}', [InventoryController::class, 'show'])->middleware('can:inventory.view')->name('inventory.show');
    Route::post('/inventory/{inventory}/adjust', [InventoryController::class, 'adjust'])->middleware('can:inventory.manage')->name('inventory.adjust');
    Route::resource('pricing-rules', PricingRuleController::class)->except(['show'])->parameters(['pricing-rules' => 'rule']);
    Route::post('/pricing-rules/simulate', [PricingRuleController::class, 'simulate'])->middleware('can:pricing.view')->name('pricing-rules.simulate');

    // Data master generik (kategori, lokasi, perusahaan, cabang, pelanggan, agen, partner)
    Route::get('/master/{resource}', [MasterDataController::class, 'index'])->name('master.index');
    Route::get('/master/{resource}/create', [MasterDataController::class, 'create'])->name('master.create');
    Route::post('/master/{resource}', [MasterDataController::class, 'store'])->name('master.store');
    Route::get('/master/{resource}/{id}/edit', [MasterDataController::class, 'edit'])->name('master.edit');
    Route::put('/master/{resource}/{id}', [MasterDataController::class, 'update'])->name('master.update');
    Route::delete('/master/{resource}/{id}', [MasterDataController::class, 'destroy'])->name('master.destroy');

    // Keuangan, laporan, analitik
    Route::get('/finance', FinanceController::class)->middleware('can:finance.view')->name('finance.index');
    Route::get('/reports', [ReportController::class, 'index'])->middleware(['can:reports.view', 'module:core-reports'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->middleware(['can:reports.export', 'module:core-reports'])->name('reports.export');
    Route::get('/analytics', AnalyticsController::class)->middleware('can:analytics.view')->name('analytics.index');

    // Super Admin Control Center
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->middleware('can:users.deactivate')->name('users.toggle');
        Route::resource('roles', RoleController::class)->except(['show']);

        Route::get('/settings/{tab?}', [SettingsController::class, 'edit'])->middleware('can:settings.manage')->where('tab', 'general|system')->name('settings.edit');
        Route::put('/settings/{tab}', [SettingsController::class, 'update'])->middleware('can:settings.manage')->where('tab', 'general|system')->name('settings.update');
        Route::post('/settings/test-mail', [SettingsController::class, 'testMail'])->middleware('can:settings.manage')->name('settings.test-mail');

        Route::get('/branding', [BrandingController::class, 'edit'])->middleware('can:branding.manage')->name('branding.edit');
        Route::post('/branding/logo/{key}', [BrandingController::class, 'uploadLogo'])->middleware('can:branding.manage')->name('branding.logo.upload');
        Route::delete('/branding/logo/{key}', [BrandingController::class, 'deleteLogo'])->middleware('can:branding.manage')->name('branding.logo.delete');
        Route::put('/branding/appearance', [BrandingController::class, 'updateAppearance'])->middleware('can:branding.manage')->name('branding.appearance');

        Route::get('/modules', [ModuleController::class, 'index'])->middleware('can:modules.manage')->name('modules.index');
        Route::post('/modules/{module}/toggle', [ModuleController::class, 'toggle'])->middleware('can:modules.manage')->name('modules.toggle');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('can:audit.view')->name('audit.index');
        Route::get('/security', SecurityController::class)->middleware('can:security.view')->name('security.index');
        Route::get('/integrations', [IntegrationController::class, 'index'])->middleware('can:api.manage')->name('integrations.index');
        Route::post('/integrations/tokens', [IntegrationController::class, 'createToken'])->middleware('can:api.manage')->name('integrations.tokens.store');
        Route::delete('/integrations/tokens/{token}', [IntegrationController::class, 'revokeToken'])->middleware('can:api.manage')->name('integrations.tokens.destroy');

        Route::get('/backup', [BackupController::class, 'index'])->middleware('can:backup.manage')->name('backup.index');
        Route::post('/backup', [BackupController::class, 'run'])->middleware('can:backup.manage')->name('backup.run');
        Route::get('/backup/{file}', [BackupController::class, 'download'])->middleware('can:backup.manage')->where('file', '[A-Za-z0-9._-]+')->name('backup.download');
    });
});
