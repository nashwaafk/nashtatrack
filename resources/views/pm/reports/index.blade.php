@extends('layouts.app')
@section('title', 'Laporan')

@section('content')
<x-page-header title="Rekap Laporan" subtitle="Pilih jenis laporan, proyek, dan periode, lalu unduh CSV atau PDF." />

<form method="GET" action="{{ route('pm.reports.index') }}" class="card mb-6">
    <div class="grid gap-4 md:grid-cols-4">
        <div>
            <label class="label" for="type">Jenis laporan</label>
            <select class="input" id="type" name="type">
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="project_id">Proyek</label>
            <select class="input" id="project_id" name="project_id">
                <option value="">Semua proyek</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}" @selected((string) $filters['project_id'] === (string) $project->id)>{{ $project->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="start">Awal periode</label>
            <input class="input" type="date" id="start" name="start" value="{{ $filters['start'] }}">
        </div>
        <div>
            <label class="label" for="end">Akhir periode</label>
            <input class="input" type="date" id="end" name="end" value="{{ $filters['end'] }}">
        </div>
    </div>
    <div class="mt-4 flex flex-wrap gap-2">
        <button class="btn btn-soft">Tampilkan</button>
        <button class="btn btn-primary" formaction="{{ route('pm.reports.export') }}" name="format" value="csv">⇩ Unduh CSV (Excel)</button>
        <button class="btn btn-teal" formaction="{{ route('pm.reports.export') }}" name="format" value="pdf">⇩ Unduh PDF</button>
    </div>
</form>

<div class="card">
    <h2 class="card-title mb-3">{{ $types[$filters['type']] }} — pratinjau ({{ count($rows) }} baris)</h2>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr>@foreach ($header as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($header) }}" class="py-6 text-center">Tidak ada data pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
