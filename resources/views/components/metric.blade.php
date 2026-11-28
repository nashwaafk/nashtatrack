@props(['label', 'value', 'accent' => 'orange', 'hint' => null])

@php
    // Warna solid tiap kartu
    $colors = [
        'orange' => '#ff7023',
        'teal'   => '#00bdb9',
        'blue'   => '#3fa2f6',
        'red'    => '#d04a56',
    ];
    $bg = $colors[$accent] ?? $colors['orange'];
@endphp

<div class="rounded-2xl p-5 text-white shadow-md transition hover:-translate-y-0.5 hover:shadow-lg"
     style="background: {{ $bg }};">
    <p class="text-sm font-bold text-white/90">{{ $label }}</p>
    <p class="mt-2 text-3xl font-black tracking-tight text-white">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-white/80">{{ $hint }}</p>
    @endif
</div>