@props(['hours', 'approved', 'capacity'])

@php
    $left = $capacity - $hours;
    $state = $left < 0 ? 'Melebihi anggaran' : ($left <= 8 ? 'Menipis' : 'Aman');

    // Grafik cincin: disetujui (teal) + diajukan (kuning) + sisa (abu-abu)
    $submitted = max(0, $hours - $approved);
    $total = max($capacity, $hours, 1);
    $c = 2 * M_PI * 54;                        // keliling lingkaran r=54
    $approvedLen = $c * $approved / $total;
    $submittedLen = $c * $submitted / $total;
@endphp

<div class="card">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="card-title">Kapasitas minggu ini</h2>
            <p class="muted">{{ tgl(today()->startOfWeek()) }} – {{ tgl(today()->endOfWeek()) }} · otomatis dari timesheet</p>
        </div>
        <x-pill :status="$state" />
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-6">
        <svg class="h-32 w-32 shrink-0" viewBox="0 0 132 132" role="img" aria-label="{{ jam($hours) }} dari {{ $capacity }} jam">
            <circle cx="66" cy="66" r="54" fill="none" stroke="#eef2f7" stroke-width="16"/>
            <circle cx="66" cy="66" r="54" fill="none" stroke="#00bdb9" stroke-width="16"
                    stroke-dasharray="{{ $approvedLen }} {{ $c }}" transform="rotate(-90 66 66)"/>
            <circle cx="66" cy="66" r="54" fill="none" stroke="#f5b82e" stroke-width="16"
                    stroke-dasharray="{{ $submittedLen }} {{ $c }}" stroke-dashoffset="{{ -$approvedLen }}" transform="rotate(-90 66 66)"/>
            <text x="66" y="63" text-anchor="middle" font-size="24" font-weight="900" fill="#233956">{{ rtrim(rtrim(number_format($hours, 1, ',', ''), '0'), ',') }}</text>
            <text x="66" y="83" text-anchor="middle" font-size="12" fill="#71839c">dari {{ $capacity }} jam</text>
        </svg>

        <ul class="space-y-2 text-sm font-semibold text-brand-ink">
            <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-sm bg-brand-teal"></span>Disetujui PM · {{ jam($approved) }}</li>
            <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-sm bg-amber-400"></span>Diajukan · {{ jam($submitted) }}</li>
            <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-sm border border-brand-line bg-slate-100"></span>
                {{ $left < 0 ? 'Lebih '.jam(abs($left)) : 'Sisa · '.jam($left) }}</li>
        </ul>
    </div>
</div>