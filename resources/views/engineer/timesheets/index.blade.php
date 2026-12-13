@extends('layouts.app')
@section('title', 'Laporan Harian')

@section('content')
<x-page-header title="Laporan Harian" subtitle="Catat aktivitas per tugas setiap hari, lalu ajukan ke Project Manager.">
    <x-slot:actions>
        <a href="{{ route('engineer.timesheets.create') }}" class="btn btn-primary">+ Buat laporan</a>
    </x-slot:actions>
</x-page-header>

<div class="grid gap-5 xl:grid-cols-[1.3fr_.7fr]">
    <div class="card">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-1.5">
                @foreach (['Semua', ...\App\Models\Timesheet::STATUSES] as $option)
                    <a href="{{ request()->fullUrlWithQuery(['status' => $option, 'page' => null]) }}"
                       @class(['rounded-full px-3 py-1.5 text-xs font-bold', 'bg-teal-100 text-teal-800' => $status === $option, 'bg-slate-100 text-slate-500' => $status !== $option])>{{ $option }}</a>
                @endforeach
            </div>
            <form method="GET">
                <input type="hidden" name="status" value="{{ $status }}">
                <select name="sort" class="input" onchange="this.form.submit()">
                    <option value="new" @selected($sort === 'new')>Urutkan: Tanggal terbaru</option>
                    <option value="old" @selected($sort === 'old')>Urutkan: Tanggal terlama</option>
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>No.</th><th>Tanggal</th><th>Aktivitas</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($timesheets as $ts)
                    <tr>
                        <td class="font-bold">{{ $ts->number }}</td>
                        <td>{{ tgl($ts->work_date) }}</td>
                        <td>{{ $ts->lines->count() }} tugas</td>
                        <td>
                            <x-pill :status="$ts->status" />
                            @if ($ts->status === 'Ditolak' && $ts->review_note)
                                <p class="mt-1 text-xs text-red-600">{{ $ts->review_note }}</p>
                            @endif
                        </td>
                        <td class="space-x-1 whitespace-nowrap">
                            <a href="{{ route('engineer.timesheets.show', $ts) }}" class="btn btn-soft btn-sm">Detail</a>
                            @if ($ts->isEditable())
                                <a href="{{ route('engineer.timesheets.edit', $ts) }}" class="btn btn-outline btn-sm">{{ $ts->status === 'Ditolak' ? 'Perbaiki' : 'Ubah' }}</a>
                            @endif
                            @if ($ts->status === 'Draft')
                                <form method="POST" action="{{ route('engineer.timesheets.destroy', $ts) }}" class="inline" onsubmit="return confirm('Hapus draft {{ $ts->number }}?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center">Belum ada laporan dengan status ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $timesheets->links() }}</div>
    </div>

    <div class="space-y-5">
        <div class="grid grid-cols-2 gap-3">
            <x-metric label="Menunggu PM" :value="$waitingCount" accent="teal" icon="clock" />
            <x-metric label="Perlu diperbaiki" :value="$rejectedCount" accent="red" icon="edit" />
        </div>
        <div class="rounded-2xl border border-teal-100 bg-teal-50 p-5 text-sm leading-relaxed text-teal-900">
            <b>Alur status laporan harian</b><br>
            <x-pill status="Draft" /> → <x-pill status="Diajukan" /> → <x-pill status="Disetujui" />
            atau <x-pill status="Ditolak" /> → perbaiki → ajukan ulang.
            <p class="mt-2 text-xs">Laporan harian mencatat <b>apa</b> yang dikerjakan. Kerja di luar jam kerja diajukan lewat menu
                <a href="{{ route('engineer.overtimes.index') }}" class="font-bold underline">Lembur</a>.</p>
        </div>
    </div>
</div>
@endsection
