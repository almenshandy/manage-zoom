<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BookingReportController;
use App\Http\Controllers\BulkWhatsAppController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\DepartmentPositionController;
use App\Http\Controllers\MemoController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ZoomAccountController;
use App\Http\Controllers\ZoomBookingController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Sistem Manajemen & Booking Zoom
|--------------------------------------------------------------------------
*/

// Authentication Routes
Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::get('jadwal-zoom', [CalendarController::class, 'publicSchedule'])->name('calendar.public');
Route::post('login', [AuthController::class, 'login'])->name('login.post');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

// Protected Routes
Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Zoom Bookings (User & Admin)
    Route::get('bookings/whatsapp-bulk', [BulkWhatsAppController::class, 'create'])->name('bookings.whatsapp-bulk.create');
    Route::get('bookings/whatsapp-bulk/queues', [BulkWhatsAppController::class, 'index'])->name('bookings.whatsapp-bulk.index');
    Route::get('bookings/whatsapp-bulk/contacts', [BulkWhatsAppController::class, 'contacts'])->name('bookings.whatsapp-bulk.contacts');
    Route::post('bookings/whatsapp-bulk', [BulkWhatsAppController::class, 'store'])->name('bookings.whatsapp-bulk.store');
    Route::get('bookings/whatsapp-bulk/{batch}', [BulkWhatsAppController::class, 'show'])->name('bookings.whatsapp-bulk.show');
    Route::delete('bookings/whatsapp-bulk/{batch}', [BulkWhatsAppController::class, 'destroy'])->name('bookings.whatsapp-bulk.destroy');
    Route::resource('bookings', ZoomBookingController::class)->middlewareFor('show', 'can:access-booking,booking');
    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::post('bookings/{booking}/approve', [ZoomBookingController::class, 'approve'])->name('bookings.approve');
        Route::post('bookings/{booking}/reject', [ZoomBookingController::class, 'reject'])->name('bookings.reject');
        Route::post('bookings/{booking}/generate-meeting', [ZoomBookingController::class, 'generateMeeting'])->name('bookings.generate-meeting');
    });
    Route::post('bookings/{booking}/send-whatsapp', [ZoomBookingController::class, 'sendWhatsApp'])->can('access-booking', 'booking')->name('bookings.send-whatsapp');
    Route::get('bookings/{booking}/print', [BookingReportController::class, 'printBooking'])->can('access-booking', 'booking')->name('bookings.print');
    Route::get('bookings-report/print-all', [BookingReportController::class, 'printAll'])->name('bookings.print-all');

    // Calendar
    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('calendar/events', [CalendarController::class, 'events'])->name('calendar.events');

    // Memo & PDF Printing
    Route::resource('memos', MemoController::class);
    Route::get('memos/{memo}/pdf', [MemoController::class, 'printPdf'])->name('memos.pdf');

    // Admin Only Area
    Route::middleware(EnsureAdmin::class)->group(function () {
        // Zoom Accounts Management & Sync
        Route::get('zoom-accounts/export-pdf', [ZoomAccountController::class, 'exportPdf'])->name('zoom-accounts.export-pdf');
        Route::get('zoom-accounts/sync-preview', [ZoomAccountController::class, 'syncPreview'])->name('zoom-accounts.sync-preview');
        Route::post('zoom-accounts/sync-execute', [ZoomAccountController::class, 'syncExecute'])->name('zoom-accounts.sync-execute');
        Route::post('zoom-accounts/{zoom_account}/test-connection', [ZoomAccountController::class, 'testConnection'])->name('zoom-accounts.test-connection');
        Route::resource('zoom-accounts', ZoomAccountController::class);

        // Settings Area (Zoom & Multi-Gateway WhatsApp)
        Route::get('settings/zoom', [SettingController::class, 'index'])->name('settings.index');
        Route::post('settings/zoom', [SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/whatsapp', [SettingController::class, 'updateWhatsApp'])->name('settings.update-whatsapp');
        Route::post('settings/whatsapp/check-status', [SettingController::class, 'checkWhatsAppStatus'])->name('settings.whatsapp-status');
        Route::post('settings/whatsapp/test-send', [SettingController::class, 'testWhatsApp'])->name('settings.whatsapp-test');

        // User Management & Remote Sync
        Route::get('users/sync-preview', [UserController::class, 'syncPreview'])->name('users.sync-preview');
        Route::post('users/sync-execute', [UserController::class, 'syncExecute'])->name('users.sync-execute');
        Route::delete('users/inactive-employees', [UserController::class, 'destroyInactiveEmployees'])->name('users.destroy-inactive-employees');
        Route::resource('users', UserController::class)->except(['show']);
        Route::post('users/{user}/role', [UserController::class, 'updateRole'])->name('users.update-role');
        Route::post('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

        // Master Proyek
        Route::get('projects/{project}/meetings', [ProjectController::class, 'meetings'])->name('projects.meetings');
        Route::resource('projects', ProjectController::class)->except(['create', 'show', 'edit']);

        // Master Departemen & Jabatan LSP
        Route::get('departments-positions', [DepartmentPositionController::class, 'index'])->name('departments-positions.index');
        Route::get('departments-positions/sync-preview', [DepartmentPositionController::class, 'syncPreview'])->name('departments-positions.sync-preview');
        Route::post('departments-positions/sync-execute', [DepartmentPositionController::class, 'syncExecute'])->name('departments-positions.sync-execute');
        Route::post('departments', [DepartmentPositionController::class, 'storeDepartment'])->name('departments.store');
        Route::put('departments/{department}', [DepartmentPositionController::class, 'updateDepartment'])->name('departments.update');
        Route::delete('departments/{department}', [DepartmentPositionController::class, 'destroyDepartment'])->name('departments.destroy');
        Route::post('positions', [DepartmentPositionController::class, 'storePosition'])->name('positions.store');
        Route::put('positions/{position}', [DepartmentPositionController::class, 'updatePosition'])->name('positions.update');
        Route::delete('positions/{position}', [DepartmentPositionController::class, 'destroyPosition'])->name('positions.destroy');

        // Database Backup & Export
        Route::get('backup', [DatabaseBackupController::class, 'index'])->name('backup.index');
        Route::get('backup/table/{table}', [DatabaseBackupController::class, 'downloadTable'])->name('backup.download-table');
        Route::get('backup/table/{table}/sql', [DatabaseBackupController::class, 'downloadTableSql'])->name('backup.download-table-sql');
        Route::get('backup/download-all', [DatabaseBackupController::class, 'downloadAll'])->name('backup.download-all');
        Route::get('backup/download-sql', [DatabaseBackupController::class, 'downloadSql'])->name('backup.download-sql');

        // Activity Logs
        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::post('activity-logs/clear', [ActivityLogController::class, 'clear'])->name('activity-logs.clear');
    });
});
