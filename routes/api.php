<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API NashTaTrack (GET, format JSON)
|--------------------------------------------------------------------------
| Semua alamat otomatis diawali /api (contoh: /api/projects).
| Middleware 'web' + 'auth' : memakai sesi login yang sama dengan website,
| jadi cukup login di browser lalu buka alamat API-nya.
| Middleware 'role:...'     : hak akses per peran, sama seperti halaman web.
*/

Route::middleware(['web', 'auth'])->name('api.')->group(function () {
    // Anggota 1 — Akun karyawan (Admin/HR)
    Route::get('users', [Api\UserApiController::class, 'index'])->middleware('role:admin')->name('users.index');
    Route::get('users/{user}', [Api\UserApiController::class, 'show'])->middleware('role:admin')->name('users.show');

    // Anggota 2 — Klien (PM, Owner)
    Route::get('clients', [Api\ClientApiController::class, 'index'])->middleware('role:pm,owner')->name('clients.index');
    Route::get('clients/{client}', [Api\ClientApiController::class, 'show'])->middleware('role:pm,owner')->name('clients.show');

    // Anggota 3 — Proyek (PM, Owner)
    Route::get('projects', [Api\ProjectApiController::class, 'index'])->middleware('role:pm,owner')->name('projects.index');
    Route::get('projects/{project}', [Api\ProjectApiController::class, 'show'])->middleware('role:pm,owner')->name('projects.show');

    // Anggota 4 — Tugas (PM melihat semua, Engineer hanya tugasnya sendiri)
    Route::get('tasks', [Api\TaskApiController::class, 'index'])->middleware('role:pm,engineer')->name('tasks.index');
    Route::get('tasks/{task}', [Api\TaskApiController::class, 'show'])->middleware('role:pm,engineer')->name('tasks.show');

    // Anggota 5 — Kehadiran (Admin/HR melihat semua, Engineer hanya miliknya sendiri)
    Route::get('attendances', [Api\AttendanceApiController::class, 'index'])->middleware('role:admin,engineer')->name('attendances.index');
    Route::get('attendances/{attendance}', [Api\AttendanceApiController::class, 'show'])->middleware('role:admin,engineer')->name('attendances.show');
});