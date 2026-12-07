<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Kehadiran harian — hanya untuk karyawan berperan Engineer.
 * PM, Owner, dan Admin/HR tidak wajib absen.
 */
class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['date' => ['nullable', 'date', 'before_or_equal:today']]);
        $date = Carbon::parse($request->query('date', today()->toDateString()));
        $department = $request->query('department', 'Semua');

        // Hanya Engineer yang aktif
        $engineers = User::where('role', 'engineer')->where('status', 'Aktif');

        // Pilihan filter kompetensi diambil dari bagian para Engineer saja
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
}