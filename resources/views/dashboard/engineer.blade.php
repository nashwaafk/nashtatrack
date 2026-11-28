@extends('layouts.app')
@section('title', 'My Workday')

@section('content')
<x-page-header title="Selamat bekerja!" subtitle="My Workday — fokus pada pekerjaan dan progres hari ini.">
    <x-slot:actions>
        <a href="{{ route('engineer.timesheets.create') }}" class="btn btn-primary">+ Isi timesheet hari ini</a>
    </x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Tugas aktif" :value="$activeCount" />
    <x-metric label="Menunggu verifikasi" :value="$waitingCount" accent="teal" />
    <x-metric label="Jam minggu ini" :value="jam($weekHours).' / '.$capacity" accent="blue" />
</div>

<div class="grid gap-5 xl:grid-cols-[1.2fr_.8fr]">
    <div class="card">
        <div class="flex items-center justify-between">
            <h2 class="card-title">Tugas prioritas</h2>
            <a href="{{ route('engineer.tasks.index') }}" class="btn btn-soft btn-sm">Semua tugas →</a>
        </div>
        @forelse ($priorityTasks as $task)
            <x-task-card :task="$task">
                <a href="{{ route('engineer.tasks.edit', $task) }}" class="btn btn-primary btn-sm">Lihat / Update</a>
            </x-task-card>
        @empty
            <p class="mt-4 rounded-xl border border-dashed border-sky-200 p-6 text-center text-sm text-brand-muted">Tidak ada tugas aktif.</p>
        @endforelse
    </div>

    <div class="space-y-5">
        <x-capacity :hours="$weekHours" :approved="$weekApproved" :capacity="$capacity" />

        <div class="card">
            <div class="flex items-center justify-between">
                <h2 class="card-title">Absensi hari ini</h2>
                <x-pill :status="$attendance?->check_in ? 'Hadir' : 'Belum absen'" />
            </div>
            <p class="muted mt-2">
                Check-in: <b>{{ \App\Models\Attendance::hm($attendance?->check_in) }}</b> ·
                Check-out: <b>{{ \App\Models\Attendance::hm($attendance?->check_out) }}</b>
            </p>
            <a href="{{ route('engineer.attendance.index') }}" class="btn btn-teal btn-sm mt-4">Buka absensi →</a>
        </div>
    </div>
</div>
@endsection
