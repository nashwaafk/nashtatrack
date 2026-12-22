<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use App\Notifications\AttendanceDeleted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Controller Admin Kehadiran (Absensi).
 *
 * Menyediakan halaman manajemen kehadiran bagi Admin untuk memantau
 * absensi harian Engineer aktif serta menghapus data absensi yang tidak valid:
 * 1. Filter data        → date (maks. hari ini), department (default: Semua)
 * 2. Pemetaan status    → Terkoreksi, Hadir, Perlu koreksi, atau Belum absen
 * 3. Hapus & notifikasi → Menghapus record absensi dengan alasan wajib (maks. 200 karakter),
 *                         lalu mengirim notifikasi ke Engineer terkait untuk absen ulang
 *
 * Route : GET    /admin/attendance              → index()   : daftar kehadiran harian Engineer
 *         DELETE /admin/attendance/{attendance} → destroy() : hapus absensi + kirim notifikasi
 */
class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['date' => ['nullable', 'date', 'before_or_equal:today']]);
        $date = Carbon::parse($request->query('date', today()->toDateString()));
        $department = $request->query('department', 'Semua');

        $engineers = User::where('role', 'engineer')->where('status', 'Aktif');
        $departments = (clone $engineers)->whereNotNull('department')
            ->distinct()->orderBy('department')->pluck('department')->all();

        $users = $engineers
            ->when($department !== 'Semua', fn ($q) => $q->where('department', $department))
            ->orderBy('name')->get();

        $records = Attendance::query()->whereDate('date', $date)
            ->whereIn('user_id', $users->pluck('id'))
            ->get()->keyBy('user_id');

        $rows = $users->map(function ($u) use ($records) {
            $a = $records->get($u->id);
            $status = match (true) {
                $a?->status === 'Terkoreksi' => 'Terkoreksi',
                (bool) $a?->check_in => 'Hadir',
                (bool) $a?->check_out => 'Perlu koreksi',
                default => 'Belum absen',
            };

            return ['user' => $u, 'attendance' => $a, 'status' => $status];
        });

        return view('admin.attendance.index', [
            'rows' => $rows, 'date' => $date, 'department' => $department, 'departments' => $departments,
        ]);
    }

    /** Hapus absensi (mis. lokasi tidak sesuai) + kirim notifikasi ke Engineer untuk absen ulang */
    public function destroy(Request $request, Attendance $attendance): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);
        $user = $attendance->user;
        $date = $attendance->date->toDateString();

        $attendance->delete();
        $user->notify(new AttendanceDeleted($date, $data['reason'], $request->user()->name));

        return back()->with('success', "Absensi {$user->name} tanggal ".tgl($date).' dihapus. Engineer diminta absen ulang.');
    }
}
