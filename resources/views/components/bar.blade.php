@props(['value' => 0, 'tone' => null])

@php
    $pct = max(0, min(100, (float) $value));
    // tone: null = gradasi oranye→teal (progres), selain itu warna solid
    $color = match ($tone) {
        null => 'bg-gradient-to-r from-brand-orange to-brand-teal',
        'teal' => 'bg-brand-teal',
        'amber' => 'bg-amber-400',
        'navy' => 'bg-brand-navy/70',
        'slate' => 'bg-slate-300',
        default => 'bg-brand-red',
    };
@endphp

<div {{ $attributes->merge(['class' => 'bar']) }}>
    <div class="h-full rounded-full {{ $color }}" style="width: {{ $pct }}%"></div>
</div>
