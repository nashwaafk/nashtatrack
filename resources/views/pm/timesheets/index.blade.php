@extends('layouts.app')
@section('title', 'Persetujuan Timesheet')

@section('content')
<x-page-header title="Persetujuan Timesheet" subtitle="Timesheet yang disetujui otomatis mengurangi anggaran jam proyek." />

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Menunggu persetujuan" :value="$waitingCount" />
    <x-metric label="Jam pada daftar ini" :value="jam($timesheets->sum(fn ($t) => $t->totalHours()))" accent="teal" />
    <x-metric label="Proyek anggaran menipis/habis" :value="$lowBudgetCount" accent="red" />
</div>

<div class="card">
    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <input class="input md:w-80" type="search" name="q" value="{{ $q }}" placeholder="Cari no. / Engineer / proyek...">
        <select class="input md:w-44" name="status" onchange="this.form.submit()">
            @foreach (['Semua', 'Diajukan', 'Disetujui', 'Ditolak'] as $option)
                <option @selected($status === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <select class="input md:w-60" name="sort" onchange="this.form.submit()">
            @foreach (['new' => 'Tanggal terbaru', 'old' => 'Tanggal terlama', 'hours' => 'Total jam terbesar'] as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>Urutkan: {{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-soft">Cari</button>
    </form>

    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>No.</th><th>Engineer</th><th>Tanggal</th><th>Proyek</th><th>Total jam</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($timesheets as $ts)
                <tr>
                    <td class="font-bold">{{ $ts->number }}</td>
                    <td>{{ $ts->user->name }}</td>
                    <td>{{ tgl($ts->work_date) }}</td>
                    <td>{{ $ts->projectNames() }}</td>
                    <td class="font-bold">{{ jam($ts->totalHours()) }}</td>
                    <td><x-pill :status="$ts->status" /></td>
                    <td><a href="{{ route('pm.timesheets.show', $ts) }}" @class(['btn btn-sm', 'btn-primary' => $ts->status === 'Diajukan', 'btn-soft' => $ts->status !== 'Diajukan'])>{{ $ts->status === 'Diajukan' ? 'Tinjau' : 'Detail' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-6 text-center">Tidak ada timesheet sesuai pencarian/filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
