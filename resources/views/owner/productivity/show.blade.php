@extends('layouts.app')
@section('title', $user->name)

@section('content')
<x-page-header :title="$user->name" :subtitle="$user->job_title.' · '.$user->department.' · periode '.$periodLabel">
    <x-slot:actions><a href="{{ route('owner.productivity.index', ['period' => $period]) }}" class="btn btn-outline btn-sm">← Kembali</a></x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="TCR" :value="$metrics['tcr'].'%'" icon="check" :hint="$metrics['verified'].' dari '.$metrics['tasks'].' tugas terverifikasi'" />
    <x-metric label="Laporan harian disetujui" :value="$metrics['reports'].' hari'" accent="teal" icon="edit" :hint="$metrics['late'].' tugas lewat tenggat'" />
    <x-metric label="Lembur terealisasi" :value="durasi($metrics['overtime'])" accent="blue" icon="clock" :hint="'Upah '.rupiah($metrics['overtimePay'])" />
</div>

<div class="grid gap-5 xl:grid-cols-3">
    <div class="card">
        <h2 class="card-title mb-2">Tugas</h2>
        @foreach ($tasks as $task)
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 last:border-0">
                <div>
                    <b class="text-sm">{{ $task->name }}</b>
                    <p class="text-xs text-brand-muted">{{ $task->project->name }} · tenggat {{ tgl($task->due_date) }}</p>
                </div>
                <span class="flex items-center gap-2"><x-pill :status="$task->status" /><b class="text-sm">{{ $task->progress }}%</b></span>
            </div>
        @endforeach
    </div>
    <div class="card">
        <h2 class="card-title mb-2">Laporan harian disetujui</h2>
        @forelse ($timesheets as $ts)
            <div class="border-b border-slate-100 py-3 text-sm last:border-0">
                <div class="flex justify-between"><b>{{ $ts->number }} · {{ tgl($ts->work_date) }}</b><span class="muted">{{ $ts->lines->count() }} aktivitas</span></div>
                <p class="text-xs text-brand-muted">{{ $ts->lines->map(fn ($l) => $l->task->name)->implode(', ') }}</p>
            </div>
        @empty
            <p class="muted">Belum ada laporan disetujui pada periode ini.</p>
        @endforelse
    </div>
    <div class="card">
        <h2 class="card-title mb-2">Lembur</h2>
        @forelse ($overtimes as $ot)
            <div class="border-b border-slate-100 py-3 text-sm last:border-0">
                <div class="flex items-center justify-between gap-2"><b>{{ $ot->number }} · {{ tgl($ot->work_date) }}</b><x-pill :status="$ot->status" /></div>
                <p class="text-xs text-brand-muted">{{ $ot->day_type }} · {{ $ot->timeRange() }} ·
                    {{ $ot->status === 'Selesai' ? durasi($ot->actual_hours).' · '.rupiah($ot->pay_amount) : durasi($ot->planned_hours).' (rencana)' }}</p>
            </div>
        @empty
            <p class="muted">Tidak ada lembur pada periode ini.</p>
        @endforelse
    </div>
</div>
@endsection
