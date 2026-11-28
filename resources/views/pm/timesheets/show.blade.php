@extends('layouts.app')
@section('title', $timesheet->number)

@php $inlineErrors = true; @endphp

@section('content')
<x-page-header :title="$timesheet->number.' · '.$timesheet->user->name" :subtitle="tgl($timesheet->work_date).($timesheet->note ? ' · '.$timesheet->note : '')">
    <x-slot:actions><x-pill :status="$timesheet->status" /></x-slot:actions>
</x-page-header>

<div class="grid gap-5 xl:grid-cols-[1.3fr_.7fr]">
    <div class="card">
        <h2 class="card-title mb-3">Rincian pekerjaan</h2>
        <x-timesheet-lines :timesheet="$timesheet" />
        @if ($timesheet->review_note)
            <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800"><b>Catatan:</b> {{ $timesheet->review_note }}
                @if ($timesheet->reviewer) — {{ $timesheet->reviewer->name }}, {{ $timesheet->reviewed_at?->translatedFormat('d M Y H:i') }} @endif</p>
        @endif
    </div>

    <div class="space-y-5">
        @if ($timesheet->status === 'Diajukan')
            {{-- Pratinjau dampak ke "stok" anggaran jam --}}
            <div class="card">
                <h2 class="card-title mb-2">Dampak ke anggaran jam proyek</h2>
                @foreach ($impact as $row)
                    <div class="flex justify-between gap-2 border-b border-slate-100 py-2 text-sm last:border-0">
                        <span>{{ $row['project']->name }}</span>
                        <span>sisa {{ jam($row['left']) }} − {{ jam($row['hours']) }} =
                            <b @class(['text-red-600' => $row['after'] < 0, 'text-emerald-700' => $row['after'] >= 0])>{{ jam($row['after']) }}</b></span>
                    </div>
                @endforeach
                @if ($blocked)
                    <p class="mt-3 rounded-lg bg-amber-50 p-3 text-xs text-amber-800"><b>Anggaran jam tidak mencukupi.</b> Tambah anggaran di menu Proyek atau tolak timesheet ini.</p>
                @endif
                @error('budget') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div class="card">
                <h2 class="card-title mb-3">Keputusan</h2>
                <form method="POST" action="{{ route('pm.timesheets.approve', $timesheet) }}">
                    @csrf
                    <button class="btn btn-primary w-full" @disabled($blocked)>✓ Setujui {{ jam($timesheet->totalHours()) }}</button>
                </form>
                <form method="POST" action="{{ route('pm.timesheets.reject', $timesheet) }}" class="mt-5" novalidate>
                    @csrf
                    <label class="label" for="review_note">Alasan penolakan</label>
                    <textarea class="input" id="review_note" name="review_note" rows="3" placeholder="mis. rincian aktivitas kurang jelas">{{ old('review_note') }}</textarea>
                    @error('review_note') <p class="error">{{ $message }}</p> @enderror
                    <button class="btn btn-danger mt-3 w-full">Tolak</button>
                </form>
            </div>
        @endif
        <a href="{{ route('pm.timesheets.index') }}" class="btn btn-outline w-full">Kembali ke daftar</a>
    </div>
</div>
@endsection
