@extends('layouts.app')
@section('title', 'Produktivitas Karyawan')

@section('content')
<x-page-header title="Produktivitas Karyawan" subtitle="Indikator dari data tugas, laporan harian & lembur, bukan keputusan penilaian otomatis." />

<div class="card">
    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <select class="input md:w-52" name="period" onchange="this.form.submit()">
            @foreach ($periods as $key => $label)
                <option value="{{ $key }}" @selected($period === $key)>Periode: {{ $label }}</option>
            @endforeach
        </select>
        <select class="input md:w-52" name="department" onchange="this.form.submit()">
            @foreach (['Semua', ...$departments] as $d)
                <option @selected($department === $d)>{{ $d }}</option>
            @endforeach
        </select>
        <select class="input md:w-60" name="sort" onchange="this.form.submit()">
            @foreach (['tcr' => 'TCR', 'overtime' => 'Jam lembur', 'late' => 'Tugas lewat tenggat', 'name' => 'Nama A–Z'] as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>Urutkan: {{ $label }}</option>
            @endforeach
        </select>
    </form>
    <p class="muted mb-3">{{ tgl($from) }} – {{ tgl($to) }}</p>

    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Karyawan</th><th>Kompetensi</th><th>Tugas</th><th>Terverifikasi</th><th>TCR*</th><th>Lewat tenggat</th><th>Laporan harian</th><th>Lembur**</th><th></th></tr></thead>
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
                    <td>{{ durasi($row['overtime']) }} <span class="block text-xs text-brand-muted">{{ rupiah($row['overtimePay']) }}</span></td>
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
        ** Lembur = jam lembur <b>terealisasi</b> (dari absensi) beserta upahnya sesuai PP 35/2021.
        Angka ini indikator awal dan belum menggantikan evaluasi atasan.
    </p>
</div>
@endsection
