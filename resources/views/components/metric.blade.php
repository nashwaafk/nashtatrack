@props(['label', 'value', 'accent' => 'orange', 'hint' => null])

@php
    // Warna tiap aksen: utama, teks angka (lebih gelap), latar lembut, garis tepi
    $palette = [
        'orange' => ['main' => '#ff7023', 'text' => '#e85d12', 'soft' => '#fff1e8', 'line' => '#ffd9c2'],
        'teal'   => ['main' => '#00bdb9', 'text' => '#00908d', 'soft' => '#e3f9f8', 'line' => '#b8ecea'],
        'blue'   => ['main' => '#3fa2f6', 'text' => '#1f7fd1', 'soft' => '#e8f3fe', 'line' => '#c4e0fb'],
        'red'    => ['main' => '#d04a56', 'text' => '#b83542', 'soft' => '#fdecee', 'line' => '#f6c9ce'],
    ];
    $c = $palette[$accent] ?? $palette['orange'];
@endphp

<div class="relative overflow-hidden rounded-2xl p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
     style="background: linear-gradient(135deg, {{ $c['soft'] }} 0%, #ffffff 75%);
            border: 1px solid {{ $c['line'] }};
            border-left: 5px solid {{ $c['main'] }};">

    {{-- Bubble dekoratif di pojok kanan atas --}}
    <span class="pointer-events-none absolute -top-8 -right-8 h-28 w-28 rounded-full"
          style="background: {{ $c['main'] }}; opacity: .10;"></span>
    <span class="pointer-events-none absolute top-6 right-6 h-4 w-4 rounded-full"
          style="background: {{ $c['main'] }}; opacity: .25;"></span>

    <p class="relative flex items-center gap-2 text-xs font-bold text-brand-navy">
        <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $c['main'] }};"></span>
        {{ $label }}
    </p>
    <p class="relative mt-2 text-3xl font-black tracking-tight" style="color: {{ $c['text'] }};">{{ $value }}</p>
    @if ($hint)
        <p class="relative mt-1 text-xs text-brand-muted">{{ $hint }}</p>
    @endif
</div>