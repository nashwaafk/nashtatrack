@props(['subtitle' => null])

@php
    // Sapaan sesuai jam (WIB) + nama depan pengguna
    $hour = (int) now()->format('G');
    $greet = match (true) {
        $hour < 11 => 'Selamat pagi',
        $hour < 15 => 'Selamat siang',
        $hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };
    $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();
@endphp

<div class="relative mb-6 overflow-hidden rounded-3xl border border-white bg-gradient-to-r from-white via-white/90 to-brand-sky/60 p-6 shadow-sm">
    <div class="pointer-events-none absolute -top-16 -right-10 h-48 w-48 rounded-full bg-white/50"></div>
    <div class="relative flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <p class="eyebrow">NashTaTrack / {{ auth()->user()->roleLabel() }}</p>
            <h1 class="mt-1 text-3xl font-black tracking-tight">{{ $greet }}, {{ $firstName }}</h1>
            <p class="muted mt-1">
                <span data-live-date>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                @if ($subtitle) · {{ $subtitle }} @endif
            </p>
        </div>
        <div class="flex flex-col items-start gap-3 md:items-end">
            {{-- Jam real time (dijalankan oleh script di layout) --}}
            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-navy px-2.5 py-1 text-xs font-bold text-white tabular-nums">
                <span class="nt-blink h-1.5 w-1.5 rounded-full bg-brand-teal"></span>
                <span data-live-clock>{{ now()->format('H:i:s') }}</span> WIB
            </span>
            @if ($slot->isNotEmpty())
                <div class="flex flex-wrap gap-2 md:justify-end">{{ $slot }}</div>
            @endif
        </div>
    </div>
</div>
