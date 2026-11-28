@extends('layouts.app')
@section('title', 'Detail Tugas')

@php $inlineErrors = true; @endphp

@section('content')
<x-page-header :title="$task->name" :subtitle="$task->project->name.' · '.$task->assignee->name">
    <x-slot:actions><x-pill :status="$task->status" /></x-slot:actions>
</x-page-header>

<div class="grid gap-5 xl:grid-cols-[1.2fr_.8fr]">
    <div class="card">
        <h2 class="card-title">Ringkasan dari Engineer</h2>
        <div class="mt-3 flex items-center gap-3"><x-bar :value="$task->progress" class="flex-1" /><b>{{ $task->progress }}%</b></div>
        <p class="mt-4 text-sm">{{ $task->description ?: 'Belum ada keterangan.' }}</p>
        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
            <div><dt class="label">Tenggat</dt><dd>{{ tgl($task->due_date) }}</dd></div>
            <div><dt class="label">Jam aktual / estimasi</dt><dd>{{ jam($task->actualHours()) }} / {{ jam($task->est_hours) }}</dd></div>
            <div><dt class="label">Bukti</dt><dd>
                @if ($task->evidence_path)
                    <a href="{{ asset('storage/'.$task->evidence_path) }}" target="_blank" class="text-teal-700 underline">Buka bukti</a>
                @else Belum dilampirkan @endif
            </dd></div>
            <div><dt class="label">Kendala</dt><dd>{{ $task->issue ? $task->issue.' ('.$task->urgency.')' : '—' }}</dd></div>
        </dl>
        @if ($task->review_note)
            <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800"><b>Catatan revisi sebelumnya:</b> {{ $task->review_note }}</p>
        @endif
    </div>

    <div class="card">
        @if ($task->status === \App\Models\Task::WAITING)
            <h2 class="card-title mb-3">Keputusan verifikasi</h2>
            <form method="POST" action="{{ route('pm.verification.approve', $task) }}">
                @csrf
                <button class="btn btn-primary w-full">✓ Setujui tugas</button>
            </form>
            <form method="POST" action="{{ route('pm.verification.revise', $task) }}" class="mt-5" novalidate>
                @csrf
                <label class="label" for="review_note">Catatan revisi (wajib jika meminta revisi)</label>
                <textarea class="input" id="review_note" name="review_note" rows="3" placeholder="Misalnya: mohon lampirkan bukti tambahan...">{{ old('review_note') }}</textarea>
                @error('review_note') <p class="error">{{ $message }}</p> @enderror
                <button class="btn btn-danger mt-3 w-full">Minta revisi</button>
            </form>
        @else
            <p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800">Tindakan hanya tersedia untuk tugas berstatus <b>Menunggu Verifikasi</b>.</p>
        @endif
        <a href="{{ url()->previous() }}" class="btn btn-outline mt-4 w-full">Kembali</a>
    </div>
</div>
@endsection
