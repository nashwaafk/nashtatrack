@props(['value' => 0, 'state' => null])

@php
    $pct = max(0, min(100, (float) $value));
    // state dipakai untuk bar anggaran: Aman (teal), Menipis (kuning), selain itu merah
    $color = match ($state) {
        null => 'bg-gradient-to-r from-brand-orange to-brand-teal',
        'Aman' => 'bg-brand-teal',
        'Menipis' => 'bg-amber-400',
        default => 'bg-brand-red',
    };
@endphp

<div {{ $attributes->merge(['class' => 'bar']) }}>
    <div class="h-full rounded-full {{ $color }}" style="width: {{ $pct }}%"></div>
</div>
