@props(['title', 'subtitle' => null])

<div class="mb-6 flex flex-col gap-4 rounded-2xl border border-white bg-gradient-to-r from-white via-white to-sky-100 p-6 shadow-sm md:flex-row md:items-center md:justify-between">
    <div>
        <p class="eyebrow">NashTaTrack / {{ auth()->user()->roleLabel() }}</p>
        <h1 class="mt-1 text-3xl font-black tracking-tight">{{ $title }}</h1>
        @if ($subtitle)
            <p class="muted mt-1">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
