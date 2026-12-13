@extends('layouts.app')
@section('title', 'Executive Dashboard')

@section('content')
<x-greeting subtitle="Gambaran portofolio proyek, progres pekerjaan, dan biaya lembur.">
    <a href="{{ route('owner.overtimes.index') }}" class="btn btn-primary">Biaya lembur →</a>
    <a href="{{ route('owner.productivity.index') }}" class="btn btn-outline">Produktivitas</a>
</x-greeting>

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Progres portofolio" :value="$portfolioProgress.'%'" icon="chart"
              :hint="$verified.' dari '.$taskCount.' tugas terverifikasi'" />
    <x-metric label="Biaya lembur (bulan ini)" :value="rupiah($monthOvertime->sum('pay_amount'))" accent="teal" icon="money"
              :href="route('owner.overtimes.index')" :hint="jam($monthOvertime->sum('actual_hours')).' lembur terealisasi'" />
    <x-metric label="Estimasi denda keterlambatan" :value="rupiah($totalPenalty)" accent="red" icon="money"
              :hint="$lateProjects.' proyek melewati tenggat'" />
</div>

<div class="grid gap-5 xl:grid-cols-[1.15fr_.85fr]">
    <div class="space-y-5">
        <div class="card">
            <h2 class="card-title mb-2">Portfolio Performance</h2>
            @foreach ($projects as $project)
                @php $progress = $project->progress(); @endphp
                <div class="grid grid-cols-[1fr_60px] items-center gap-3 border-b border-slate-100 py-3 last:border-0">
                    <div>
                        <div class="flex justify-between text-sm">
                            <b>{{ $project->name }}</b>
                            <span class="text-xs text-brand-muted">{{ $project->client->name }} · {{ $project->tasks->where('status', 'Menunggu Verifikasi')->count() }} menunggu PM</span>
                        </div>
                        <x-bar :value="$progress" class="mt-2" />
                    </div>
                    <b class="text-right">{{ $progress }}%</b>
                </div>
            @endforeach
        </div>

        <div class="card">
            <div class="flex items-center justify-between">
                <h2 class="card-title">Perhatian manajemen</h2>
                <x-pill status="Menunggu" />
            </div>
            @forelse ($attention as $task)
                <div class="my-3 flex items-center justify-between gap-3 rounded-xl border border-brand-line p-4">
                    <div>
                        <b class="text-sm">{{ $task->project->name }}</b>
                        <p class="text-xs text-brand-muted">{{ $task->name }} — {{ $task->issue ?? 'Menunggu verifikasi PM' }}</p>
                    </div>
                    <x-pill :status="$task->status" />
                </div>
            @empty
                <p class="muted mt-3">Tidak ada item prioritas.</p>
            @endforelse
        </div>
    </div>

    <div class="space-y-5">
        <div class="card">
            <h2 class="card-title">Task Completion</h2>
            @php $rate = $taskCount ? round($verified / $taskCount * 100) : 0; @endphp
            <p class="my-3 text-4xl font-black text-brand-navy">{{ $rate }}%</p>
            <x-bar :value="$rate" />
            <p class="muted mt-2">{{ $verified }} dari {{ $taskCount }} tugas terverifikasi PM</p>
        </div>
        <x-project-health :projects="$projects->where('status', '!=', 'Selesai')" />
    </div>
</div>
@endsection
