@extends('layouts.app')
@section('title', $project->name)

@section('content')
<x-page-header :title="$project->name" :subtitle="$project->code.' · '.$project->client->name.' · PM '.($project->pm?->name ?? '-')">
    <x-slot:actions>
        <x-pill :status="$project->status" /><x-pill :status="$schedule['state']" /><x-pill :status="$health['status']" />
        <a href="{{ route('pm.projects.edit', $project) }}" class="btn btn-outline btn-sm">Ubah proyek</a>
    </x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Progres pekerjaan" :value="$health['progress'].'%'" icon="chart" :hint="'Waktu berjalan '.$health['elapsed'].'%'" />
    <x-metric label="Kesehatan proyek" :value="$health['status']" accent="teal" icon="info" :hint="$health['reason']" />
    <x-metric label="Estimasi denda" :value="rupiah($schedule['penalty'])" accent="red" icon="money" :hint="$schedule['state']" />
</div>

{{-- Penjelasan rumus untuk demo & tanya jawab --}}
<details class="card mb-6">
    <summary class="cursor-pointer font-bold text-brand-navy">∑ Lihat rumus perhitungan otomatis</summary>
    <div class="mt-3 space-y-2 text-sm leading-relaxed text-slate-600">
        <p><b>Progres</b> = rata-rata progres tugas =
            ({{ $project->tasks->map(fn ($t) => $t->progress.'%')->implode(' + ') ?: '0' }}) ÷ {{ max(1, $project->tasks->count()) }} = <b>{{ $health['progress'] }}%</b></p>
        <p><b>Waktu berjalan</b> = (hari ini − tanggal mulai) ÷ durasi proyek = <b>{{ $health['elapsed'] }}%</b></p>
        <p><b>Kesehatan</b> dicek berurutan: Belum mulai → Kritis (lewat tenggat / tertinggal &gt; 15 poin) →
            Perlu perhatian (tertinggal 1–15 poin, tugas lewat tenggat, kendala Tinggi) → Sehat.
            Selisih progres − waktu = <b>{{ $health['gap'] > 0 ? '+' : '' }}{{ $health['gap'] }} poin</b> → <b>{{ $health['status'] }}</b></p>
        <p><b>Lembur terealisasi di proyek ini</b> = <b>{{ jam($overtimeHours) }}</b> (dari menu Lembur)</p>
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
            <thead><tr><th>Tugas</th><th>Engineer</th><th>Tenggat</th><th>Progres</th><th>Kendala</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($project->tasks->sortBy('due_date') as $task)
                <tr>
                    <td class="font-semibold text-brand-navy">{{ $task->name }}</td>
                    <td>{{ $task->assignee->name }}</td>
                    <td>{{ tgl($task->due_date) }} @if ($task->isOverdue()) <x-pill status="Lewat tenggat" /> @endif</td>
                    <td>{{ $task->progress }}%</td>
                    <td>@if ($task->issue) <x-pill :status="$task->urgency ?? 'Sedang'" /> @else <span class="muted">—</span> @endif</td>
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
