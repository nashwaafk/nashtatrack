@extends('layouts.app')
@section('title', 'Persetujuan Lembur')

@section('content')
<x-page-header title="Persetujuan Lembur" subtitle="Setujui atau tolak pengajuan lembur Engineer. Batas 4 jam/hari & 18 jam/minggu dicek otomatis." />

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Menunggu persetujuan" :value="$waitingCount" icon="clock" :href="route('pm.overtimes.index')" cta="Tinjau" />
    <x-metric label="Lembur tim minggu ini" :value="jam($weekTeamHours)" accent="teal" icon="users" hint="Hari kerja · diajukan + disetujui + selesai" />
    <x-metric label="Pada daftar ini" :value="$overtimes->count().' pengajuan'" accent="blue" icon="chart" :hint="durasi($overtimes->sum('planned_hours')).' direncanakan'" />
</div>

<div class="card">
    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <input class="input md:w-80" type="search" name="q" value="{{ $q }}" placeholder="Cari no. / Engineer / proyek...">
        <select class="input md:w-48" name="status" onchange="this.form.submit()">
            @foreach (['Semua', ...\App\Models\Overtime::STATUSES] as $option)
                <option @selected($status === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <select class="input md:w-56" name="sort" onchange="this.form.submit()">
            @foreach (['date' => 'Tanggal terdekat', 'hours' => 'Durasi terlama'] as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>Urutkan: {{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-soft">Cari</button>
    </form>

    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>No.</th><th>Engineer</th><th>Tanggal</th><th>Jadwal</th><th>Durasi</th><th>Proyek</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($overtimes as $ot)
                <tr>
                    <td class="whitespace-nowrap font-bold">{{ $ot->number }}</td>
                    <td>{{ $ot->user->name }}</td>
                    <td>{{ $ot->work_date->translatedFormat('D, d M') }}<span class="block text-xs text-brand-muted">{{ $ot->day_type }}</span></td>
                    <td class="whitespace-nowrap">{{ $ot->timeRange() }}</td>
                    <td class="font-bold">{{ durasi($ot->status === 'Selesai' ? $ot->actual_hours : $ot->planned_hours) }}</td>
                    <td>{{ $ot->project?->name ?? 'Internal' }}</td>
                    <td><x-pill :status="$ot->status" /></td>
                    <td><a href="{{ route('pm.overtimes.show', $ot) }}" @class(['btn btn-sm', 'btn-primary' => $ot->status === 'Diajukan', 'btn-soft' => $ot->status !== 'Diajukan'])>{{ $ot->status === 'Diajukan' ? 'Tinjau' : 'Detail' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-6 text-center">Tidak ada pengajuan lembur sesuai filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
