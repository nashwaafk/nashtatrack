@extends('layouts.app')
@section('title', $task->exists ? 'Ubah Tugas' : 'Tambah Tugas')

@php $inlineErrors = true; @endphp

@section('content')
<x-page-header :title="$task->exists ? 'Ubah tugas' : 'Tugaskan pekerjaan baru'"
               :subtitle="$project->name.' · '.tgl($project->start_date).' – '.tgl($project->end_date)" />

<form method="POST" novalidate class="card max-w-3xl"
      action="{{ $task->exists ? route('pm.projects.tasks.update', [$project, $task]) : route('pm.projects.tasks.store', $project) }}">
    @csrf
    @if ($task->exists) @method('PUT') @endif

    <label class="label" for="name">Nama tugas *</label>
    <input class="input" id="name" name="name" value="{{ old('name', $task->name) }}">
    @error('name') <p class="error">{{ $message }}</p> @enderror

    <div class="mt-4 grid gap-4 md:grid-cols-2">
        <div>
            <label class="label" for="assignee_id">Engineer *</label>
            <select class="input" id="assignee_id" name="assignee_id">
                <option value="">— pilih Engineer —</option>
                @foreach ($engineers as $engineer)
                    <option value="{{ $engineer->id }}" @selected((string) old('assignee_id', $task->assignee_id) === (string) $engineer->id)>
                        {{ $engineer->name }} · {{ $engineer->department }} · {{ jam($engineer->hoursBetween()) }} minggu ini
                    </option>
                @endforeach
            </select>
            @error('assignee_id') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="due_date">Tenggat *</label>
            <input class="input" type="date" id="due_date" name="due_date" value="{{ old('due_date', $task->due_date?->toDateString()) }}"
                   min="{{ $project->start_date->toDateString() }}" max="{{ $project->end_date->toDateString() }}">
            @error('due_date') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="est_hours">Estimasi jam (bobot progres) *</label>
            <input class="input" type="number" step="0.5" min="1" max="200" id="est_hours" name="est_hours" value="{{ old('est_hours', $task->est_hours) }}">
            @error('est_hours') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <p class="label">Sisa anggaran jam proyek</p>
            <p class="text-2xl font-black text-brand-navy">{{ jam($budget['left']) }}</p>
            <p class="text-xs text-brand-muted">Total estimasi tugas sebaiknya tidak melebihi anggaran.</p>
        </div>
    </div>

    <label class="label mt-4" for="description">Deskripsi</label>
    <textarea class="input" id="description" name="description" rows="3">{{ old('description', $task->description) }}</textarea>

    <div class="mt-6 flex justify-end gap-2">
        <a href="{{ route('pm.projects.show', $project) }}" class="btn btn-outline">Kembali</a>
        <button class="btn btn-primary">{{ $task->exists ? 'Simpan perubahan' : 'Simpan & tugaskan' }}</button>
    </div>
</form>
@endsection
