@extends('layouts.app')
@section('title', $overtime->number)

@php $inlineErrors = true; @endphp

@section('content')
<x-page-header :title="$overtime->number.' · '.$overtime->user->name"
               :subtitle="$overtime->work_date->translatedFormat('l, d M Y').' · '.$overtime->timeRange().' · '.$overtime->day_type">
    <x-slot:actions><x-pill :status="$overtime->status" /></x-slot:actions>
</x-page-header>

<div class="grid gap-5 xl:grid-cols-[1.2fr_.8fr]">
    <div class="min-w-0 space-y-5">
        <div class="card">
            <h2 class="card-title">Rincian pengajuan</h2>
            <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="label">Engineer</dt><dd class="font-semibold">{{ $overtime->user->name }} · {{ $overtime->user->department }}</dd></div>
                <div><dt class="label">Proyek</dt><dd class="font-semibold">{{ $overtime->project?->name ?? 'Pekerjaan internal' }}</dd></div>
                <div><dt class="label">Jadwal</dt><dd class="font-semibold">{{ $overtime->timeRange() }} · {{ durasi($overtime->planned_hours) }}</dd></div>
                <div><dt class="label">Jenis hari</dt><dd><x-pill :status="$overtime->day_type" /></dd></div>
                <div class="sm:col-span-2"><dt class="label">Alasan</dt><dd>{{ $overtime->reason }}</dd></div>
            </dl>
            @if ($overtime->review_note)
                <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800"><b>Catatan:</b> {{ $overtime->review_note }}
                    @if ($overtime->reviewer) — {{ $overtime->reviewer->name }}, {{ $overtime->reviewed_at?->translatedFormat('d M Y H:i') }} @endif</p>
            @endif
        </div>

        {{-- Pengecekan batas PP 35/2021 --}}
        <div class="card">
            <h2 class="card-title">Pengecekan aturan</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @if ($overtime->isHoliday())
                    <li class="text-emerald-700">✓ Hari libur: batas mingguan 18 jam tidak berlaku (maks. {{ config('nashtatrack.overtime.max_daily_holiday') }} jam)</li>
                @else
                    <li class="{{ $overtime->planned_hours <= config('nashtatrack.overtime.max_daily') ? 'text-emerald-700' : 'text-red-600' }}">
                        {{ $overtime->planned_hours <= config('nashtatrack.overtime.max_daily') ? '✓' : '✗' }} Maks. {{ config('nashtatrack.overtime.max_daily') }} jam per hari (diajukan {{ durasi($overtime->planned_hours) }})</li>
                    <li class="{{ $blocked ? 'text-red-600' : 'text-emerald-700' }}">
                        {{ $blocked ? '✗' : '✓' }} Maks. {{ $maxWeekly }} jam per minggu: {{ jam($weekUsed) }} + {{ jam($overtime->planned_hours) }} = <b>{{ jam($weekAfter) }}</b></li>
                @endif
            </ul>
            @unless ($overtime->isHoliday())
                <div class="bar mt-3"><div class="h-full rounded-full {{ $blocked ? 'bg-brand-red' : 'bg-brand-teal' }}" style="width: {{ min(100, $weekAfter / $maxWeekly * 100) }}%"></div></div>
            @endunless
            @if ($attendance?->check_in)
                <p class="mt-4 text-xs text-brand-muted">Absensi tanggal ini: masuk {{ \App\Models\Attendance::hm($attendance->check_in) }} · pulang {{ \App\Models\Attendance::hm($attendance->check_out) }}</p>
            @endif
        </div>

        <x-overtime-breakdown :overtime="$overtime" :money="false" />
    </div>

    <div class="space-y-5">
        @if ($overtime->status === 'Diajukan')
            <div class="card">
                <h2 class="card-title mb-3">Keputusan</h2>
                @error('status') <p class="error mb-2">{{ $message }}</p> @enderror
                @if ($blocked)
                    <p class="mb-3 rounded-lg bg-red-50 p-3 text-xs text-red-700"><b>Melebihi batas 18 jam/minggu.</b> Pengajuan ini tidak dapat disetujui, minta Engineer mengurangi durasi.</p>
                @endif
                <form method="POST" action="{{ route('pm.overtimes.approve', $overtime) }}">
                    @csrf
                    <label class="label" for="approve_note">Catatan (opsional)</label>
                    <input class="input" id="approve_note" name="review_note" placeholder="mis. fokus ke deploy modul A">
                    <button class="btn btn-primary mt-3 w-full" @disabled($blocked)>✓ Setujui {{ durasi($overtime->planned_hours) }}</button>
                </form>
                <form method="POST" action="{{ route('pm.overtimes.reject', $overtime) }}" class="mt-5" novalidate>
                    @csrf
                    <label class="label" for="review_note">Alasan penolakan</label>
                    <textarea class="input" id="review_note" name="review_note" rows="3" placeholder="mis. pekerjaan bisa dilakukan di jam kerja">{{ old('review_note') }}</textarea>
                    @error('review_note') <p class="error">{{ $message }}</p> @enderror
                    <button class="btn btn-danger mt-3 w-full">Tolak</button>
                </form>
            </div>
        @endif
        <div class="rounded-2xl border border-teal-100 bg-teal-50 p-5 text-sm text-teal-900">
            Setelah disetujui, jam yang dibayar dihitung otomatis dari <b>jam check-out</b> Engineer pada hari lembur.
            Upah hanya terlihat oleh Engineer, Admin/HR, dan Owner.
        </div>
        <a href="{{ route('pm.overtimes.index') }}" class="btn btn-outline w-full">Kembali ke daftar</a>
    </div>
</div>
@endsection
