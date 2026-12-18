@extends('layouts.app')
@section('title', 'Produktivitas Karyawan')

@section('content')
<x-page-header title="Produktivitas Karyawan" subtitle="Indikator dari data tugas, laporan harian & kehadiran, bukan keputusan penilaian otomatis." />

<div class="card">
    <form method="GET" class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <select class="input" style="width: 100%; max-width: 17rem" name="period" onchange="this.form.submit()" aria-label="Periode">
            @foreach ($periods as $key => $label)
                <option value="{{ $key }}" @selected($period === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <p class="muted">{{ tgl($from) }} – {{ tgl($to) }}</p>
    </form>

    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Karyawan</th><th>Kompetensi</th><th>Tugas</th><th>Terverifikasi</th><th>TCR*</th><th>Lewat tenggat</th><th>Laporan harian</th><th>Kehadiran**</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="font-bold text-brand-navy">{{ $row['user']->name }}</td>
                    <td>{{ $row['user']->department }}</td>
                    <td>{{ $row['tasks'] }}</td>
                    <td>{{ $row['verified'] }}</td>
                    <td>{{ $row['tcr'] }}%</td>
                    <td>@if ($row['late']) <x-pill :status="'Lewat '.$row['late'].' tugas'" /> @else 0 @endif</td>
                    <td>{{ $row['reports'] }} hari</td>
                    <td>{{ $row['present'] }} hari <span class="block text-xs text-brand-muted">{{ $row['onTime'] }} tepat waktu</span></td>
                    <td><a href="{{ route('owner.productivity.show', [$row['user'], 'period' => $period]) }}" class="btn btn-soft btn-sm">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-6 text-center">Tidak ada Engineer pada filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-4 rounded-xl bg-sky-50 p-4 text-xs leading-relaxed text-slate-600">
        * TCR (Task Completion Rate) = tugas Terverifikasi ÷ seluruh tugas.<br>
        ** Kehadiran = hari dengan check-in pada periode ini; tepat waktu = check-in paling lambat {{ config('nashtatrack.work_start') }}.
        Angka ini indikator awal dan belum menggantikan evaluasi atasan.
    </p>
</div>
@endsection
