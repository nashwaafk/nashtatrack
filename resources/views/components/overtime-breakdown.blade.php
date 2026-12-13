@props(['overtime', 'money' => true])

@php
    // Rincian pengali PP 35/2021 untuk satu pengajuan lembur
    $hours = $overtime->payHours();
    $rows = $overtime->breakdown();
    $rate = $overtime->hourly_rate ?? $overtime->user?->hourlyRate();
    $pay = $overtime->payOrEstimate();
    $final = $overtime->status === 'Selesai';
@endphp

<div {{ $attributes->merge(['class' => 'card']) }}>
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="card-title">Perhitungan upah lembur</h2>
            <p class="muted">{{ $overtime->day_type }} · {{ $final ? 'realisasi' : 'rencana' }} {{ durasi($hours) }} · acuan PP 35/2021</p>
        </div>
        <span @class(['rounded-full px-2.5 py-1 text-[11px] font-extrabold', 'bg-emerald-50 text-emerald-700' => $final, 'bg-amber-50 text-amber-700' => ! $final])>{{ $final ? 'Final' : 'Estimasi' }}</span>
    </div>

    @php $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',') ?: '0'; @endphp
    <div class="mt-3 divide-y divide-slate-100 rounded-2xl border border-brand-line text-sm">
        @forelse ($rows as $row)
            <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                <span>{{ $row['label'] }}</span>
                <span class="whitespace-nowrap text-brand-muted">{{ $num($row['hours']) }} jam × {{ str_replace('.', ',', (string) $row['factor']) }} = <b class="text-brand-ink">{{ $num($row['units']) }}</b></span>
            </div>
        @empty
            <p class="px-4 py-3 text-center muted">Tidak ada jam lembur yang dihitung.</p>
        @endforelse
        <div class="flex items-center justify-between bg-slate-50 px-4 py-2.5 font-black text-brand-navy">
            <span>Total pengali</span><span>{{ $num($overtime->multiplier()) }}</span>
        </div>
    </div>

    @if ($money)
        <div class="mt-4 rounded-2xl bg-brand-navy p-4 text-white">
            @if ($rate)
                <p class="text-xs text-white/70">Upah sejam = gaji ÷ 173 = {{ rupiah($rate) }}</p>
                <p class="mt-1 text-xs text-white/70">Upah lembur = {{ rupiah($rate) }} × {{ $num($overtime->multiplier()) }}</p>
                <p class="mt-2 text-2xl font-black">{{ rupiah($pay) }}</p>
            @else
                <p class="text-sm">Gaji belum diisi Admin/HR, upah belum bisa dihitung.</p>
            @endif
        </div>
    @endif

    <details class="mt-3 text-xs text-brand-muted">
        <summary class="cursor-pointer font-bold">Aturan pengali</summary>
        <p class="mt-2"><b>Hari kerja:</b> jam ke-1 ×1,5 · jam ke-2 dst. ×2 (maks. 4 jam/hari, 18 jam/minggu).</p>
        <p class="mt-1"><b>Hari libur (5 hari kerja):</b> jam ke-1 s.d. 8 ×2 · jam ke-9 ×3 · jam ke-10 s.d. 12 ×4.</p>
    </details>
</div>
