@props(['task', 'showAssignee' => false])

<article class="my-3 flex flex-col gap-3 rounded-xl border border-brand-line bg-slate-50/50 p-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex gap-1.5">
                <x-pill :status="$task->status" />
                @if ($task->isOverdue()) <x-pill status="Lewat tenggat" /> @endif
            </div>
            <span class="text-xs text-brand-muted">Tenggat {{ tgl($task->due_date) }}</span>
        </div>
        <h3 class="mt-2 font-bold">{{ $task->name }}</h3>
        <p class="text-xs text-brand-muted">
            {{ $task->project->name }}
            @if ($showAssignee) · {{ $task->assignee->name }} @endif
            · Jam aktual <b>{{ jam($task->actualHours()) }}</b> / estimasi {{ jam($task->est_hours) }}
        </p>
        <div class="mt-2 flex items-center gap-3">
            <x-bar :value="$task->progress" class="flex-1" />
            <b class="text-sm">{{ $task->progress }}%</b>
        </div>
        @if ($task->issue)
            <p class="mt-1 text-xs text-orange-700">⚠ Kendala: {{ $task->issue }}</p>
        @endif
    </div>
    {{ $slot }}
</article>
