<?php

namespace App\Http\Controllers\Engineer;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Absensi Engineer dengan tracking lokasi GPS — khusus peran Engineer.
 * Koordinat diambil browser (Geolocation API), alamat dicari lewat OpenStreetMap,
 * lalu titiknya ditampilkan dengan peta Google Maps.
 *
 * Route dengan prefix /engineer:
 *   GET    /engineer/attendance                 → index()      : halaman absensi + riwayat
 *   POST   /engineer/attendance/check-in        → checkIn()    : simpan jam & lokasi masuk    (Create)
 *   POST   /engineer/attendance/check-out       → checkOut()   : simpan jam & lokasi pulang   (Update)
 *   DELETE /engineer/attendance/today           → reset()      : hapus absensi hari ini (uji coba / demo)
 *   POST   /engineer/notifications/{id}/read    → readNotice() : tandai notifikasi absensi dihapus sudah dibaca
 */
class AttendanceController extends Controller
{
    /**
     * READ — Menampilkan halaman absensi:
     * status absensi hari ini + 10 riwayat absensi terakhir milik engineer yang login.
     */
    public function index(Request $request): View
    {
        return view('engineer.attendance.index', [
            'today' => $request->user()->attendances()->whereDate('date', today())->first(),          // absensi hari ini (null jika belum)
            'history' => $request->user()->attendances()->orderByDesc('date')->take(10)->get(),       // 10 riwayat terbaru
        ]);
    }

    /**
     * CREATE — Check-in: mencatat jam masuk dan lokasi GPS.
     */
    public function checkIn(Request $request): RedirectResponse
    {
        // 1. Pastikan koordinat GPS dikirim browser dan nilainya valid
        $data = $this->validatePoint($request);

        // 2. Ambil absensi hari ini; jika belum ada, siapkan data baru untuk tanggal hari ini
        $attendance = $request->user()->attendances()->whereDate('date', today())->first()
            ?? $request->user()->attendances()->make(['date' => today()]);

        // 3. Cegah check-in dua kali dalam sehari
        if ($attendance->check_in) {
            return back()->with('error', 'Anda sudah check-in hari ini.');
        }

        // 4. Alamat lokasi dari OpenStreetMap (jika kosong → pakai koordinat)
        $address = $this->address($data);

        // 5. Simpan jam masuk, status, koordinat, akurasi GPS, dan alamat
        $attendance->fill([
            'check_in' => now()->format('H:i'),                                            // jam server saat tombol ditekan
            'status' => 'Hadir',
            'in_lat' => $data['latitude'],
            'in_lng' => $data['longitude'],
            'in_accuracy' => isset($data['accuracy']) ? (int) round($data['accuracy']) : null,   // akurasi GPS dalam meter
            'in_address' => $address,
            'location' => Str::limit($address, 117),   // kolom lama, dipakai rekap Admin
        ])->save();

        return back()->with('success', 'Check-in tercatat pukul '.now()->format('H:i').' di '.Str::limit($address, 60).'.');
    }

    /**
     * UPDATE — Check-out: melengkapi absensi hari ini dengan jam pulang dan lokasi GPS.
     */
    public function checkOut(Request $request): RedirectResponse
    {
        $data = $this->validatePoint($request);
        $attendance = $request->user()->attendances()->whereDate('date', today())->first();

        // Check-out hanya boleh setelah check-in
        if (! $attendance?->check_in) {
            return back()->with('error', 'Lakukan check-in terlebih dahulu.');
        }
        // Cegah check-out dua kali dalam sehari
        if ($attendance->check_out) {
            return back()->with('error', 'Anda sudah check-out hari ini.');
        }

        $address = $this->address($data);

        // Simpan jam pulang + koordinat, akurasi, dan alamat lokasi pulang
        $attendance->update([
            'check_out' => now()->format('H:i'),
            'out_lat' => $data['latitude'],
            'out_lng' => $data['longitude'],
            'out_accuracy' => isset($data['accuracy']) ? (int) round($data['accuracy']) : null,
            'out_address' => $address,
        ]);

        return back()->with('success', 'Check-out tercatat pukul '.now()->format('H:i').' di '.Str::limit($address, 60).'.');
    }

    /**
     * Tandai notifikasi "absensi dihapus" (dikirim Admin/HR) sudah dibaca,
     * lalu arahkan engineer ke halaman yang sesuai.
     */
    public function readNotice(Request $request, string $id): RedirectResponse
    {
        // Hanya notifikasi milik engineer yang login yang bisa dibuka (jika tidak ada → 404)
        $notice = $request->user()->unreadNotifications()->findOrFail($id);
        $notice->markAsRead();

        return $notice->data['date'] === today()->toDateString()
            ? redirect()->route('engineer.attendance.index')     // hari ini → absen ulang
            : redirect()->route('engineer.corrections.index');   // tanggal lalu → ajukan koreksi
    }

    /**
     * Reset absensi hari ini agar bisa absen ulang (uji coba / demo).
     * Hanya menghapus absensi hari ini milik engineer yang login.
     */
    public function reset(Request $request): RedirectResponse
    {
        $deleted = $request->user()->attendances()->whereDate('date', today())->delete();   // jumlah data yang terhapus

        return redirect()->route('engineer.attendance.index')->with('success', $deleted
            ? 'Absensi hari ini direset. Silakan check-in ulang.'
            : 'Belum ada absensi hari ini untuk direset.');
    }

    /* ---------------- helper ---------------- */

    /**
     * Validasi data lokasi yang dikirim browser saat check-in / check-out.
     * Latitude & longitude wajib ada; jika izin lokasi ditolak, muncul pesan agar pengguna mengizinkan GPS.
     */
    private function validatePoint(Request $request): array
    {
        return $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],     // garis lintang
            'longitude' => ['required', 'numeric', 'between:-180,180'],  // garis bujur
            'accuracy' => ['nullable', 'numeric', 'min:0'],              // akurasi GPS (meter), boleh kosong
            'address' => ['nullable', 'string', 'max:255'],              // alamat hasil OpenStreetMap, boleh kosong
        ], [
            'latitude.required' => 'Lokasi belum tersedia. Izinkan akses lokasi di browser lalu coba lagi.',
        ]);
    }

    /**
     * Alamat dari browser; jika kosong (misalnya OpenStreetMap tidak merespons),
     * simpan koordinatnya saja, contoh: "-6.24512, 106.84731".
     */
    private function address(array $data): string
    {
        $address = trim((string) ($data['address'] ?? ''));

        return $address !== '' ? $address : round($data['latitude'], 5).', '.round($data['longitude'], 5);
    }
}