@extends('layouts.app')
@section('title', 'Timesheet')

@section('content')
<x-page-header title="Timesheet Harian" subtitle="Catat jam kerja per tugas setiap hari, lalu ajukan ke Project Manager.">
    <x-slot:actions>
        <a href="{{ route('engineer.timesheets.create') }}" class="btn btn-primary">+ Buat timesheet</a>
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
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal</th>
                        <th>Baris</th>
                        <th>Total jam</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($timesheets as $ts)
                    <tr>
                        <td class="font-bold">{{ $ts->number }}</td>
                        <td class="whitespace-nowrap">{{ tgl($ts->work_date) }}</td>
                        <td>{{ $ts->lines->count() }} tugas</td>
                        <td class="font-bold">{{ jam($ts->totalHours()) }}</td>

                        {{-- Status: di tengah, catatan penolakan di bawahnya --}}
                        <td class="text-center">
                            <x-pill :status="$ts->status" />
                            @if ($ts->status === 'Ditolak' && $ts->review_note)
                                <p class="mx-auto mt-1.5 max-w-[14rem] text-xs leading-snug text-red-600">{{ $ts->review_note }}</p>
                            @endif
                        </td>

                        {{-- Aksi: tombol berjajar di tengah --}}
                        <td>
                            <div class="flex items-center justify-center gap-1.5 whitespace-nowrap">
                                <a href="{{ route('engineer.timesheets.show', $ts) }}" class="btn btn-soft btn-sm">Detail</a>
                                @if ($ts->isEditable())
                                    <a href="{{ route('engineer.timesheets.edit', $ts) }}" class="btn btn-outline btn-sm">{{ $ts->status === 'Ditolak' ? 'Perbaiki' : 'Ubah' }}</a>
                                @endif
                                @if ($ts->status === 'Draft')
                                    <form method="POST" action="{{ route('engineer.timesheets.destroy', $ts) }}" class="m-0" onsubmit="return confirm('Hapus draft {{ $ts->number }}?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center">Belum ada timesheet dengan status ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $timesheets->links() }}</div>
    </div>

    <div class="space-y-5">
        <x-capacity :hours="$weekHours" :approved="$weekApproved" :capacity="$capacity" />
    </div>
</div>
@endsection
