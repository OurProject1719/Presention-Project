<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->role === 'admin'
            ? redirect('/admin/dashboard')
            : redirect('/absensi');
    }
    return redirect('/login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/absensi', [AttendanceController::class, 'index'])->name('absensi.index');
    Route::post('/absensi/clock-in', [AttendanceController::class, 'clockIn'])->name('absensi.clockIn');
    Route::post('/absensi/clock-out', [AttendanceController::class, 'clockOut'])->name('absensi.clockOut');

    // Rute Khusus Admin
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/export', [AdminController::class, 'exportExcel'])->name('export');
        Route::get('/office', [AdminController::class, 'office'])->name('office');
        Route::post('/office', [AdminController::class, 'updateOffice'])->name('office.update');

        // Manajemen Karyawan
        Route::get('/employees', [AdminController::class, 'employees'])->name('employees');
        Route::post('/employees', [AdminController::class, 'storeEmployee'])->name('employees.store');
        Route::put('/employees/{user}', [AdminController::class, 'updateEmployee'])->name('employees.update');
        Route::delete('/employees/{user}', [AdminController::class, 'destroyEmployee'])->name('employees.destroy');
    });
});
