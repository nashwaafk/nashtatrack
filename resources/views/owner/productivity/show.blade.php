@extends('layouts.app')
@section('title', $user->name)

@section('content')
<x-page-header :title="$user->name" :subtitle="$user->job_title.' · '.$user->department.' · periode '.$periodLabel">
    <x-slot:actions><a href="{{ route('owner.productivity.index', ['period' => $period]) }}" class="btn btn-outline btn-sm">← Kembali</a></x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="TCR" :value="$metrics['tcr'].'%'" icon="check" :hint="$metrics['verified'].' dari '.$metrics['tasks'].' tugas terverifikasi'" />
    <x-metric label="Laporan harian disetujui" :value="$metrics['reports'].' hari'" accent="teal" icon="edit" :hint="$metrics['late'].' tugas lewat tenggat'" />
    <x-metric label="Kehadiran" :value="$metrics['present'].' hari'" accent="blue" icon="clock" :hint="$metrics['onTime'].' hari tepat waktu (≤ '.config('nashtatrack.work_start').')'" />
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
        <h2 class="card-title mb-2">Kehadiran</h2>
        @forelse ($attendances as $att)
            @php $late = $att->check_in && substr($att->check_in, 0, 5) > config('nashtatrack.work_start'); @endphp
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 py-3 text-sm last:border-0">
                <span><b>{{ tgl($att->date) }}</b>
                    <span class="block text-xs text-brand-muted">Masuk {{ \App\Models\Attendance::hm($att->check_in) }} · Pulang {{ \App\Models\Attendance::hm($att->check_out) }}</span></span>
                <x-pill :status="$att->check_in ? ($late ? 'Terlambat' : 'Tepat waktu') : 'Belum absen'" />
            </div>
        @empty
            <p class="muted">Tidak ada data kehadiran pada periode ini.</p>
        @endforelse
    </div>
</div>
@endsection
