@extends('layouts.app')
@section('title', 'Verifikasi Tugas')

@section('content')
<x-page-header title="Antrian Verifikasi" subtitle="Periksa hasil pekerjaan dan bukti sebelum menandai tugas Terverifikasi." />

<div class="card">
    <div class="mb-4 flex flex-wrap gap-1.5">
        @foreach ([\App\Models\Task::WAITING, \App\Models\Task::REVISION, 'Semua'] as $option)
            <a href="{{ route('pm.verification.index', ['status' => $option]) }}"
               @class(['rounded-full px-3 py-1.5 text-xs font-bold', 'bg-teal-100 text-teal-800' => $status === $option, 'bg-slate-100 text-slate-500' => $status !== $option])>{{ $option }}</a>
        @endforeach
    </div>

    @forelse ($tasks as $task)
        <x-task-card :task="$task" show-assignee>
            <a href="{{ route('pm.verification.show', $task) }}" class="btn btn-teal btn-sm">Detail & verifikasi</a>
        </x-task-card>
    @empty
        <p class="rounded-xl border border-dashed border-sky-200 p-6 text-center text-sm text-brand-muted">Tidak ada tugas pada status ini.</p>
    @endforelse
</div>
@endsection
