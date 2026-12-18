@extends('layouts.app')
@section('title', 'My Workday')

@section('content')
{{-- 1. Sapaan personal + tanggal + jam real time --}}
<x-greeting :subtitle="$activeCount.' tugas aktif, '.$waitingCount.' menunggu verifikasi PM.'">
    <a href="{{ route('engineer.timesheets.create') }}" class="btn btn-primary">+ Isi laporan hari ini</a>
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
    <x-metric label="Laporan harian bulan ini" :value="$monthReports.' hari'" accent="blue" icon="edit"
              :href="route('engineer.timesheets.index')"
              :hint="$todayReport ? 'Hari ini: '.$todayReport->status : 'Laporan hari ini belum dibuat'" />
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

    {{-- 5. Kehadiran minggu ini + laporan harian terbaru --}}
    <div class="space-y-5">
        <div class="card">
            <div class="flex items-center justify-between">
                <h2 class="card-title">Kehadiran minggu ini</h2>
                <a href="{{ route('engineer.attendance.index') }}" class="btn btn-soft btn-sm">Absensi →</a>
            </div>
            <p class="muted">Jam masuk {{ config('nashtatrack.work_start') }} · Senin–Jumat</p>
            <div class="nt-week mt-4">
                @foreach ($week as $day)
                    <div class="nt-day {{ $day['state'] }}">
                        <span class="text-[11px] font-bold uppercase">{{ $day['date']->translatedFormat('D') }}</span>
                        <b>{{ $day['in'] ?? '—' }}</b>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-brand-muted">
                <span><i class="nt-dot" style="background:#00bdb9"></i>Tepat waktu</span>
                <span><i class="nt-dot" style="background:#f5b82e"></i>Terlambat</span>
                <span><i class="nt-dot" style="background:#e2e8f0"></i>Belum / tidak hadir</span>
            </p>
        </div>

        <div class="card">
            <div class="flex items-center justify-between">
                <h2 class="card-title">Laporan harian terbaru</h2>
                <a href="{{ route('engineer.timesheets.index') }}" class="btn btn-soft btn-sm">Semua →</a>
            </div>
            <div class="mt-2">
                @forelse ($recentReports as $report)
                    <a href="{{ route('engineer.timesheets.show', $report) }}" class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 text-sm last:border-0 hover:text-brand-teal">
                        <span><b class="text-brand-ink">{{ $report->work_date->translatedFormat('l, d M') }}</b>
                            <span class="block text-xs text-brand-muted">{{ $report->number }} · {{ $report->lines_count }} aktivitas</span></span>
                        <x-pill :status="$report->status" />
                    </a>
                @empty
                    <p class="mt-2 rounded-xl border border-dashed border-sky-200 p-5 text-center text-sm text-brand-muted">Belum ada laporan harian.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<style>
    .nt-chip { background: #eef3fb; color: #25466d; }
    .nt-chip:hover { background: #dce7f5; }
    .nt-chip.is-on { background: #25466d; color: #fff; }
    .nt-week { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .5rem; }
    .nt-day { display: flex; flex-direction: column; align-items: center; gap: .15rem; border-radius: .9rem; padding: .6rem .25rem; background: #f1f5f9; color: #71839c; font-size: .8rem; }
    .nt-day.ontime { background: #ccfbf1; color: #0f766e; }
    .nt-day.late { background: #fef3c7; color: #a16207; }
    .nt-day.today { outline: 2px solid #25466d; outline-offset: 1px; }
    .nt-dot { display: inline-block; width: .55rem; height: .55rem; border-radius: 999px; margin-right: .3rem; vertical-align: middle; }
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
