@extends('layouts.app')
@section('title', 'Tugas Saya')

@section('content')
<x-page-header title="Tugas Saya" subtitle="Temukan dan perbarui progres pekerjaan dalam satu alur." />

<div class="card">
    {{-- Pencarian, filter, urutan (fitur 07) --}}
    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <input class="input md:w-80" type="search" name="q" value="{{ $q }}" placeholder="Cari nama tugas / proyek...">
        <select class="input md:w-56" name="status" onchange="this.form.submit()">
            @foreach (['Semua', ...\App\Models\Task::STATUSES] as $option)
                <option @selected($status === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <select class="input md:w-60" name="sort" onchange="this.form.submit()">
            @foreach (['due' => 'Tenggat terdekat', 'progress' => 'Progres tertinggi', 'est' => 'Estimasi jam terbesar', 'name' => 'Nama A–Z'] as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>Urutkan: {{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-soft">Cari</button>
    </form>

    <p class="muted">{{ $tasks->count() }} tugas ditemukan</p>
    @forelse ($tasks as $task)
        <x-task-card :task="$task">
            <a href="{{ route('engineer.tasks.edit', $task) }}" class="btn btn-primary btn-sm">Lihat / Update</a>
        </x-task-card>
    @empty
        <p class="mt-4 rounded-xl border border-dashed border-sky-200 p-6 text-center text-sm text-brand-muted">Tidak ada tugas sesuai pencarian/filter.</p>
    @endforelse
</div>
@endsection
