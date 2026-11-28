@extends('layouts.app')
@section('title', $timesheet->exists ? 'Ubah Timesheet' : 'Timesheet Baru')

@php
    $inlineErrors = true;   // error ditampilkan per kolom, bukan ringkasan di layout
    $lines = old('lines', $timesheet->exists
        ? $timesheet->lines->map(fn ($l) => ['task_id' => $l->task_id, 'hours' => $l->hours, 'activity' => $l->activity])->all()
        : [['task_id' => '', 'hours' => '', 'activity' => '']]);
@endphp

@section('content')
<x-page-header :title="$timesheet->exists ? 'Ubah '.$timesheet->number : 'Timesheet baru'"
               subtitle="Satu timesheet = satu hari kerja. Tambahkan satu baris untuk setiap tugas yang dikerjakan." />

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
                    <thead><tr><th class="w-[38%]">Tugas *</th><th class="w-28">Jam *</th><th>Uraian aktivitas *</th><th></th></tr></thead>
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
                                <input class="input line-hours" type="number" step="0.5" min="0.5" max="{{ $dailyMax }}" name="lines[{{ $i }}][hours]" value="{{ $line['hours'] ?? '' }}">
                                @error("lines.$i.hours") <p class="error">{{ $message }}</p> @enderror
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

        {{-- RINGKASAN PERHITUNGAN OTOMATIS (diperbarui JavaScript saat mengetik) --}}
        <div class="space-y-5">
            <div class="card">
                <p class="label">Total jam timesheet (otomatis)</p>
                <p class="text-3xl font-black text-brand-navy"><span id="total">0</span> jam</p>
                <p class="text-xs text-brand-muted">Batas {{ $dailyMax }} jam per hari termasuk lembur</p>

                <p class="label mt-5">Jam minggu ini setelah diajukan</p>
                <p class="text-2xl font-black text-brand-navy"><span id="week">0</span> / {{ $capacity }} jam</p>
                <p id="week-note" class="text-xs text-brand-muted"></p>
            </div>
            <div class="card">
                <p class="label">Dampak ke anggaran jam proyek (jika disetujui)</p>
                <div id="impact" class="space-y-1 text-sm"><p class="muted">Pilih tugas dan isi jam.</p></div>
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
        <td><input class="input line-hours" type="number" step="0.5" min="0.5" max="{{ $dailyMax }}" name="lines[__i__][hours]"></td>
        <td><input class="input" name="lines[__i__][activity]" maxlength="200" placeholder="Apa yang dikerjakan?"></td>
        <td><button type="button" class="btn btn-danger btn-sm remove-line" aria-label="Hapus baris">×</button></td>
    </tr>
</template>
@endsection

@push('scripts')
<script>
    const taskMeta = @json($taskMeta);           // { taskId: { project, left } }
    const weekBefore = {{ (float) $weekHours }};
    const capacity = {{ $capacity }};
    const dailyMax = {{ $dailyMax }};
    const body = document.getElementById('lines');
    let nextIndex = {{ count($lines) }};
    const fmt = n => (Math.round(n * 10) / 10).toLocaleString('id-ID');

    function recalc() {
        let total = 0;
        const perProject = {};
        body.querySelectorAll('.line-row').forEach(row => {
            const hours = parseFloat(row.querySelector('.line-hours').value) || 0;
            const taskId = row.querySelector('.line-task').value;
            total += hours;
            if (taskId && hours > 0 && taskMeta[taskId]) {
                const p = taskMeta[taskId].project;
                perProject[p] = perProject[p] || { hours: 0, left: taskMeta[taskId].left };
                perProject[p].hours += hours;
            }
        });

        const totalEl = document.getElementById('total');
        totalEl.textContent = fmt(total);
        totalEl.parentElement.classList.toggle('text-red-600', total > dailyMax);

        const week = weekBefore + total;
        document.getElementById('week').textContent = fmt(week);
        document.getElementById('week-note').textContent = week > capacity
            ? 'Melebihi kapasitas, tercatat sebagai lembur.'
            : 'Sisa kapasitas ' + fmt(capacity - week) + ' jam.';

        const rows = Object.entries(perProject).map(([name, v]) => {
            const after = v.left - v.hours;
            return `<div class="flex justify-between gap-2"><span>${name}</span><span>sisa ${fmt(v.left)} − ${fmt(v.hours)} = <b class="${after < 0 ? 'text-red-600' : 'text-emerald-700'}">${fmt(after)} jam</b></span></div>`;
        });
        const warn = Object.values(perProject).some(v => v.left - v.hours < 0)
            ? '<p class="mt-2 rounded-lg bg-amber-50 p-2 text-xs text-amber-800">Jam melebihi sisa anggaran. PM tidak dapat menyetujui sebelum anggaran ditambah.</p>' : '';
        document.getElementById('impact').innerHTML = rows.length ? rows.join('') + warn : '<p class="muted">Pilih tugas dan isi jam.</p>';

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
    body.addEventListener('input', recalc);
    body.addEventListener('change', recalc);
    recalc();
</script>
@endpush
