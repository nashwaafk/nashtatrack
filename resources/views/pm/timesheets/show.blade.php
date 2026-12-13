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
            <div class="card">
                <h2 class="card-title mb-3">Keputusan</h2>
                <form method="POST" action="{{ route('pm.timesheets.approve', $timesheet) }}">
                    @csrf
                    <button class="btn btn-primary w-full">✓ Setujui laporan</button>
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
