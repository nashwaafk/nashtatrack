<?php

namespace App\Http\Controllers\Engineer;

use App\Http\Controllers\Controller;
use App\Services\OvertimeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Absensi Engineer dengan tracking lokasi GPS.
 * Koordinat diambil browser (Geolocation API), alamat dicari lewat OpenStreetMap,
 * lalu titiknya ditampilkan dengan peta Google Maps.
 */
class AttendanceController extends Controller
{
    public function __construct(private OvertimeService $overtimes)
    {
    }

    public function index(Request $request): View
    {
        return view('engineer.attendance.index', [
            'today' => $request->user()->attendances()->whereDate('date', today())->first(),
            'history' => $request->user()->attendances()->orderByDesc('date')->take(10)->get(),
            // Lembur disetujui hari ini → diingatkan agar check-out setelah lembur selesai
            'overtimeToday' => $request->user()->overtimes()->whereDate('work_date', today())
                ->whereIn('status', [\App\Models\Overtime::APPROVED, \App\Models\Overtime::DONE])->first(),
        ]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $data = $this->validatePoint($request);

        $attendance = $request->user()->attendances()->whereDate('date', today())->first()
            ?? $request->user()->attendances()->make(['date' => today()]);

        if ($attendance->check_in) {
            return back()->with('error', 'Anda sudah check-in hari ini.');
        }

        $address = $this->address($data);

        $attendance->fill([
            'check_in' => now()->format('H:i'),
            'status' => 'Hadir',
            'in_lat' => $data['latitude'],
            'in_lng' => $data['longitude'],
            'in_accuracy' => isset($data['accuracy']) ? (int) round($data['accuracy']) : null,
            'in_address' => $address,
            'location' => Str::limit($address, 117),   // kolom lama, dipakai rekap Admin
        ])->save();

        return back()->with('success', 'Check-in tercatat pukul '.now()->format('H:i').' di '.Str::limit($address, 60).'.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $data = $this->validatePoint($request);
        $attendance = $request->user()->attendances()->whereDate('date', today())->first();

        if (! $attendance?->check_in) {
            return back()->with('error', 'Lakukan check-in terlebih dahulu.');
        }
        if ($attendance->check_out) {
            return back()->with('error', 'Anda sudah check-out hari ini.');
        }

        $address = $this->address($data);

        $attendance->update([
            'check_out' => now()->format('H:i'),
            'out_lat' => $data['latitude'],
            'out_lng' => $data['longitude'],
            'out_accuracy' => isset($data['accuracy']) ? (int) round($data['accuracy']) : null,
            'out_address' => $address,
        ]);

        // Lembur yang disetujui untuk hari ini langsung dihitung realisasinya
        $this->overtimes->realizeFor($request->user()->id, today());

        $message = 'Check-out tercatat pukul '.now()->format('H:i').' di '.Str::limit($address, 60).'.';
        $overtime = $request->user()->overtimes()->whereDate('work_date', today())->where('status', \App\Models\Overtime::DONE)->first();
        if ($overtime) {
            $message .= ' Lembur '.$overtime->number.' terealisasi '.durasi($overtime->actual_hours).'.';
        }

        return back()->with('success', $message);
    }

    /** Reset absensi hari ini agar bisa absen ulang (uji coba / demo) */
    public function reset(Request $request): RedirectResponse
    {
        $deleted = $request->user()->attendances()->whereDate('date', today())->delete();
        $this->overtimes->realizeFor($request->user()->id, today());   // realisasi lembur dibatalkan

        return redirect()->route('engineer.attendance.index')->with('success', $deleted
            ? 'Absensi hari ini direset. Silakan check-in ulang.'
            : 'Belum ada absensi hari ini untuk direset.');
    }

    /* ---------------- helper ---------------- */

    private function validatePoint(Request $request): array
    {
        return $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'latitude.required' => 'Lokasi belum tersedia. Izinkan akses lokasi di browser lalu coba lagi.',
        ]);
    }

    /** Alamat dari browser; jika kosong, simpan koordinatnya */
    private function address(array $data): string
    {
        $address = trim((string) ($data['address'] ?? ''));

        return $address !== '' ? $address : round($data['latitude'], 5).', '.round($data['longitude'], 5);
    }
}
