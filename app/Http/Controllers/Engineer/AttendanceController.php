<?php

namespace App\Http\Controllers\Engineer;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        return view('engineer.attendance.index', [
            'today' => $request->user()->attendances()->whereDate('date', today())->first(),
            'history' => $request->user()->attendances()->orderByDesc('date')->take(10)->get(),
        ]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], ['latitude.required' => 'Lokasi belum tersedia. Izinkan akses lokasi lalu coba lagi.']);

        $attendance = $request->user()->attendances()->whereDate('date', today())->first()
            ?? $request->user()->attendances()->make(['date' => today()]);

        if ($attendance->check_in) {
            return back()->with('error', 'Anda sudah check-in hari ini.');
        }

        $attendance->fill([
            'check_in' => now()->format('H:i'),
            'location' => round($data['latitude'], 5).', '.round($data['longitude'], 5),
            'status' => 'Hadir',
        ])->save();

        return back()->with('success', 'Check-in berhasil tercatat pukul '.now()->format('H:i').'.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $attendance = $request->user()->attendances()->whereDate('date', today())->first();

        if (! $attendance?->check_in) {
            return back()->with('error', 'Lakukan check-in terlebih dahulu.');
        }
        if ($attendance->check_out) {
            return back()->with('error', 'Anda sudah check-out hari ini.');
        }

        $attendance->update(['check_out' => now()->format('H:i')]);

        return back()->with('success', 'Check-out berhasil tercatat pukul '.now()->format('H:i').'.');
    }
}
