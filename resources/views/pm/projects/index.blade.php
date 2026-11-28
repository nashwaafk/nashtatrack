@extends('layouts.app')
@section('title', 'Data Proyek')

@section('content')
<x-page-header title="Data Proyek" subtitle="Progres, sisa anggaran jam, dan keterlambatan dihitung otomatis.">
    <x-slot:actions><a href="{{ route('pm.projects.create') }}" class="btn btn-primary">+ Tambah Proyek</a></x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <input class="input md:w-80" type="search" name="q" value="{{ $q }}" placeholder="Cari kode / nama / klien...">
        <select class="input md:w-48" name="status" onchange="this.form.submit()">
            @foreach (['Semua', ...\App\Models\Project::STATUSES] as $option)
                <option @selected($status === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <select class="input md:w-64" name="sort" onchange="this.form.submit()">
            @foreach (['due' => 'Tenggat terdekat', 'budget' => 'Sisa anggaran tersedikit', 'progress' => 'Progres tertinggi', 'contract' => 'Nilai kontrak terbesar', 'name' => 'Nama A–Z'] as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>Urutkan: {{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-soft">Cari</button>
    </form>

    @forelse ($projects as $project)
        @php
            $b = $project->budgetInfo();
            $s = $project->scheduleInfo();
            $progress = $project->weightedProgress();
        @endphp
        <article class="my-3 flex flex-col gap-4 rounded-xl border border-brand-line bg-slate-50/40 p-5 md:flex-row md:items-center">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-base font-bold">{{ $project->name }}</h3>
                    <x-pill :status="$project->status" /><x-pill :status="$s['state']" />
                </div>
                <p class="text-xs text-brand-muted">{{ $project->code }} · {{ $project->client->name }} · Nilai kontrak {{ rupiah($project->contract_value) }}</p>
                <div class="mt-2 flex flex-wrap gap-2 text-[11px] font-bold text-sky-700">
                    <span class="rounded-full bg-sky-50 px-2.5 py-1">{{ tgl($project->start_date) }} → {{ tgl($project->end_date) }}</span>
                    <span class="rounded-full bg-sky-50 px-2.5 py-1">{{ $project->tasks->count() }} tugas</span>
                    <span class="rounded-full bg-sky-50 px-2.5 py-1">{{ $progress }}% progres berbobot</span>
                    @if ($s['penalty'] > 0)
                        <span class="rounded-full bg-red-50 px-2.5 py-1 text-red-600">Estimasi denda {{ rupiah($s['penalty']) }}</span>
                    @endif
                </div>
                <x-bar :value="$progress" class="mt-3" />
                <div class="mt-3 flex items-center justify-between text-xs text-brand-muted">
                    <span>Anggaran jam: <b>{{ jam($b['used']) }}</b> terpakai dari {{ jam($b['budget']) }} · sisa <b>{{ jam($b['left']) }}</b></span>
                    <x-pill :status="$b['state']" />
                </div>
                <x-bar :value="$b['pct']" :state="$b['state']" class="mt-1" />
            </div>
            <div class="flex gap-2">
                <a href="{{ route('pm.projects.show', $project) }}" class="btn btn-soft btn-sm">Detail</a>
                <a href="{{ route('pm.projects.edit', $project) }}" class="btn btn-outline btn-sm">Ubah</a>
                <form method="POST" action="{{ route('pm.projects.destroy', $project) }}" onsubmit="return confirm('Hapus proyek {{ $project->code }}?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm">Hapus</button>
                </form>
            </div>
        </article>
    @empty
        <p class="rounded-xl border border-dashed border-sky-200 p-6 text-center text-sm text-brand-muted">Tidak ada proyek sesuai pencarian/filter.</p>
    @endforelse
</div>
@endsection
