@props(['hours', 'approved', 'capacity'])

@php
    $left = $capacity - $hours;
    $state = $left < 0 ? 'Melebihi anggaran' : ($left <= 8 ? 'Menipis' : 'Aman');
@endphp

<div class="card">
    <div class="mb-3 flex items-start justify-between gap-3">
        <div>
            <h2 class="card-title">Kapasitas minggu ini</h2>
            <p class="muted">{{ tgl(today()->startOfWeek()) }} – {{ tgl(today()->endOfWeek()) }} · otomatis dari timesheet</p>
        </div>
        <x-pill :status="$state" />
    </div>
    <div class="flex justify-between text-sm"><span>Tercatat (diajukan + disetujui)</span><b>{{ jam($hours) }} / {{ $capacity }}</b></div>
    <x-bar :value="$capacity ? $hours / $capacity * 100 : 0" :state="$state === 'Melebihi anggaran' ? 'Habis' : $state" class="mt-2" />
    <div class="mt-2 flex justify-between text-xs text-brand-muted">
        <span>Sudah disetujui PM: {{ jam($approved) }}</span>
        <span>Sisa kapasitas: <b>{{ jam(max(0, $left)) }}</b></span>
    </div>
</div>
