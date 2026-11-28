@extends('layouts.app')
@section('title', $project->name)

@section('content')
<x-page-header :title="$project->name" :subtitle="$project->code.' · '.$project->client->name.' · PM '.($project->pm?->name ?? '-')">
    <x-slot:actions>
        <x-pill :status="$project->status" /><x-pill :status="$schedule['state']" />
        <a href="{{ route('pm.projects.edit', $project) }}" class="btn btn-outline btn-sm">Ubah proyek</a>
    </x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Progres berbobot" :value="$progress.'%'" />
    <x-metric label="Sisa anggaran jam" :value="jam($budget['left'])" accent="teal" :hint="$budget['pct'].'% terpakai · '.$budget['state']" />
    <x-metric label="Estimasi denda" :value="rupiah($schedule['penalty'])" accent="red" :hint="$schedule['state']" />
</div>

{{-- Penjelasan rumus untuk demo & tanya jawab --}}
<details class="card mb-6">
    <summary class="cursor-pointer font-bold text-brand-navy">∑ Lihat rumus perhitungan otomatis</summary>
    <div class="mt-3 space-y-2 text-sm leading-relaxed text-slate-600">
        <p><b>Progres berbobot</b> = Σ(progres × estimasi jam) ÷ Σ estimasi jam =
            {{ $project->tasks->map(fn ($t) => $t->progress.'%×'.(float) $t->est_hours)->implode(' + ') ?: '0' }}
            ÷ {{ (float) $project->tasks->sum('est_hours') }} = <b>{{ $progress }}%</b></p>
        <p><b>Sisa anggaran jam ("stok")</b> = anggaran {{ jam($budget['budget']) }} − jam timesheet disetujui {{ jam($budget['used']) }} = <b>{{ jam($budget['left']) }}</b></p>
        <p><b>Keterlambatan</b> = hari ini {{ tgl(today()) }} − tenggat {{ tgl($project->end_date) }} = <b>{{ $schedule['late'] }} hari</b></p>
        <p><b>Estimasi denda</b> = min(hari terlambat, {{ config('nashtatrack.penalty_max_days') }}) × 1‰ × nilai kontrak =
            {{ min($schedule['late'], config('nashtatrack.penalty_max_days')) }} × 0,001 × {{ rupiah($project->contract_value) }} = <b>{{ rupiah($schedule['penalty']) }}</b></p>
        @if ($schedule['critical'])
            <p class="font-semibold text-red-600">Peringatan: mendekati batas 50 hari, berisiko blacklist & tidak dibayar.</p>
        @endif
    </div>
</details>

<div class="card">
    <div class="flex items-center justify-between">
        <h2 class="card-title">Tugas dalam proyek ({{ $project->tasks->count() }})</h2>
        <a href="{{ route('pm.projects.tasks.create', $project) }}" class="btn btn-primary btn-sm">+ Tambah tugas</a>
    </div>
    <div class="mt-3 overflow-x-auto">
        <table class="table">
            <thead><tr><th>Tugas</th><th>Engineer</th><th>Tenggat</th><th>Progres</th><th>Jam aktual / estimasi</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($project->tasks->sortBy('due_date') as $task)
                <tr>
                    <td class="font-semibold text-brand-navy">{{ $task->name }}</td>
                    <td>{{ $task->assignee->name }}</td>
                    <td>{{ tgl($task->due_date) }} @if ($task->isOverdue()) <x-pill status="Lewat tenggat" /> @endif</td>
                    <td>{{ $task->progress }}%</td>
                    <td>{{ jam($task->actualHours()) }} / {{ jam($task->est_hours) }}</td>
                    <td><x-pill :status="$task->status" /></td>
                    <td class="space-x-1 whitespace-nowrap">
                        <a href="{{ route('pm.verification.show', $task) }}" class="btn btn-soft btn-sm">Lihat</a>
                        <a href="{{ route('pm.projects.tasks.edit', [$project, $task]) }}" class="btn btn-outline btn-sm">Ubah</a>
                        <form method="POST" action="{{ route('pm.projects.tasks.destroy', [$project, $task]) }}" class="inline" onsubmit="return confirm('Hapus tugas ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-6 text-center">Proyek belum memiliki tugas. Klik "+ Tambah tugas".</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
