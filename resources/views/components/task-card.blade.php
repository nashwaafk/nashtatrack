@props(['task', 'showAssignee' => false, 'href' => null])

@php
    // Selisih hari dari hari ini ke tenggat (negatif = sudah lewat)
    $due      = $task->due_date ? \Illuminate\Support\Carbon::parse($task->due_date)->startOfDay() : null;
    $daysLeft = $due ? (int) round(now()->startOfDay()->diffInDays($due, false)) : null;
    $overdue  = $task->isOverdue();

    if ($due === null) {
        $dueNote = 'Tanpa tenggat';  $dueTone = 'border-brand-line bg-white text-brand-muted';
    } elseif ($overdue) {
        $dueNote = 'Lewat ' . abs($daysLeft) . ' hari';  $dueTone = 'border-red-200 bg-red-50 text-red-600';
    } elseif ($daysLeft === 0) {
        $dueNote = 'Hari ini';  $dueTone = 'border-amber-200 bg-amber-50 text-amber-700';
    } elseif ($daysLeft === 1) {
        $dueNote = 'Besok';  $dueTone = 'border-amber-200 bg-amber-50 text-amber-700';
    } else {
        $dueNote = $daysLeft . ' hari lagi';  $dueTone = 'border-brand-line bg-white text-brand-navy';
    }
@endphp

<article class="group relative my-3 rounded-2xl border border-brand-line bg-slate-50/50 p-4 transition hover:border-teal-200 hover:bg-white hover:shadow-md sm:p-5"
         data-task data-status="{{ $task->status }}" data-overdue="{{ $overdue ? 1 : 0 }}" data-issue="{{ $task->issue ? 1 : 0 }}">

    {{-- Seluruh kartu bisa diklik jika href diisi --}}
    @if ($href)
        <a href="{{ $href }}" class="absolute inset-0 z-0 rounded-2xl" aria-label="Buka tugas {{ $task->name }}"></a>
    @endif

    {{-- Baris atas: status (kiri) · tenggat + tombol (kanan) --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-pill :status="$task->status" />

        <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-3 py-1 text-xs font-semibold {{ $dueTone }}">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/>
                </svg>
                {{ $due ? tgl($task->due_date) : '—' }}
                @if ($due) <span class="opacity-60">·</span> <b>{{ $dueNote }}</b> @endif
            </span>
            @if (trim($slot) !== '')
                <span class="relative z-10 flex items-center gap-2">{{ $slot }}</span>
            @endif
            @if ($href)
                <span class="text-xl leading-none font-bold text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-brand-teal">›</span>
            @endif
        </div>
    </div>

    {{-- Judul & info --}}
    <h3 class="mt-3 text-base font-extrabold text-brand-ink">{{ $task->name }}</h3>
    <p class="mt-0.5 text-sm text-brand-muted">
        {{ $task->project->name }}
        @if ($showAssignee) · {{ $task->assignee->name }} @endif
        · Jam aktual <b class="text-brand-navy">{{ jam($task->actualHours()) }}</b> / estimasi {{ jam($task->est_hours) }}
    </p>

    {{-- Progres: bar penuh selebar kotak --}}
    <div class="mt-3 flex items-center gap-3">
        <x-bar :value="$task->progress" class="min-w-0 flex-1" />
        <b class="w-11 shrink-0 text-right text-sm text-brand-navy">{{ $task->progress }}%</b>
    </div>

    @if ($task->issue)
        <p class="mt-3 rounded-lg bg-orange-50 px-3 py-2 text-xs font-semibold text-orange-700">⚠ Kendala: {{ $task->issue }}</p>
    @endif
</article>