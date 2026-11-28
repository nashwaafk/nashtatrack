@extends('layouts.app')
@section('title', $project->exists ? 'Ubah Proyek' : 'Tambah Proyek')

@php $inlineErrors = true; @endphp

@section('content')
<x-page-header :title="$project->exists ? 'Ubah data proyek' : 'Tambah proyek baru'" subtitle="Kolom bertanda * wajib diisi." />

<form method="POST" novalidate class="card max-w-4xl"
      action="{{ $project->exists ? route('pm.projects.update', $project) : route('pm.projects.store') }}">
    @csrf
    @if ($project->exists) @method('PUT') @endif

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="label" for="code">Kode proyek *</label>
            <input class="input" id="code" name="code" value="{{ old('code', $project->code) }}" placeholder="PRJ-005">
            @error('code') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="name">Nama proyek *</label>
            <input class="input" id="name" name="name" value="{{ old('name', $project->name) }}">
            @error('name') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="client_id">Klien *</label>
            <select class="input" id="client_id" name="client_id">
                <option value="">— pilih dari data Klien —</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected((string) old('client_id', $project->client_id) === (string) $client->id)>{{ $client->name }} ({{ $client->sector }})</option>
                @endforeach
            </select>
            @error('client_id') <p class="error">{{ $message }}</p> @enderror
            <p class="mt-1 text-xs text-brand-muted">Klien baru ditambahkan di menu <a href="{{ route('pm.clients.create') }}" class="underline">Klien</a>.</p>
        </div>
        <div>
            <label class="label" for="status">Status proyek *</label>
            <select class="input" id="status" name="status">
                @foreach (\App\Models\Project::STATUSES as $s)
                    <option @selected(old('status', $project->status) === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="start_date">Tanggal mulai *</label>
            <input class="input" type="date" id="start_date" name="start_date" value="{{ old('start_date', $project->start_date?->toDateString()) }}">
            @error('start_date') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="end_date">Tanggal selesai (tenggat kontrak) *</label>
            <input class="input" type="date" id="end_date" name="end_date" value="{{ old('end_date', $project->end_date?->toDateString()) }}">
            @error('end_date') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="budget_hours">Anggaran jam kerja (man-hour) *</label>
            <input class="input" type="number" min="1" id="budget_hours" name="budget_hours" value="{{ old('budget_hours', $project->budget_hours) }}">
            <p class="mt-1 text-xs text-brand-muted">Berfungsi seperti "stok": berkurang otomatis setiap timesheet disetujui.
                @if ($project->exists) Terpakai saat ini: <b>{{ jam($project->usedHours()) }}</b>. @endif</p>
            @error('budget_hours') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="contract_value">Nilai kontrak (Rp) *</label>
            <input class="input" type="number" min="0" step="1000000" id="contract_value" name="contract_value" value="{{ old('contract_value', $project->contract_value) }}">
            <p class="mt-1 text-xs text-brand-muted">Dasar estimasi denda keterlambatan 1‰ per hari.</p>
            @error('contract_value') <p class="error">{{ $message }}</p> @enderror
        </div>
    </div>

    <label class="label mt-4" for="notes">Deskripsi proyek</label>
    <textarea class="input" id="notes" name="notes" rows="3">{{ old('notes', $project->notes) }}</textarea>
    @error('notes') <p class="error">{{ $message }}</p> @enderror

    <div class="mt-6 flex justify-end gap-2">
        <a href="{{ $project->exists ? route('pm.projects.show', $project) : route('pm.projects.index') }}" class="btn btn-outline">Batal</a>
        <button class="btn btn-primary">{{ $project->exists ? 'Simpan perubahan' : 'Simpan proyek' }}</button>
    </div>
</form>
@endsection
