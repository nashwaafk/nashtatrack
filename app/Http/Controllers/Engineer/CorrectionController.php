<?php

namespace App\Http\Controllers\Engineer;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CorrectionController extends Controller
{
    public function index(Request $request): View
    {
        return view('engineer.corrections.index', [
            'corrections' => $request->user()->corrections()->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'after_in' => ['required', 'date_format:H:i'],
            'after_out' => ['required', 'date_format:H:i', 'after:after_in'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], ['after_out.after' => 'Jam pulang harus setelah jam masuk.']);

        $user = $request->user();

        if ($user->corrections()->whereDate('date', $data['date'])->where('status', 'Menunggu')->exists()) {
            return back()->withInput()->with('error', 'Masih ada pengajuan menunggu untuk tanggal ini.');
        }

        $original = $user->attendances()->whereDate('date', $data['date'])->first();

        $user->corrections()->create([
            'date' => $data['date'],
            'before_in' => $original?->check_in,
            'before_out' => $original?->check_out,
            'after_in' => $data['after_in'],
            'after_out' => $data['after_out'],
            'reason' => $data['reason'],
            'evidence_path' => $request->file('evidence')?->store('corrections', 'public'),
            'status' => 'Menunggu',
        ]);

        return back()->with('success', 'Pengajuan koreksi dikirim ke Admin/HR.');
    }
}
