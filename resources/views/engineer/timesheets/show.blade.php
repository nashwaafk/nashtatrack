@extends('layouts.app')
@section('title', $timesheet->number)

@section('content')
<x-page-header :title="$timesheet->number" :subtitle="tgl($timesheet->work_date).($timesheet->note ? ' · '.$timesheet->note : '')">
    <x-slot:actions><x-pill :status="$timesheet->status" /></x-slot:actions>
</x-page-header>

<div class="card">
    <x-timesheet-lines :timesheet="$timesheet" />

    @if ($timesheet->review_note)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            <b>Catatan PM{{ $timesheet->reviewer ? ' ('.$timesheet->reviewer->name.')' : '' }}:</b> {{ $timesheet->review_note }}
        </div>
    @endif

    <div class="mt-5 flex justify-end gap-2">
        <a href="{{ route('engineer.timesheets.index') }}" class="btn btn-outline">Kembali</a>
        @if ($timesheet->isEditable())
            <a href="{{ route('engineer.timesheets.edit', $timesheet) }}" class="btn btn-primary">
                {{ $timesheet->status === 'Ditolak' ? 'Perbaiki & ajukan ulang' : 'Ubah' }}
            </a>
        @endif
    </div>
</div>
@endsection
