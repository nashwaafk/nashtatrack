@props(['label', 'value', 'accent' => 'orange', 'hint' => null])

@php
    $border = ['orange' => 'border-l-brand-orange', 'teal' => 'border-l-brand-teal', 'blue' => 'border-l-sky-400', 'red' => 'border-l-brand-red'][$accent] ?? 'border-l-brand-orange';
@endphp

<div class="rounded-2xl border border-brand-line border-l-4 {{ $border }} bg-white p-5 shadow-sm">
    <p class="text-xs font-bold text-brand-muted">{{ $label }}</p>
    <p class="mt-2 text-3xl font-black tracking-tight text-brand-navy">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-brand-muted">{{ $hint }}</p>
    @endif
</div>
