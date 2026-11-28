@extends('layouts.app')
@section('title', 'Koreksi Presensi')

@php $inlineErrors = true; @endphp

@section('content')
<x-page-header title="Koreksi Presensi" subtitle="Ajukan perbaikan jam absensi jika ada kendala pencatatan." />

<div class="grid gap-5 xl:grid-cols-2">
    <form method="POST" action="{{ route('engineer.corrections.store') }}" enctype="multipart/form-data" class="card" novalidate>
        @csrf
        <h2 class="card-title">Ajukan koreksi</h2>
        <p class="muted mb-4">Pengajuan masuk ke Admin/HR untuk diverifikasi.</p>

        <label class="label" for="date">Tanggal absensi *</label>
        <input class="input" type="date" id="date" name="date" max="{{ today()->toDateString() }}" value="{{ old('date', today()->toDateString()) }}">
        @error('date') <p class="error">{{ $message }}</p> @enderror

        <div class="mt-4 grid grid-cols-2 gap-4">
            <div>
                <label class="label" for="after_in">Jam masuk *</label>
                <input class="input" type="time" id="after_in" name="after_in" value="{{ old('after_in', '08:30') }}">
                @error('after_in') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="after_out">Jam pulang *</label>
                <input class="input" type="time" id="after_out" name="after_out" value="{{ old('after_out', '17:00') }}">
                @error('after_out') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>

        <label class="label mt-4" for="reason">Alasan koreksi * (min. 10 karakter)</label>
        <textarea class="input" id="reason" name="reason" rows="3">{{ old('reason') }}</textarea>
        @error('reason') <p class="error">{{ $message }}</p> @enderror

        <label class="label mt-4" for="evidence">Lampiran (opsional, jpg/png/pdf)</label>
        <input class="input" type="file" id="evidence" name="evidence">
        @error('evidence') <p class="error">{{ $message }}</p> @enderror

        <button class="btn btn-primary mt-5">Kirim pengajuan</button>
    </form>

    <div class="card">
        <h2 class="card-title mb-3">Riwayat pengajuan</h2>
        @forelse ($corrections as $c)
            <div class="my-3 flex items-start justify-between gap-3 rounded-xl border border-brand-line p-4">
                <div>
                    <b>{{ tgl($c->date) }}</b> · {{ \App\Models\Attendance::hm($c->after_in) }}–{{ \App\Models\Attendance::hm($c->after_out) }}
                    <p class="text-xs text-brand-muted">{{ $c->reason }}</p>
                    @if ($c->note) <p class="text-xs text-red-600">Catatan HR: {{ $c->note }}</p> @endif
                </div>
                <x-pill :status="$c->status" />
            </div>
        @empty
            <p class="muted">Belum pernah mengajukan koreksi.</p>
        @endforelse
    </div>
</div>
@endsection
