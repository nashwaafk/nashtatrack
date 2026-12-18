@props(['title', 'subtitle' => null])

<div class="mb-6 flex flex-col gap-4 relative overflow-hidden rounded-3xl border border-white bg-gradient-to-r from-white via-white/90 to-brand-sky/60 p-6 shadow-sm md:flex-row md:items-center md:justify-between">
    <div class="pointer-events-none absolute -right-10 -top-16 h-48 w-48 rounded-full bg-white/50"></div>
    <div class="relative">
        <p class="eyebrow">NashTaTrack / {{ auth()->user()->roleLabel() }}</p>
        <h1 class="mt-1 text-3xl font-black tracking-tight">{{ $title }}</h1>
        @if ($subtitle)
            <p class="muted mt-1">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div {{ $actions->attributes->class(['relative flex flex-wrap items-center gap-2']) }}>{{ $actions }}</div>
    @endisset
</div>
