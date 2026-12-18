@extends('layouts.app')
@section('title', 'Kehadiran')

@section('content')
@php /** @var \Illuminate\Support\Carbon $date */ @endphp
<x-page-header title="Daily Attendance Management" subtitle="Filter kehadiran berdasarkan tanggal dan kompetensi.">
    <x-slot:actions><a href="{{ route('admin.corrections.index') }}" class="btn btn-soft">Tinjau koreksi →</a></x-slot:actions>
</x-page-header>

<div class="card">
        <form method="GET" class="nt-filter mb-4">
        <div>
            <label class="label" for="date">Tanggal</label>
            <input class="input" type="date" id="date" name="date" max="{{ today()->toDateString() }}" value="{{ $date->toDateString() }}" onchange="this.form.submit()">
        </div>
        <div>
            <label class="label" for="department">Kompetensi</label>
            <select class="input" id="department" name="department" onchange="this.form.submit()">
                @foreach (['Semua', ...$departments] as $d)
                    <option @selected($department === $d)>{{ $d }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Karyawan</th><th>Bagian</th><th>Check-in</th><th>Check-out</th><th>Lokasi</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="font-bold text-brand-navy">{{ $row['user']->name }}</td>
                    <td>{{ $row['user']->department }}</td>
                    <td>{{ \App\Models\Attendance::hm($row['attendance']?->check_in) }}</td>
                    <td>{{ \App\Models\Attendance::hm($row['attendance']?->check_out) }}</td>
                    <td class="min-w-[12rem] whitespace-normal text-xs">
                        @php $a = $row['attendance']; @endphp
                        @if ($a?->mapsUrl('in'))
                            <a href="{{ $a->mapsUrl('in') }}" target="_blank" rel="noopener" class="font-semibold text-brand-navy hover:text-brand-teal hover:underline" title="{{ $a->placeLabel('in') }}">{{ $a->shortPlace('in') }}</a>
                            <span class="text-brand-muted">Lihat peta ↗</span>
                        @else
                            {{ $a?->placeLabel('in') ?? '—' }}
                        @endif
                    </td>
                    <td><x-pill :status="$row['status']" /></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-6 text-center">Tidak ada karyawan pada filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
