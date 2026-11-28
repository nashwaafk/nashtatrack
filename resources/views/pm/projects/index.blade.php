@extends('layouts.app')
@section('title', 'Data Proyek')

@section('content')
<x-page-header title="Data Proyek" subtitle="Progres, sisa anggaran jam, dan keterlambatan dihitung otomatis.">
    <x-slot:actions><a href="{{ route('pm.projects.create') }}" class="btn btn-primary">+ Tambah Proyek</a></x-slot:actions>
</x-page-header>

<div class="card">
    {{-- Pencarian, filter, urutan --}}
    <form method="GET" class="mb-5 grid gap-3 md:grid-cols-[1fr_200px_240px_auto]">
        <input class="input" type="search" name="q" value="{{ $q }}" placeholder="Cari kode / nama / klien...">
        <select class="input" name="status" onchange="this.form.submit()">
            @foreach (['Semua', ...\App\Models\Project::STATUSES] as $option)
                <option @selected($status === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <select class="input" name="sort" onchange="this.form.submit()">
            @foreach (['due' => 'Tenggat terdekat', 'budget' => 'Sisa anggaran tersedikit', 'progress' => 'Progres tertinggi', 'contract' => 'Nilai kontrak terbesar', 'name' => 'Nama A–Z'] as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>Urutkan: {{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-soft">Cari</button>
    </form>

    <p class="mb-3 text-sm text-brand-muted">{{ $projects->count() }} proyek ditemukan</p>

    <div class="space-y-4">
    @forelse ($projects as $project)
        @php
            $b = $project->budgetInfo();
            $s = $project->scheduleInfo();
            $progress = $project->weightedProgress();
        @endphp

        <article class="rounded-2xl border border-brand-line bg-white p-5 transition hover:border-sky-200 hover:shadow-md hover:shadow-sky-900/5">

            {{-- ===== Baris 1: judul + status (kiri) | tombol aksi (kanan atas) ===== --}}
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-lg font-black text-brand-navy">{{ $project->name }}</h3>
                        <x-pill :status="$project->status" />
                        <x-pill :status="$s['state']" />
                    </div>
                    <p class="mt-1 text-sm text-brand-muted">
                        <span class="font-semibold text-slate-500">{{ $project->code }}</span>
                        · {{ $project->client->name }}
                        · Nilai kontrak {{ rupiah($project->contract_value) }}
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <a href="{{ route('pm.projects.show', $project) }}" class="btn btn-soft btn-sm">Detail</a>
                    <a href="{{ route('pm.projects.edit', $project) }}" class="btn btn-outline btn-sm">Ubah</a>
                    <form method="POST" action="{{ route('pm.projects.destroy', $project) }}" class="m-0" onsubmit="return confirm('Hapus proyek {{ $project->code }}?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                </div>
            </div>

            {{-- ===== Baris 2: ringkasan angka (4 kotak sejajar) ===== --}}
            <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-brand-muted">Periode</p>
                    <p class="mt-0.5 text-sm font-bold text-brand-navy">{{ tgl($project->start_date) }} → {{ tgl($project->end_date) }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-brand-muted">Tugas</p>
                    <p class="mt-0.5 text-sm font-bold text-brand-navy">{{ $project->tasks->count() }} tugas · {{ $project->tasks->where('status', 'Terverifikasi')->count() }} terverifikasi</p>
                </div>
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-brand-muted">Sisa anggaran jam</p>
                    <p class="mt-0.5 text-sm font-bold text-brand-navy">{{ jam($b['left']) }} <span class="font-medium text-brand-muted">dari {{ jam($b['budget']) }}</span></p>
                </div>
                <div @class(['rounded-xl px-4 py-3', 'bg-red-50' => $s['penalty'] > 0, 'bg-slate-50' => $s['penalty'] == 0])>
                    <p @class(['text-[11px] font-bold uppercase tracking-wider', 'text-red-500' => $s['penalty'] > 0, 'text-brand-muted' => $s['penalty'] == 0])>Estimasi denda</p>
                    <p @class(['mt-0.5 text-sm font-bold', 'text-red-600' => $s['penalty'] > 0, 'text-brand-navy' => $s['penalty'] == 0])>{{ $s['penalty'] > 0 ? rupiah($s['penalty']) : 'Tidak ada' }}</p>
                </div>
            </div>

            {{-- ===== Baris 3: progres & anggaran — bar penuh selebar kotak ===== --}}
            <div class="mt-4 space-y-3">
                <div>
                    <div class="mb-1.5 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-600">Progres pekerjaan (berbobot)</span>
                        <span class="font-black text-brand-navy">{{ $progress }}%</span>
                    </div>
                    <x-bar :value="$progress" />
                </div>
                <div>
                    <div class="mb-1.5 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-600">Anggaran jam terpakai · {{ jam($b['used']) }} dari {{ jam($b['budget']) }}</span>
                        <span class="flex items-center gap-2"><span class="font-black text-brand-navy">{{ $b['pct'] }}%</span><x-pill :status="$b['state']" /></span>
                    </div>
                    <x-bar :value="$b['pct']" :state="$b['state']" />
                </div>
            </div>
        </article>
    @empty
        <p class="rounded-xl border border-dashed border-sky-200 p-8 text-center text-sm text-brand-muted">Tidak ada proyek sesuai pencarian/filter.</p>
    @endforelse
    </div>
</div>
@endsection