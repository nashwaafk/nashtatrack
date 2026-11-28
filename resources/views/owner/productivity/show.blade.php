@extends('layouts.app')
@section('title', $user->name)

@section('content')
<x-page-header :title="$user->name" :subtitle="$user->job_title.' · '.$user->department.' · periode '.$periodLabel">
    <x-slot:actions><a href="{{ route('owner.productivity.index', ['period' => $period]) }}" class="btn btn-outline btn-sm">← Kembali</a></x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="TCR" :value="$metrics['tcr'].'%'" :hint="$metrics['verified'].' dari '.$metrics['tasks'].' tugas terverifikasi'" />
    <x-metric label="Jam disetujui" :value="jam($metrics['hours'])" accent="teal" :hint="'Kapasitas '.$metrics['capacity'].' jam'" />
    <x-metric label="Utilisasi" :value="$metrics['util'].'%'" accent="blue" :hint="$metrics['late'].' tugas lewat tenggat'" />
</div>

<div class="grid gap-5 xl:grid-cols-2">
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
        <h2 class="card-title mb-2">Timesheet disetujui</h2>
        @forelse ($timesheets as $ts)
            <div class="border-b border-slate-100 py-3 text-sm last:border-0">
                <div class="flex justify-between"><b>{{ $ts->number }} · {{ tgl($ts->work_date) }}</b><b>{{ jam($ts->totalHours()) }}</b></div>
                <p class="text-xs text-brand-muted">{{ $ts->lines->map(fn ($l) => $l->task->name.' ('.jam($l->hours).')')->implode(', ') }}</p>
            </div>
        @empty
            <p class="muted">Belum ada timesheet disetujui pada periode ini.</p>
        @endforelse
    </div>
</div>
@endsection
