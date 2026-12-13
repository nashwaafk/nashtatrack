<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Engineer;
use App\Http\Controllers\Owner;
use App\Http\Controllers\Pm;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Autentikasi (fitur wajib 01)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    /*
    |----------------------------------------------------------------------
    | Engineer — tugas, laporan harian, lembur (transaksi inti), absensi, koreksi
    |----------------------------------------------------------------------
    */
    Route::middleware('role:engineer')->prefix('engineer')->name('engineer.')->group(function () {
        Route::get('tasks', [Engineer\TaskController::class, 'index'])->name('tasks.index');
        Route::get('tasks/{task}/edit', [Engineer\TaskController::class, 'edit'])->name('tasks.edit');
        Route::put('tasks/{task}', [Engineer\TaskController::class, 'update'])->name('tasks.update');

        Route::resource('timesheets', Engineer\TimesheetController::class);

        Route::resource('overtimes', Engineer\OvertimeController::class)->except('destroy');
        Route::post('overtimes/{overtime}/cancel', [Engineer\OvertimeController::class, 'cancel'])->name('overtimes.cancel');

        Route::get('attendance', [Engineer\AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('attendance/check-in', [Engineer\AttendanceController::class, 'checkIn'])->name('attendance.check-in');
        Route::post('attendance/check-out', [Engineer\AttendanceController::class, 'checkOut'])->name('attendance.check-out');
        Route::delete('attendance/today', [Engineer\AttendanceController::class, 'reset'])->name('attendance.reset');

        Route::get('corrections', [Engineer\CorrectionController::class, 'index'])->name('corrections.index');
        Route::post('corrections', [Engineer\CorrectionController::class, 'store'])->name('corrections.store');
    });

    /*
    |----------------------------------------------------------------------
    | Project Manager — proyek, tugas, klien, verifikasi, laporan harian, persetujuan lembur, laporan
    |----------------------------------------------------------------------
    */
    Route::middleware('role:pm')->prefix('pm')->name('pm.')->group(function () {
        Route::resource('projects', Pm\ProjectController::class);
        Route::resource('projects.tasks', Pm\TaskController::class)->except(['index', 'show'])->scoped();
        Route::resource('clients', Pm\ClientController::class)->except('show');

        Route::get('verification', [Pm\TaskVerificationController::class, 'index'])->name('verification.index');
        Route::get('verification/{task}', [Pm\TaskVerificationController::class, 'show'])->name('verification.show');
        Route::post('verification/{task}/approve', [Pm\TaskVerificationController::class, 'approve'])->name('verification.approve');
        Route::post('verification/{task}/revise', [Pm\TaskVerificationController::class, 'revise'])->name('verification.revise');

        Route::get('timesheets', [Pm\TimesheetApprovalController::class, 'index'])->name('timesheets.index');
        Route::get('timesheets/{timesheet}', [Pm\TimesheetApprovalController::class, 'show'])->name('timesheets.show');
        Route::post('timesheets/{timesheet}/approve', [Pm\TimesheetApprovalController::class, 'approve'])->name('timesheets.approve');
        Route::post('timesheets/{timesheet}/reject', [Pm\TimesheetApprovalController::class, 'reject'])->name('timesheets.reject');

        Route::get('overtimes', [Pm\OvertimeApprovalController::class, 'index'])->name('overtimes.index');
        Route::get('overtimes/{overtime}', [Pm\OvertimeApprovalController::class, 'show'])->name('overtimes.show');
        Route::post('overtimes/{overtime}/approve', [Pm\OvertimeApprovalController::class, 'approve'])->name('overtimes.approve');
        Route::post('overtimes/{overtime}/reject', [Pm\OvertimeApprovalController::class, 'reject'])->name('overtimes.reject');

        Route::get('reports', [Pm\ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [Pm\ReportController::class, 'export'])->name('reports.export');
    });

    /*
    |----------------------------------------------------------------------
    | Owner / Management — produktivitas karyawan, biaya lembur
    |----------------------------------------------------------------------
    */
    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
        Route::get('productivity', [Owner\ProductivityController::class, 'index'])->name('productivity.index');
        Route::get('productivity/{user}', [Owner\ProductivityController::class, 'show'])->name('productivity.show');
        Route::get('overtimes', [Owner\OvertimeController::class, 'index'])->name('overtimes.index');
    });

    /*
    |----------------------------------------------------------------------
    | Admin / HR — akun, kehadiran, koreksi presensi, rekap lembur
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', Admin\UserController::class);
        Route::get('attendance', [Admin\AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('corrections', [Admin\CorrectionController::class, 'index'])->name('corrections.index');
        Route::get('corrections/{correction}', [Admin\CorrectionController::class, 'show'])->name('corrections.show');
        Route::post('corrections/{correction}/approve', [Admin\CorrectionController::class, 'approve'])->name('corrections.approve');
        Route::post('corrections/{correction}/reject', [Admin\CorrectionController::class, 'reject'])->name('corrections.reject');
        Route::get('overtimes', [Admin\OvertimeController::class, 'index'])->name('overtimes.index');
        Route::get('overtimes/export', [Admin\OvertimeController::class, 'export'])->name('overtimes.export');
    });
});
