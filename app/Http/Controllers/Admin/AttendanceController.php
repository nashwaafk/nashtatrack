<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['date' => ['nullable', 'date', 'before_or_equal:today']]);
        $date = Carbon::parse($request->query('date', today()->toDateString()));
        $department = $request->query('department', 'Semua');

        $users = User::where('status', 'Aktif')
            ->when($department !== 'Semua', fn ($q) => $q->where('department', $department))
            ->orderBy('name')->get();

        $records = Attendance::whereDate('date', $date)->get()->keyBy('user_id');

        $rows = $users->map(function (User $u) use ($records) {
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
            'rows' => $rows, 'date' => $date, 'department' => $department, 'departments' => User::DEPARTMENTS,
        ]);
    }
}
