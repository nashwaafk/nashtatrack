@extends('layouts.app')
@section('title', 'Detail Koreksi')

@php $inlineErrors = true; @endphp

@section('content')
<x-page-header title="Koreksi presensi" :subtitle="$correction->user->name.' · '.tgl($correction->date)">
    <x-slot:actions><x-pill :status="$correction->status" /></x-slot:actions>
</x-page-header>

<div class="grid gap-5 xl:grid-cols-[1.2fr_.8fr]">
    <div class="card">
        <div class="grid gap-4 md:grid-cols-2">
            <div class="rounded-xl bg-slate-50 p-4">
                <h3 class="font-bold">Catatan asli</h3>
                <p class="mt-2 text-sm">Masuk: <b>{{ \App\Models\Attendance::hm($original?->check_in) }}</b><br>
                    Pulang: <b>{{ \App\Models\Attendance::hm($original?->check_out) }}</b></p>
            </div>
            <div class="rounded-xl bg-teal-50 p-4">
                <h3 class="font-bold">Permintaan koreksi</h3>
                <p class="mt-2 text-sm">Masuk: <b>{{ \App\Models\Attendance::hm($correction->after_in) }}</b><br>
                    Pulang: <b>{{ \App\Models\Attendance::hm($correction->after_out) }}</b></p>
            </div>
        </div>
        <p class="mt-4 text-sm"><b>Alasan:</b> {{ $correction->reason }}</p>
        <p class="mt-2 text-sm"><b>Lampiran:</b>
            @if ($correction->evidence_path)
                <a href="{{ asset('storage/'.$correction->evidence_path) }}" target="_blank" class="text-teal-700 underline">Buka lampiran</a>
            @else Tidak ada @endif
        </p>
        @if ($correction->note)
            <p class="mt-3 rounded-xl bg-red-50 p-3 text-sm text-red-700"><b>Alasan penolakan:</b> {{ $correction->note }}</p>
        @endif
    </div>

    <div class="card">
        @if ($correction->status === 'Menunggu')
            <form method="POST" action="{{ route('admin.corrections.approve', $correction) }}">
                @csrf
                <button class="btn btn-primary w-full">✓ Setujui koreksi</button>
            </form>
            <form method="POST" action="{{ route('admin.corrections.reject', $correction) }}" class="mt-5" novalidate>
                @csrf
                <label class="label" for="note">Alasan jika ditolak *</label>
                <textarea class="input" id="note" name="note" rows="3" placeholder="Contoh: bukti belum sesuai.">{{ old('note') }}</textarea>
                @error('note') <p class="error">{{ $message }}</p> @enderror
                <button class="btn btn-danger mt-3 w-full">Tolak</button>
            </form>
        @else
            <p class="text-sm">Diproses oleh <b>{{ $correction->reviewer?->name ?? '-' }}</b>.</p>
        @endif
        <a href="{{ route('admin.corrections.index') }}" class="btn btn-outline mt-4 w-full">Kembali</a>
    </div>
</div>
@endsection
