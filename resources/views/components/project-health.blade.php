@props(['projects'])

{{-- Kesehatan proyek: progres berbobot, sisa anggaran jam ("stok"), jadwal & denda --}}
<div class="card">
    <h2 class="card-title">Kesehatan proyek</h2>
    {{--<p class="muted mb-2">Dihitung otomatis dari tugas & timesheet disetujui</p>--}}

    @forelse ($projects as $project)
        @php
            $b = $project->budgetInfo();
            $s = $project->scheduleInfo();
            $progress = $project->weightedProgress();
        @endphp
        <div class="border-b border-slate-100 py-3 last:border-0">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <b class="text-sm">{{ $project->name }}</b>
                <span class="flex gap-1"><x-pill :status="$s['state']" /><x-pill :status="$b['state']" /></span>
            </div>
            <div class="mt-1 flex justify-between text-xs text-brand-muted">
                <span>Progres {{ $progress }}%</span>
                <span>Sisa {{ jam($b['left']) }} dari {{ jam($b['budget']) }}</span>
            </div>
            <x-bar :value="$progress" class="mt-1" />
            <x-bar :value="$b['pct']" :state="$b['state']" class="mt-1" />
            @if ($s['penalty'] > 0)
                <p class="mt-1 text-xs font-semibold text-red-600">
                    Estimasi denda {{ rupiah($s['penalty']) }}
                    ({{ min($s['late'], config('nashtatrack.penalty_max_days')) }} hari × 1‰ × {{ rupiah($project->contract_value) }})
                </p>
            @endif
        </div>
    @empty
        <p class="muted">Belum ada proyek.</p>
    @endforelse

    <p class="mt-2 text-xs text-brand-muted">Bar atas = progres · bar bawah = pemakaian anggaran jam (teal aman, kuning ≥80%, merah habis).</p>
</div>
