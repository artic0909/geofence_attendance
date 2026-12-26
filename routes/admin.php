<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\GeofenceController;

// Protected Admin Routes (Organization Panel)
Route::middleware(['auth', 'subscribed'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/dashboard/export-pending', [DashboardController::class, 'exportPending'])->name('admin.dashboard.export-pending');
    Route::get('/attendances/export', [AttendanceController::class, 'export'])->name('admin.attendances.export');
    Route::get('/attendances', [AttendanceController::class, 'index'])->name('admin.attendances');
    Route::get('/attendances/options', [AttendanceController::class, 'options'])->name('admin.attendances.options');
    Route::get('/attendances/report', [AttendanceController::class, 'report'])->name('admin.attendance.report');
    Route::get('/attendances/today', [AttendanceController::class, 'todayAttedances'])->name('admin.attendances.today');
    Route::get('/attendances/today-absent', [AttendanceController::class, 'todayAbsent'])->name('admin.attendances.today-absent');
    Route::get('/attendances/today/export', [AttendanceController::class, 'todayExport'])->name('admin.attendances.today.export');
    Route::get('attendances/delete', [AttendanceController::class, 'deleteAttendances'])->name('admin.attendances.delete');
    Route::delete('attendances/bulk-delete', [AttendanceController::class, 'bulkDeleteAttendances'])->name('admin.attendances.bulk-delete');
    Route::get('attendances/edit-data', [AttendanceController::class, 'getEditData'])->name('admin.attendances.edit-data');
    Route::post('attendances/update-record', [AttendanceController::class, 'updateRecord'])->name('admin.attendances.update-record');
    Route::post('attendances/store-record', [AttendanceController::class, 'storeRecord'])->name('admin.attendances.store-record');
    Route::match(['post', 'delete'], 'attendances/delete-record', [AttendanceController::class, 'deleteRecord'])->name('admin.attendances.delete-record');
    Route::get('/employees/{employee:phone}/track', [EmployeeController::class, 'track'])->name('admin.employees.track');
    Route::post('/employees/{employee}/send-alert', [EmployeeController::class, 'sendAlert'])->name('admin.employees.send-alert');
    Route::get('/employees/{employee:phone}/latest-location', [EmployeeController::class, 'getLatestLocation'])->name('admin.employees.latest-location');
    Route::resource('employees', EmployeeController::class, ['as' => 'admin']);
    Route::resource('geofences', GeofenceController::class, ['as' => 'admin']);
    
    // Departments & Designations
    Route::resource('departments', \App\Http\Controllers\Admin\DepartmentController::class, ['as' => 'admin'])->except(['show']);
    Route::resource('designations', \App\Http\Controllers\Admin\DesignationController::class, ['as' => 'admin'])->except(['show']);
    Route::get('/transactions', [\App\Http\Controllers\Admin\TransactionController::class, 'index'])->name('admin.transactions.index');
    Route::get('/transactions/{invoice_number}/invoice', [\App\Http\Controllers\Admin\TransactionController::class, 'downloadInvoice'])->name('admin.transactions.invoice');
    Route::get('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'index'])->name('admin.settings.index');
    Route::post('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])->name('admin.settings.update');

    // Redirect admin root to dashboard
    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    });
});
