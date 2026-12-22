<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller Admin Verifikasi Koreksi Presensi.
 *
 * Menyediakan halaman bagi Admin untuk meninjau, menyetujui, atau menolak
 * pengajuan koreksi absensi karyawan (alur: Menunggu → Disetujui | Ditolak):
 * 1. Filter status      → Menunggu, Disetujui, Ditolak, atau Semua + paginasi 10/halaman
 * 2. Persetujuan aman   → Menggunakan DB::transaction() agar update tabel attendances
 *                         dan status koreksi berjalan atomik (keduanya sukses atau batal)
 * 3. Penolakan wajib    → Admin wajib menyertakan alasan penolakan (min. 5, maks. 500 karakter)
 *
 * Route : GET  /admin/corrections                      → index()   : daftar pengajuan koreksi + filter & paginasi
 *         GET  /admin/corrections/{correction}         → show()    : detail koreksi vs. data absensi asli
 *         POST /admin/corrections/{correction}/approve → approve() : setujui koreksi & perbarui presensi
 *         POST /admin/corrections/{correction}/reject  → reject()  : tolak koreksi + simpan alasan
 */
class CorrectionController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'Semua');

        $corrections = AttendanceCorrection::with('user')
            ->when($status !== 'Semua', fn ($q) => $q->where('status', $status))
            ->latest()->paginate(10)->withQueryString();

        return view('admin.corrections.index', compact('corrections', 'status'));
    }

    public function show(AttendanceCorrection $correction): View
    {
        $correction->load('user', 'reviewer');
        $original = Attendance::where('user_id', $correction->user_id)->whereDate('date', $correction->date)->first();

        return view('admin.corrections.show', compact('correction', 'original'));
    }

    public function approve(Request $request, AttendanceCorrection $correction): RedirectResponse
    {
        if ($correction->status !== 'Menunggu') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        DB::transaction(function () use ($request, $correction) {
            $attendance = Attendance::where('user_id', $correction->user_id)->whereDate('date', $correction->date)->first()
                ?? new Attendance(['user_id' => $correction->user_id, 'date' => $correction->date, 'location' => 'Koreksi HR']);

            $attendance->fill([
                'check_in' => $correction->after_in,
                'check_out' => $correction->after_out,
                'status' => 'Terkoreksi',
            ])->save();

            $correction->update(['status' => 'Disetujui', 'reviewed_by' => $request->user()->id]);
        });

        return redirect()->route('admin.corrections.index')->with('success', 'Koreksi disetujui dan data kehadiran diperbarui.');
    }

    public function reject(Request $request, AttendanceCorrection $correction): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'min:5', 'max:500']],
            ['note.required' => 'Alasan penolakan wajib diisi.']);

        if ($correction->status !== 'Menunggu') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        $correction->update(['status' => 'Ditolak', 'note' => $data['note'], 'reviewed_by' => $request->user()->id]);

        return redirect()->route('admin.corrections.index')->with('success', 'Koreksi ditolak.');
    }
}
