@extends('layouts.app')
@section('title', $timesheet->exists ? 'Ubah Laporan Harian' : 'Laporan Harian Baru')

@php
    $inlineErrors = true;   // error ditampilkan per kolom, bukan ringkasan di layout
    $lines = old('lines', $timesheet->exists
        ? $timesheet->lines->map(fn ($l) => ['task_id' => $l->task_id, 'activity' => $l->activity])->all()
        : [['task_id' => '', 'activity' => '']]);
@endphp

@section('content')
<x-page-header :title="$timesheet->exists ? 'Ubah '.$timesheet->number : 'Laporan harian baru'"
               subtitle="Satu laporan = satu hari kerja. Tambahkan satu baris untuk setiap tugas yang dikerjakan." />

@if ($timesheet->status === 'Ditolak' && $timesheet->review_note)
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800"><b>Catatan PM:</b> {{ $timesheet->review_note }}</div>
@endif

<form method="POST" novalidate
      action="{{ $timesheet->exists ? route('engineer.timesheets.update', $timesheet) : route('engineer.timesheets.store') }}">
    @csrf
    @if ($timesheet->exists) @method('PUT') @endif

    <div class="grid gap-5 xl:grid-cols-[1.35fr_.65fr]">
        <div class="card">
            {{-- HEADER TRANSAKSI --}}
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="label" for="work_date">Tanggal kerja *</label>
                    <input class="input" type="date" id="work_date" name="work_date" max="{{ today()->toDateString() }}"
                           value="{{ old('work_date', $timesheet->work_date?->toDateString()) }}">
                    @error('work_date') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="note">Catatan (opsional)</label>
                    <input class="input" id="note" name="note" maxlength="150" value="{{ old('note', $timesheet->note) }}" placeholder="mis. bekerja di site pelanggan">
                </div>
            </div>

            {{-- DETAIL TRANSAKSI --}}
            <h2 class="card-title mt-6 mb-2">Rincian pekerjaan</h2>
            @error('lines') <p class="error mb-2">{{ $message }}</p> @enderror
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th class="w-[40%]">Tugas *</th><th>Uraian aktivitas *</th><th></th></tr></thead>
                    <tbody id="lines">
                    @foreach ($lines as $i => $line)
                        <tr class="line-row">
                            <td>
                                <select class="input line-task" name="lines[{{ $i }}][task_id]">
                                    <option value="">— pilih tugas —</option>
                                    @foreach ($tasks as $task)
                                        <option value="{{ $task->id }}" @selected((string) ($line['task_id'] ?? '') === (string) $task->id)>{{ $task->name }} · {{ $task->project->name }}</option>
                                    @endforeach
                                </select>
                                @error("lines.$i.task_id") <p class="error">{{ $message }}</p> @enderror
                            </td>
                            <td>
                                <input class="input" name="lines[{{ $i }}][activity]" maxlength="200" value="{{ $line['activity'] ?? '' }}" placeholder="Apa yang dikerjakan?">
                                @error("lines.$i.activity") <p class="error">{{ $message }}</p> @enderror
                            </td>
                            <td><button type="button" class="btn btn-danger btn-sm remove-line" aria-label="Hapus baris">×</button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <button type="button" id="add-line" class="btn btn-soft btn-sm mt-3">+ Tambah baris</button>

            <div class="mt-6 flex flex-wrap justify-end gap-2">
                <a href="{{ route('engineer.timesheets.index') }}" class="btn btn-outline">Batal</a>
                <button name="action" value="draft" class="btn btn-soft">Simpan draft</button>
                <button name="action" value="submit" class="btn btn-primary">Ajukan ke PM</button>
            </div>
        </div>

        {{-- RINGKASAN (diperbarui JavaScript saat memilih tugas) --}}
        <div class="space-y-5">
            <div class="card">
                <p class="label">Ringkasan laporan</p>
                <p class="text-3xl font-black text-brand-navy"><span id="total">0</span> aktivitas</p>
                <p class="text-xs text-brand-muted">di <span id="projects">0</span> proyek</p>
                <div id="picked" class="mt-4 space-y-2 text-sm"></div>
            </div>
            <div class="card border-brand-orange/30 bg-orange-50/60">
                <p class="font-bold text-brand-navy">Bekerja di luar jam kerja?</p>
                <p class="mt-1 text-sm text-brand-muted">Laporan harian tidak mencatat jam. Kerja setelah {{ config('nashtatrack.work_end') }} atau di hari libur diajukan lewat menu <b>Lembur</b> supaya dihitung upahnya.</p>
                <a href="{{ route('engineer.overtimes.create') }}" class="btn btn-soft btn-sm mt-3">+ Ajukan lembur</a>
            </div>
        </div>
    </div>
</form>

{{-- Template baris baru --}}
<template id="line-template">
    <tr class="line-row">
        <td><select class="input line-task" name="lines[__i__][task_id]"><option value="">— pilih tugas —</option>
            @foreach ($tasks as $task)<option value="{{ $task->id }}">{{ $task->name }} · {{ $task->project->name }}</option>@endforeach
        </select></td>
        <td><input class="input" name="lines[__i__][activity]" maxlength="200" placeholder="Apa yang dikerjakan?"></td>
        <td><button type="button" class="btn btn-danger btn-sm remove-line" aria-label="Hapus baris">×</button></td>
    </tr>
</template>
@endsection

@push('scripts')
<script>
    const taskMeta = @json($taskMeta);           // { taskId: { project, progress } }
    const body = document.getElementById('lines');
    let nextIndex = {{ count($lines) }};

    function recalc() {
        const picked = [];
        body.querySelectorAll('.line-row').forEach(row => {
            const taskId = row.querySelector('.line-task').value;
            if (taskId && taskMeta[taskId]) picked.push(taskMeta[taskId]);
        });

        document.getElementById('total').textContent = picked.length;
        document.getElementById('projects').textContent = new Set(picked.map(t => t.project)).size;
        document.getElementById('picked').innerHTML = picked.map(t =>
            `<div class="flex items-center justify-between gap-2"><span class="truncate">${t.project}</span><span class="muted text-xs">progres ${t.progress}%</span></div>`
        ).join('');

        body.querySelectorAll('.remove-line').forEach(btn => btn.disabled = body.children.length === 1);
    }

    document.getElementById('add-line').addEventListener('click', () => {
        const html = document.getElementById('line-template').innerHTML.replaceAll('__i__', nextIndex++);
        body.insertAdjacentHTML('beforeend', html);
        recalc();
    });
    body.addEventListener('click', e => {
        if (e.target.classList.contains('remove-line') && body.children.length > 1) {
            e.target.closest('tr').remove();
            recalc();
        }
    });
    body.addEventListener('change', recalc);
    recalc();
</script>
@endpush
