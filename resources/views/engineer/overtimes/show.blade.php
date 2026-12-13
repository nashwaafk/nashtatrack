@extends('layouts.app')
@section('title', $overtime->number)

@php
    // Linimasa status: Diajukan → Disetujui → Selesai. Jika berhenti, langkah berikutnya ditandai ✕
    $flow = ['Diajukan', 'Disetujui', 'Selesai'];
    $stopAt = match ($overtime->status) {
        'Ditolak' => 1, 'Tidak terlaksana' => 2, 'Dibatalkan' => $overtime->reviewed_at ? 2 : 1, default => null,
    };
    $reached = ['Diajukan' => 0, 'Disetujui' => 1, 'Selesai' => 2][$overtime->status] ?? $stopAt - 1;
@endphp

@section('content')
<x-page-header :title="$overtime->number.' · '.$overtime->work_date->translatedFormat('l, d M Y')"
               :subtitle="$overtime->day_type.' · '.$overtime->timeRange().' · '.($overtime->project?->name ?? 'Pekerjaan internal')">
    <x-slot:actions><x-pill :status="$overtime->status" /></x-slot:actions>
</x-page-header>

<div class="grid gap-5 xl:grid-cols-[1.15fr_.85fr]">
    <div class="min-w-0 space-y-5">
        {{-- Linimasa --}}
        <div class="card">
            <div class="flex items-center">
                @foreach ($flow as $i => $step)
                    @php
                        $failed = $stopAt === $i;
                        $done = ! $failed && $i <= $reached;
                    @endphp
                    <div class="flex flex-1 items-center last:flex-none">
                        <div class="flex flex-col items-center gap-1 text-center">
                            <span @class(['grid h-9 w-9 place-items-center rounded-full text-sm font-black',
                                'bg-brand-teal text-white' => $done, 'bg-red-500 text-white' => $failed,
                                'bg-slate-100 text-slate-400' => ! $done && ! $failed])>{{ $failed ? '✕' : ($done ? '✓' : $i + 1) }}</span>
                            <span class="text-xs font-bold {{ $done || $failed ? 'text-brand-ink' : 'text-slate-400' }}">{{ $failed ? $overtime->status : $step }}</span>
                        </div>
                        @unless ($loop->last)
                            <span class="mx-2 mb-5 h-0.5 flex-1 {{ $i < $reached ? 'bg-brand-teal' : 'bg-slate-200' }}"></span>
                        @endunless
                    </div>
                @endforeach
            </div>

            @if ($overtime->review_note)
                <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800"><b>Catatan PM{{ $overtime->reviewer ? ' ('.$overtime->reviewer->name.')' : '' }}:</b> {{ $overtime->review_note }}</p>
            @endif
        </div>

        {{-- Rencana vs realisasi --}}
        <div class="card">
            <h2 class="card-title">Rencana vs realisasi</h2>
            <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-slate-50 p-4">
                    <dt class="label">Rencana disetujui</dt>
                    <dd class="text-xl font-black text-brand-navy">{{ durasi($overtime->planned_hours) }}</dd>
                    <dd class="text-xs text-brand-muted">{{ $overtime->timeRange() }}</dd>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <dt class="label">Realisasi (dari absensi)</dt>
                    <dd class="text-xl font-black text-brand-navy">{{ $overtime->actual_hours !== null ? durasi($overtime->actual_hours) : '—' }}</dd>
                    <dd class="text-xs text-brand-muted">
                        @if ($attendance?->check_in)
                            Masuk {{ \App\Models\Attendance::hm($attendance->check_in) }} · Pulang {{ \App\Models\Attendance::hm($attendance->check_out) }}
                        @else
                            Belum ada absensi di tanggal ini
                        @endif
                    </dd>
                </div>
            </dl>
            @if ($overtime->status === 'Disetujui')
                <p class="mt-3 rounded-xl bg-teal-50 p-3 text-sm text-teal-800">
                    Lakukan <b>check-out</b> di menu <a href="{{ route('engineer.attendance.index') }}" class="font-bold underline">Absensi</a>
                    setelah lembur selesai. Jam yang dibayar = waktu hadir di dalam jadwal {{ $overtime->timeRange() }}.
                </p>
            @endif
            <p class="mt-4 text-sm"><b>Alasan:</b> {{ $overtime->reason }}</p>
        </div>
    </div>

    <div class="space-y-5">
        <x-overtime-breakdown :overtime="$overtime" />

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('engineer.overtimes.index') }}" class="btn btn-outline flex-1">Kembali</a>
            @if ($overtime->isEditable())
                <a href="{{ route('engineer.overtimes.edit', $overtime) }}" class="btn btn-soft flex-1">Ubah</a>
            @endif
            @if ($overtime->isCancellable())
                <form method="POST" action="{{ route('engineer.overtimes.cancel', $overtime) }}" class="flex-1"
                      data-msg="Batalkan pengajuan {{ $overtime->number }}?" onsubmit="return confirm(this.dataset.msg)">
                    @csrf
                    <button class="btn btn-danger w-full">Batalkan</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
