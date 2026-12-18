@extends('layouts.app')
@section('title', 'Data Proyek')

@section('content')
<x-page-header title="Data Proyek" subtitle="Progres, kesehatan proyek, dan keterlambatan dihitung otomatis.">
    <x-slot:actions><a href="{{ route('pm.projects.create') }}" class="btn btn-primary">+ Tambah Proyek</a></x-slot:actions>
</x-page-header>

<div class="card">
    {{-- Pencarian, filter, urutan --}}
        <form method="GET" class="nt-filter mb-5">
        <input class="input" type="search" name="q" value="{{ $q }}" placeholder="Cari kode / nama / klien...">
        <select class="input" name="status" onchange="this.form.submit()">
            @foreach (['Semua', ...\App\Models\Project::STATUSES] as $option)
                <option @selected($status === $option)>{{ $option === 'Semua' ? 'Semua status' : $option }}</option>
            @endforeach
        </select>
        <select class="input" name="sort" onchange="this.form.submit()">
            @foreach (['due' => 'Tenggat terdekat', 'health' => 'Paling berisiko', 'progress' => 'Progres tertinggi', 'contract' => 'Nilai kontrak terbesar', 'name' => 'Nama A–Z'] as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>Urutkan: {{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-soft justify-center">Cari</button>
    </form>

    <p class="mb-3 text-sm text-brand-muted">{{ $projects->count() }} proyek ditemukan</p>

    <div class="space-y-4">
    @forelse ($projects as $project)
        @php
            $s = $project->scheduleInfo();
            $h = $project->healthInfo();
            $duration = \Illuminate\Support\Carbon::parse($project->start_date)->diffInDays(\Illuminate\Support\Carbon::parse($project->end_date));
        @endphp

        <article class="rounded-2xl border border-brand-line bg-white p-5 transition hover:border-sky-200 hover:shadow-md hover:shadow-sky-900/5">

                        {{-- ===== Baris 1: nama + kode + status (kiri) | tombol aksi (kanan atas) ===== --}}
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-lg font-black text-brand-navy">{{ $project->name }}</h3>
                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-500">{{ $project->code }}</span>
                        <x-pill :status="$project->status" />
                        {{-- Proyek Direncanakan cukup 1 status; jadwal & kesehatan muncul setelah tugas mulai dikerjakan --}}
                        @unless ($project->status === 'Direncanakan')
                            <x-pill :status="$s['state']" />
                            <x-pill :status="$h['status']" />
                        @endunless
                    </div>
                    {{-- Baris 2: klien · periode --}}
                    <p class="mt-1 text-sm text-brand-muted">
                        <span class="font-semibold text-slate-600">{{ $project->client->name }}</span>
                        <span class="mx-1.5">·</span>
                        <span class="whitespace-nowrap">{{ tgl($project->start_date) }} → {{ tgl($project->end_date) }}</span>
                        <span class="whitespace-nowrap text-xs">({{ (int) $duration }} hari)</span>
                    </p>
                </div>

                <div class="flex shrink-0 gap-2">
                    <a href="{{ route('pm.projects.show', $project) }}" class="btn btn-soft btn-sm">Detail</a>
                    <a href="{{ route('pm.projects.edit', $project) }}" class="btn btn-outline btn-sm">Ubah</a>
                    <form method="POST" action="{{ route('pm.projects.destroy', $project) }}" onsubmit="return confirm('Hapus proyek {{ $project->code }} – {{ $project->name }}?\n\n{{ $project->tasks->count() }} tugas dan laporan harian proyek ini akan ikut TERHAPUS PERMANEN.\n\nLanjutkan?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                </div>
            </div>

            {{-- ===== Baris 3: progres vs waktu berjalan — bar penuh selebar kartu ===== --}}
            <div class="mt-4 space-y-3">
                <div>
                    <div class="mb-1.5 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-600">Progres pekerjaan</span>
                        <span class="font-black text-brand-navy">{{ $h['progress'] }}%</span>
                    </div>
                    <x-bar :value="$h['progress']" />
                </div>
                <div>
                    <div class="mb-1.5 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-600">Waktu berjalan</span>
                        <span class="font-black text-brand-navy">{{ $h['elapsed'] }}%</span>
                    </div>
                    <x-bar :value="$h['elapsed']" tone="navy" />
                </div>
                <p class="text-xs text-brand-muted">ⓘ {{ $h['reason'] }}</p>
            </div>
        </article>
    @empty
        <p class="rounded-xl border border-dashed border-sky-200 p-8 text-center text-sm text-brand-muted">Tidak ada proyek sesuai pencarian/filter.</p>
    @endforelse
    </div>
</div>
@endsection
