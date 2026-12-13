@extends('layouts.app')
@section('title', 'My Workday')

@section('content')
{{-- 1. Sapaan personal + tanggal + jam real time --}}
<x-greeting :subtitle="$activeCount.' tugas aktif, '.$waitingCount.' menunggu verifikasi PM.'">
    <a href="{{ route('engineer.timesheets.create') }}" class="btn btn-primary">+ Isi laporan hari ini</a>
    <a href="{{ route('engineer.overtimes.create') }}" class="btn btn-outline">+ Ajukan lembur</a>
</x-greeting>

{{-- 2. Banner absensi: aksi pertama setiap hari --}}
@if (! $attendance?->check_in)
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-3xl border-[1.5px] border-orange-200 bg-gradient-to-r from-orange-50 to-white p-5">
        <div class="flex items-center gap-4">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-brand-orange text-white">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
            </span>
            <div>
                <p class="font-extrabold text-brand-ink">Anda belum check-in hari ini</p>
                <p class="text-sm text-brand-muted">Lokasi GPS direkam sekali saat tombol diklik.</p>
            </div>
        </div>
        <a href="{{ route('engineer.attendance.index') }}" class="btn btn-primary">Check-in sekarang →</a>
    </div>
@else
    <a href="{{ route('engineer.attendance.index') }}"
       class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-teal-200 bg-gradient-to-r from-teal-50 to-white px-5 py-4 transition hover:shadow-md">
        <span class="flex items-center gap-3 text-sm">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-teal text-white">✓</span>
            <span>
                <b class="text-brand-ink">Masuk {{ \App\Models\Attendance::hm($attendance->check_in) }}</b>
                @if ($attendance->check_out) <b class="text-brand-ink"> · Pulang {{ \App\Models\Attendance::hm($attendance->check_out) }}</b> @endif
                <span class="text-brand-muted"> · {{ \Illuminate\Support\Str::limit($attendance->shortPlace('in'), 60) }}</span>
            </span>
        </span>
        <span class="text-sm font-extrabold text-teal-700">{{ $attendance->check_out ? 'Lihat absensi →' : 'Check-out →' }}</span>
    </a>
@endif

{{-- 3. Kartu angka: bisa diklik, ada ikon & keterangan --}}
<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Tugas aktif" :value="$activeCount" icon="check" :href="route('engineer.tasks.index')"
              :hint="$overdueCount ? $overdueCount.' lewat tenggat' : $dueSoonCount.' jatuh tempo ≤ 3 hari'" />
    <x-metric label="Menunggu verifikasi" :value="$waitingCount" accent="teal" icon="clock"
              :href="route('engineer.tasks.index', ['status' => 'Menunggu Verifikasi'])"
              :hint="$waitingFirst ?? 'Tidak ada yang menunggu'" />
    <x-metric label="Lembur minggu ini" :value="jam($weekOvertime).' / '.$maxWeekly" accent="blue" icon="clock"
              :href="route('engineer.overtimes.index')"
              :hint="'Upah lembur bulan ini '.rupiah($monthOvertime->sum('pay_amount'))" />
</div>

<div class="grid gap-5 xl:grid-cols-[1.2fr_.8fr]">
    {{-- 4. Tugas prioritas + filter cepat; seluruh kartu bisa diklik --}}
    <div class="card min-w-0">
        <div class="flex items-center justify-between">
            <h2 class="card-title">Tugas prioritas</h2>
            <a href="{{ route('engineer.tasks.index') }}" class="btn btn-soft btn-sm">Semua tugas →</a>
        </div>

        @php
            $chips = [
                'all' => ['Semua', $priorityTasks->count()],
                'overdue' => ['Lewat tenggat', $priorityTasks->filter->isOverdue()->count()],
                'waiting' => ['Menunggu verifikasi', $priorityTasks->where('status', 'Menunggu Verifikasi')->count()],
                'issue' => ['Ada kendala', $priorityTasks->whereNotNull('issue')->count()],
            ];
        @endphp
        <div class="mt-3 flex flex-wrap gap-2" role="tablist">
            @foreach ($chips as $key => [$text, $n])
                <button type="button" data-filter="{{ $key }}"
                        class="nt-chip rounded-full px-3 py-1.5 text-xs font-bold transition {{ $key === 'all' ? 'is-on' : '' }}">
                    {{ $text }} <span class="opacity-70">{{ $n }}</span>
                </button>
            @endforeach
        </div>

        <div id="task-list">
            @forelse ($priorityTasks as $task)
                <x-task-card :task="$task" :href="route('engineer.tasks.edit', $task)" />
            @empty
                <p class="mt-4 rounded-xl border border-dashed border-sky-200 p-6 text-center text-sm text-brand-muted">Tidak ada tugas aktif.</p>
            @endforelse
            <p id="task-empty" hidden class="mt-4 rounded-xl border border-dashed border-sky-200 p-6 text-center text-sm text-brand-muted">Tidak ada tugas pada filter ini.</p>
        </div>
    </div>

    {{-- 5. Lembur: batas mingguan (grafik cincin) + pengajuan terdekat --}}
    <div class="space-y-5">
        <x-overtime-week :user="auth()->user()" />

        <div class="card">
            <div class="flex items-center justify-between">
                <h2 class="card-title">Lembur terdekat</h2>
                <a href="{{ route('engineer.overtimes.index') }}" class="btn btn-soft btn-sm">Riwayat →</a>
            </div>
            @if ($nextOvertime)
                <a href="{{ route('engineer.overtimes.show', $nextOvertime) }}" class="mt-3 block rounded-2xl border border-brand-line bg-slate-50/60 p-4 transition hover:bg-white hover:shadow-md">
                    <div class="flex items-center justify-between gap-2">
                        <b class="text-brand-ink">{{ $nextOvertime->work_date->translatedFormat('l, d M') }}</b>
                        <x-pill :status="$nextOvertime->status" />
                    </div>
                    <p class="mt-1 text-sm text-brand-muted">{{ $nextOvertime->timeRange() }} · {{ durasi($nextOvertime->planned_hours) }} · {{ $nextOvertime->day_type }}</p>
                </a>
            @else
                <p class="mt-3 rounded-xl border border-dashed border-sky-200 p-5 text-center text-sm text-brand-muted">Belum ada lembur terjadwal.</p>
            @endif
        </div>
    </div>
</div>

<style>
    .nt-chip { background: #eef3fb; color: #25466d; }
    .nt-chip:hover { background: #dce7f5; }
    .nt-chip.is-on { background: #25466d; color: #fff; }
</style>
@endsection

@push('scripts')
<script>
{
    // Filter cepat tugas prioritas (tanpa reload)
    const chips = document.querySelectorAll('[data-filter]');
    const cards = document.querySelectorAll('#task-list [data-task]');
    const empty = document.getElementById('task-empty');
    const match = {
        all: () => true,
        overdue: c => c.dataset.overdue === '1',
        waiting: c => c.dataset.status === 'Menunggu Verifikasi',
        issue: c => c.dataset.issue === '1',
    };
    chips.forEach(chip => chip.addEventListener('click', () => {
        chips.forEach(c => c.classList.toggle('is-on', c === chip));
        let shown = 0;
        cards.forEach(card => { const ok = match[chip.dataset.filter](card); card.hidden = !ok; shown += ok; });
        if (empty) empty.hidden = shown > 0 || cards.length === 0;
    }));
}
</script>
@endpush
