@extends('layouts.app')
@section('title', 'Project Overview')

@section('content')
<x-page-header title="Project Overview" subtitle="Ringkasan tugas, jam kerja, anggaran, dan jadwal untuk Project Manager." />

{{-- Card Perlu Tindakan, Proyek berisiko, dan Kendala terbuka --}}
<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Perlu tindakan" :value="$waitingTasks->count() + $submittedTimesheets->count()" />
    <x-metric label="Proyek berisiko" :value="$riskyCount" accent="teal" hint="Terlambat atau anggaran jam tidak aman" />
    <x-metric label="Kendala terbuka" :value="$issueCount" accent="blue" />
</div>

<div class="grid gap-5 xl:grid-cols-[1.15fr_.85fr]">
    <div class="space-y-5">
        <div class="card">
            <div class="flex items-center justify-between">
                <h2 class="card-title">Timesheet menunggu persetujuan</h2>
                <a href="{{ route('pm.timesheets.index') }}" class="btn btn-soft btn-sm">Buka →</a>
            </div>
            @forelse ($submittedTimesheets as $ts)
                <div class="my-3 flex items-center justify-between gap-3 rounded-xl border border-brand-line p-4">
                    <div>
                        <b>{{ $ts->number }} · {{ $ts->user->name }}</b>
                        <p class="text-xs text-brand-muted">{{ tgl($ts->work_date) }} · {{ $ts->projectNames() }} · <b>{{ jam($ts->totalHours()) }}</b></p>
                    </div>
                    <a href="{{ route('pm.timesheets.show', $ts) }}" class="btn btn-teal btn-sm">Tinjau</a>
                </div>
            @empty
                <p class="muted mt-3">Tidak ada timesheet menunggu.</p>
            @endforelse
        </div>

        <div class="card">
            <div class="flex items-center justify-between">
                <h2 class="card-title">Antrian verifikasi tugas</h2>
                <a href="{{ route('pm.verification.index') }}" class="btn btn-soft btn-sm">Lihat antrian →</a>
            </div>
            @forelse ($waitingTasks as $task)
                <x-task-card :task="$task" show-assignee>
                    <a href="{{ route('pm.verification.show', $task) }}" class="btn btn-teal btn-sm">Detail & verifikasi</a>
                </x-task-card>
            @empty
                <p class="muted mt-3">Belum ada tugas menunggu verifikasi.</p>
            @endforelse
        </div>
    </div>

    <x-project-health :projects="$projects" />
</div>
@endsection
