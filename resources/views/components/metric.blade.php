@props(['label', 'value', 'accent' => 'orange', 'hint' => null, 'href' => null, 'icon' => null, 'cta' => 'Lihat'])

@php
    // Warna solid tiap kartu
    $colors = ['orange' => '#ff7023', 'teal' => '#00bdb9', 'blue' => '#3fa2f6', 'red' => '#d04a56', 'navy' => '#25466d'];
    $bg = $colors[$accent] ?? $colors['orange'];

    // Ikon garis (gaya Lucide) — pilih lewat prop icon="..."
    $icons = [
        'check'  => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'chart'  => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
        'alert'  => '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
        'info'   => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>',
        'users'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'pin'    => '<path d="M12 22s7-7.75 7-13a7 7 0 0 0-14 0c0 5.25 7 13 7 13z"/><circle cx="12" cy="9" r="2.5"/>',
        'money'  => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>',
        'edit'   => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
    ];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    class="nt-metric group relative block rounded-2xl p-5 text-white shadow-md transition duration-200 hover:-translate-y-1 hover:shadow-xl focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-white/70"
    style="background: {{ $bg }};">

    @if ($icon && isset($icons[$icon]))
        <span class="absolute top-4 right-4 grid h-10 w-10 place-items-center rounded-xl bg-white/20">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$icon] !!}</svg>
        </span>
    @endif

    <p class="pr-12 text-sm font-bold text-white/90">{{ $label }}</p>
    {{-- data-count: angka dianimasikan naik saat halaman dibuka (lihat script di layout) --}}
    <p class="mt-2 text-3xl font-black tracking-tight text-white" data-count>{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 pr-16 text-xs text-white/85">{{ $hint }}</p>
    @endif
    @if ($href)
        <span class="absolute right-4 bottom-4 text-xs font-extrabold text-white/90 transition group-hover:translate-x-0.5">{{ $cta }} →</span>
    @endif
</{{ $tag }}>
