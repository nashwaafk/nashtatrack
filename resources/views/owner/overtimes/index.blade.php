@extends('layouts.app')
@section('title', 'Biaya Lembur')

@php $maxPay = max(1, $trend->max('pay')); @endphp

@section('content')
<x-page-header title="Biaya Lembur" :subtitle="'Pemantauan biaya & beban lembur · '.bulan($month)">
    <x-slot:actions>
        <form method="GET"><input class="input" type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" aria-label="Bulan"></form>
    </x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 md:grid-cols-2">
    <x-metric label="Biaya lembur" :value="rupiah($current['pay'])" icon="money"
              :hint="$changePct === null ? 'Bulan lalu belum ada data' : ($changePct >= 0 ? '▲ ' : '▼ ').abs($changePct).'% dibanding bulan lalu'" />
    <x-metric label="Karyawan lembur" :value="$byPerson->count().' orang'" accent="teal" icon="users"
              href="#karyawan-lembur" cta="Lihat daftar" :hint="'Total '.durasi($current['hours']).' lembur terealisasi'" />
</div>

{{-- Pop-up daftar karyawan lembur (muncul saat kartu "Karyawan lembur" diklik) --}}
<dialog id="karyawan-lembur" class="nt-dialog">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="card-title">Karyawan lembur</h2>
            <p class="muted">{{ bulan($month) }} · lembur terealisasi</p>
        </div>
        <button type="button" class="nt-dialog-x" data-close aria-label="Tutup">✕</button>
    </div>

    <div class="mt-4 max-h-[60vh] overflow-y-auto">
        @forelse ($byPerson as $i => $row)
            <a href="{{ route('owner.productivity.show', [$row['user'], 'period' => $month]) }}"
               class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 text-sm last:border-0 hover:text-brand-teal">
                <span class="flex items-center gap-3">
                    <span class="nt-rank">{{ $i + 1 }}</span>
                    <span><b>{{ $row['user']->name }}</b>
                        <span class="block text-xs text-brand-muted">{{ $row['user']->department }}{{ $row['holiday'] ? ' · '.$row['holiday'].'× hari libur' : '' }}</span></span>
                </span>
                <span class="text-right"><b class="whitespace-nowrap">{{ durasi($row['hours']) }}</b>
                    <span class="block text-xs text-brand-muted">{{ rupiah($row['pay']) }}</span></span>
            </a>
        @empty
            <p class="muted py-6 text-center">Belum ada karyawan yang lembur di bulan ini.</p>
        @endforelse
    </div>

    @if ($byPerson->isNotEmpty())
        <div class="mt-3 flex justify-between border-t border-brand-line pt-3 text-sm font-black text-brand-navy">
            <span>Total {{ $byPerson->count() }} orang</span><span>{{ durasi($current['hours']) }}</span>
        </div>
    @endif
</dialog>

<div class="grid gap-5 xl:grid-cols-[1.1fr_.9fr]">
    <div class="min-w-0 space-y-5">
        {{-- Tren 6 bulan --}}
        <div class="card">
            <h2 class="card-title">Tren 6 bulan</h2>
            <div class="mt-5 flex h-48 items-end gap-3">
                @foreach ($trend as $t)
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-1">
                        <span class="text-[11px] font-bold text-brand-navy">{{ $t['pay'] ? number_format($t['pay'] / 1000000, 1, ',', '.').' jt' : '0' }}</span>
                        <div class="w-full max-w-14 rounded-t-lg {{ $t['month'] === $month ? 'bg-brand-orange' : 'bg-brand-teal/60' }}"
                             style="height: {{ max(2, $t['pay'] / $maxPay * 100) }}%" title="{{ rupiah($t['pay']) }} · {{ jam($t['hours']) }}"></div>
                        <span class="text-[11px] text-brand-muted">{{ \Illuminate\Support\Carbon::parse($t['month'].'-01')->translatedFormat('M') }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Per proyek --}}
        <div class="card">
            <h2 class="card-title">Biaya per proyek</h2>
            @forelse ($byProject as $row)
                <div class="border-b border-slate-100 py-3 last:border-0">
                    <div class="flex justify-between gap-3 text-sm"><b>{{ $row['name'] }}</b><b>{{ rupiah($row['pay']) }}</b></div>
                    <div class="mt-1 flex items-center gap-3">
                        <x-bar :value="$current['pay'] ? $row['pay'] / $current['pay'] * 100 : 0" tone="teal" class="flex-1" />
                        <span class="w-20 text-right text-xs text-brand-muted">{{ durasi($row['hours']) }}</span>
                    </div>
                </div>
            @empty
                <p class="muted mt-3">Belum ada lembur terealisasi di bulan ini.</p>
            @endforelse
        </div>
    </div>

    <div class="space-y-5">
        {{-- Beban minggu ini: risiko kelelahan --}}
        <div class="card">
            <h2 class="card-title">Beban lembur minggu ini</h2>
            <p class="muted">Hari kerja, batas {{ $maxWeekly }} jam/minggu · kuning ≥ {{ (int) $warnAt }} jam</p>
            @foreach ($weekLoad as $row)
                <div class="mt-3">
                    <div class="flex justify-between text-sm"><span>{{ $row['user']->name }}</span><b>{{ jam($row['hours']) }}</b></div>
                    <x-bar :value="$row['hours'] / $maxWeekly * 100" :tone="$row['hours'] >= $maxWeekly ? 'red' : ($row['hours'] >= $warnAt ? 'amber' : 'teal')" class="mt-1" />
                </div>
            @endforeach
        </div>

        {{-- Per karyawan --}}
        <div class="card">
            <h2 class="card-title">Per karyawan · {{ bulan($month) }}</h2>
            @forelse ($byPerson as $row)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 text-sm last:border-0">
                    <div><b>{{ $row['user']->name }}</b><p class="text-xs text-brand-muted">{{ durasi($row['hours']) }}{{ $row['holiday'] ? ' · '.$row['holiday'].'× hari libur' : '' }}</p></div>
                    <b>{{ rupiah($row['pay']) }}</b>
                </div>
            @empty
                <p class="muted mt-3">Belum ada data.</p>
            @endforelse
        </div>
    </div>
</div>
<style>
    .nt-dialog { margin: auto; width: min(460px, calc(100vw - 32px)); border: 0; border-radius: 1.25rem; padding: 1.5rem; color: #233956;
                 box-shadow: 0 30px 60px -20px rgba(37,70,109,.45); }
    .nt-dialog::backdrop { background: rgba(37,70,109,.35); backdrop-filter: blur(2px); }
    .nt-dialog-x { border-radius: .6rem; padding: .25rem .55rem; font-weight: 900; color: #9fb0c6; }
    .nt-dialog-x:hover { background: #f1f5f9; color: #25466d; }
    .nt-rank { display: grid; place-items: center; flex-shrink: 0; width: 1.75rem; height: 1.75rem; border-radius: 999px; background: #f1f5f9; font-size: .75rem; font-weight: 900; color: #25466d; }
</style>
@endsection

@push('scripts')
<script>
{
    const dlg = document.getElementById('karyawan-lembur');
    document.querySelector('a[href="#karyawan-lembur"]')?.addEventListener('click', (e) => { e.preventDefault(); dlg.showModal(); });
    dlg.querySelector('[data-close]').addEventListener('click', () => dlg.close());
    dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });   // klik di luar kotak → tutup
}
</script>
@endpush
