@extends('layouts.app')
@section('title', 'Perbarui Tugas')

@section('content')
<x-page-header :title="$task->name" :subtitle="$task->project->name.' · tenggat '.tgl($task->due_date)">
    <x-slot:actions><x-pill :status="$task->status" /></x-slot:actions>
</x-page-header>

@php $locked = $task->status === \App\Models\Task::VERIFIED; @endphp

<div class="grid gap-5 xl:grid-cols-[1.3fr_.7fr]">
    <form method="POST" action="{{ route('engineer.tasks.update', $task) }}" enctype="multipart/form-data" class="card" novalidate>
        @csrf @method('PUT')
        <h2 class="card-title mb-4">Perbarui progres</h2>

        <label class="label" for="progress">Progres pekerjaan: <b id="progress-label">{{ old('progress', $task->progress) }}%</b></label>
        <input id="progress" type="range" name="progress" min="0" max="100" step="10" value="{{ old('progress', $task->progress) }}"
               class="w-full accent-brand-teal" oninput="document.getElementById('progress-label').textContent = this.value + '%'" @disabled($locked)>

        <label class="label mt-4" for="description">Keterangan aktivitas *</label>
        <textarea id="description" name="description" rows="3" class="input" @disabled($locked)>{{ old('description', $task->description) }}</textarea>
        @error('description') <p class="error">{{ $message }}</p> @enderror

        <label class="label mt-4" for="evidence">Bukti pekerjaan (jpg/png/pdf/xlsx/csv/docx, maks 2 MB)</label>
        <input id="evidence" type="file" name="evidence" class="input" @disabled($locked)>
        @if ($task->evidence_path)
            <p class="mt-1 text-xs text-brand-muted">Bukti tersimpan: <a class="text-teal-700 underline" href="{{ asset('storage/'.$task->evidence_path) }}" target="_blank">lihat file</a></p>
        @endif
        @error('evidence') <p class="error">{{ $message }}</p> @enderror

        <label class="mt-4 flex items-center gap-2 text-sm font-semibold">
            <input type="checkbox" name="has_issue" value="1" id="has_issue" class="accent-brand-teal" @checked(old('has_issue', $task->issue ? 1 : 0)) @disabled($locked)>
            Ada kendala pekerjaan
        </label>
        <div id="issue-box" class="mt-3 grid gap-3 md:grid-cols-[1fr_180px]">
            <div>
                <label class="label" for="issue">Deskripsi kendala</label>
                <textarea id="issue" name="issue" rows="2" class="input">{{ old('issue', $task->issue) }}</textarea>
                @error('issue') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="urgency">Urgensi</label>
                <select id="urgency" name="urgency" class="input">
                    @foreach (['Rendah', 'Sedang', 'Tinggi'] as $u)
                        <option @selected(old('urgency', $task->urgency) === $u)>{{ $u }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <p class="mt-5 rounded-xl bg-teal-50 p-4 text-sm text-teal-800">Jika progres 100%, status menjadi <b>Menunggu Verifikasi</b> sampai PM menyetujuinya.</p>

        <div class="mt-5 flex justify-end gap-2">
            <a href="{{ route('engineer.tasks.index') }}" class="btn btn-outline">Kembali</a>
            @unless ($locked) <button class="btn btn-primary">Kirim pembaruan</button> @endunless
        </div>
    </form>

    <div class="space-y-5">
        <div class="card">
            <h2 class="card-title">Catatan aktivitas</h2>
            <p class="mt-2 text-3xl font-black text-brand-navy">{{ $task->lines()->count() }}×</p>
            <p class="muted">tugas ini tercatat di laporan harian · terakhir dikerjakan {{ tgl($task->last_activity_at) }}</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('engineer.timesheets.create') }}" class="btn btn-soft btn-sm">Catat di laporan harian →</a>
                <a href="{{ route('engineer.overtimes.create') }}" class="btn btn-outline btn-sm">Ajukan lembur</a>
            </div>
        </div>
        @if ($task->review_note)
            <div class="card border-amber-200 bg-amber-50">
                <h2 class="card-title">Catatan revisi PM</h2>
                <p class="mt-2 text-sm">{{ $task->review_note }}</p>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    const issueToggle = document.getElementById('has_issue');
    const issueBox = document.getElementById('issue-box');
    const syncIssue = () => issueBox.style.display = issueToggle.checked ? 'grid' : 'none';
    issueToggle.addEventListener('change', syncIssue);
    syncIssue();
</script>
@endpush
