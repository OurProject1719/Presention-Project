<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LeaveRequestController;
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
    Route::post('/ganti-password', [AuthController::class, 'updatePassword'])->name('password.update');

    // Absensi & Pengajuan Izin/Cuti Karyawan
    Route::get('/absensi', [AttendanceController::class, 'index'])->name('absensi.index');
    Route::post('/absensi/clock-in', [AttendanceController::class, 'clockIn'])->name('absensi.clockIn');
    Route::post('/absensi/clock-out', [AttendanceController::class, 'clockOut'])->name('absensi.clockOut');
    Route::post('/izin-cuti', [LeaveRequestController::class, 'store'])->name('leaves.store');

    // Rute Khusus Admin (Otomatis memiliki prefix URL /admin dan prefix nama admin.)
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/export', [AdminController::class, 'exportExcel'])->name('export');
        Route::get('/office', [AdminController::class, 'office'])->name('office');
        Route::post('/office', [AdminController::class, 'updateOffice'])->name('office.update');
        // Input Manual & Koreksi Absensi
        Route::post('/attendances/manual', [AdminController::class, 'storeManualAttendance'])->name('attendances.manual');
        Route::patch('/attendances/{attendance}', [AdminController::class, 'updateAttendance'])->name('attendances.update');

        // Persetujuan Izin, Sakit & Cuti
        Route::get('/izin-cuti', [LeaveRequestController::class, 'adminIndex'])->name('leaves');
        Route::patch('/izin-cuti/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])->name('leaves.approve');
        Route::patch('/izin-cuti/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])->name('leaves.reject');

        // Manajemen Karyawan
        Route::get('/employees', [AdminController::class, 'employees'])->name('employees');
        Route::post('/employees', [AdminController::class, 'storeEmployee'])->name('employees.store');
        Route::put('/employees/{user}', [AdminController::class, 'updateEmployee'])->name('employees.update');
        Route::delete('/employees/{user}', [AdminController::class, 'destroyEmployee'])->name('employees.destroy');
    });
});