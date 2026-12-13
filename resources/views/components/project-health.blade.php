@props(['projects'])

@php
    // Urutkan dari paling berisiko: terlambat → anggaran tidak aman → paling dekat tenggat
    $sorted = $projects->sortBy(function ($p) {
        $s = $p->scheduleInfo();
        $b = $p->budgetInfo();
        return [$s['late'] > 0 ? 0 : 1, $b['state'] === 'Aman' ? 1 : 0, $s['left']];
    });
    $canOpen = auth()->user()->role === 'pm';   // hanya PM yang punya halaman detail proyek
    $barColor = ['Aman' => 'bg-brand-teal', 'Menipis' => 'bg-amber-400'];
@endphp

{{-- Kesehatan proyek: progres berbobot, pemakaian anggaran jam ("stok"), jadwal & denda --}}
<div class="card">
    <h2 class="card-title">Kesehatan proyek</h2>
    <p class="muted">Urut dari paling berisiko{{ $canOpen ? ' · klik untuk detail' : '' }}</p>

    <div class="mt-4 space-y-3">
        @forelse ($sorted as $project)
            @php
                $b = $project->budgetInfo();
                $s = $project->scheduleInfo();
                $progress = $project->weightedProgress();
                $risk = $s['late'] > 0 ? $s['state'] : match ($b['state']) {
                    'Menipis' => 'Anggaran menipis',
                    'Habis' => 'Anggaran habis',
                    'Melebihi anggaran' => 'Melebihi anggaran',
                    default => 'Aman',
                };
            @endphp
            <{{ $canOpen ? 'a' : 'div' }} @if ($canOpen) href="{{ route('pm.projects.show', $project) }}" @endif
                class="block rounded-2xl border border-brand-line border-l-4 bg-slate-50/50 p-4 {{ $s['late'] > 0 ? 'border-l-red-500' : ($b['state'] !== 'Aman' ? 'border-l-amber-400' : 'border-l-brand-teal') }} {{ $canOpen ? 'transition hover:-translate-y-0.5 hover:bg-white hover:shadow-md' : '' }}">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <b class="block text-[15px] text-brand-ink">{{ $project->name }}</b>
                        <span class="text-xs text-brand-muted">{{ $project->code }} · {{ $project->client->name }}</span>
                    </div>
                    <x-pill :status="$risk" />
                </div>

                <div class="mt-3 flex justify-between text-xs font-semibold text-slate-500"><span>Progres</span><span>{{ $progress }}%</span></div>
                <x-bar :value="$progress" class="mt-1" />

                <div class="mt-2 flex justify-between text-xs font-semibold text-slate-500">
                    <span>Jam terpakai</span>
                    <span>{{ jam($b['used']) }} / {{ jam($b['budget']) }} · {{ $b['state'] }}</span>
                </div>
                <div class="bar mt-1"><div class="h-full rounded-full {{ $barColor[$b['state']] ?? 'bg-brand-red' }}" style="width: {{ min(100, $b['pct']) }}%"></div></div>

                @if ($s['penalty'] > 0)
                    <p class="mt-3 rounded-lg bg-red-50 px-3 py-1.5 text-xs font-bold text-red-600">Estimasi denda {{ rupiah($s['penalty']) }}</p>
                @endif
            </{{ $canOpen ? 'a' : 'div' }}>
        @empty
            <p class="muted">Belum ada proyek.</p>
        @endforelse
    </div>
</div>