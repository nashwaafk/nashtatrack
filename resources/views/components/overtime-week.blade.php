@props(['user'])

@php
    // Batas lembur hari kerja: 18 jam/minggu (PP 35/2021 Pasal 26)
    $max = config('nashtatrack.overtime.max_weekly');
    $items = $user->overtimes()->where('day_type', 'Hari kerja')->whereIn('status', \App\Models\Overtime::COUNTED)
        ->whereDate('work_date', '>=', today()->startOfWeek()->toDateString())
        ->whereDate('work_date', '<=', today()->endOfWeek()->toDateString())->get();

    $done = (float) $items->where('status', \App\Models\Overtime::DONE)->sum('actual_hours');      // sudah terealisasi
    $planned = (float) $items->where('status', '!=', \App\Models\Overtime::DONE)->sum('planned_hours'); // diajukan / disetujui
    $used = $done + $planned;
    $left = max(0, $max - $used);
    $pct = $max > 0 ? min(100, round($used / $max * 100)) : 0;
    $state = $used >= $max ? 'Melebihi batas' : ($used >= $max * config('nashtatrack.overtime.warning_pct') / 100 ? 'Mendekati batas' : 'Aman');

    // Grafik cincin: terealisasi (teal) + rencana (kuning) + sisa (abu-abu)
    $c = 2 * M_PI * 54;
    $doneLen = $c * min($done, $max) / $max;
    $plannedLen = $c * min($planned, max(0, $max - $done)) / $max;
@endphp

<div class="card @container">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="card-title">Batas lembur minggu ini</h2>
            <p class="muted">{{ tgl(today()->startOfWeek()) }} – {{ tgl(today()->endOfWeek()) }} · hari kerja maks. {{ $max }} jam</p>
        </div>
        <x-pill :status="$state" />
    </div>

    <div class="mt-5 flex flex-col items-center gap-6 @md:flex-row @md:justify-center @md:gap-12">
        <svg width="120" height="120" class="shrink-0" viewBox="0 0 132 132" role="img" aria-label="{{ durasi($used) }} dari {{ $max }} jam">
            <circle cx="66" cy="66" r="54" fill="none" stroke="#eef2f7" stroke-width="16"/>
            <circle cx="66" cy="66" r="54" fill="none" stroke="#00bdb9" stroke-width="16"
                    stroke-dasharray="{{ $doneLen }} {{ $c }}" transform="rotate(-90 66 66)"/>
            <circle cx="66" cy="66" r="54" fill="none" stroke="#f5b82e" stroke-width="16"
                    stroke-dasharray="{{ $plannedLen }} {{ $c }}" stroke-dashoffset="{{ -$doneLen }}" transform="rotate(-90 66 66)"/>
            <text x="66" y="66" text-anchor="middle" font-size="26" font-weight="900" fill="#233956">{{ $pct }}%</text>
            <text x="66" y="84" text-anchor="middle" font-size="12" fill="#71839c">terpakai</text>
        </svg>

        <ul class="w-full max-w-sm space-y-3 text-sm font-semibold text-brand-ink">
            <li class="flex items-center justify-between gap-4">
                <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-sm bg-brand-teal"></span>Terealisasi</span>
                <span class="whitespace-nowrap">{{ durasi($done) }}</span>
            </li>
            <li class="flex items-center justify-between gap-4">
                <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-sm bg-amber-400"></span>Diajukan / disetujui</span>
                <span class="whitespace-nowrap">{{ durasi($planned) }}</span>
            </li>
            <li class="flex items-center justify-between gap-4 border-t border-brand-line pt-3">
                <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-sm border border-brand-line bg-slate-100"></span>Sisa dari {{ $max }} jam</span>
                <span class="whitespace-nowrap text-brand-teal">{{ durasi($left) }}</span>
            </li>
        </ul>
    </div>

    <p class="mt-5 text-xs text-brand-muted">Lembur di hari libur tidak dihitung ke batas mingguan.</p>
</div>