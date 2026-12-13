@props(['projects'])

@php
    // Urutkan dari paling berisiko: Kritis → Perlu perhatian → Sehat → Belum mulai
    $rank = ['Kritis' => 0, 'Perlu perhatian' => 1, 'Sehat' => 2, 'Belum mulai' => 3, 'Selesai' => 4];
    $rows = $projects->map(fn ($p) => ['project' => $p, 'h' => $p->healthInfo(), 's' => $p->scheduleInfo()])
        ->sortBy(fn ($r) => [$rank[$r['h']['status']] ?? 5, $r['h']['gap']]);
    $canOpen = auth()->user()->role === 'pm';   // hanya PM yang punya halaman detail proyek
    $border = ['Kritis' => 'border-l-red-500', 'Perlu perhatian' => 'border-l-amber-400', 'Sehat' => 'border-l-brand-teal'];
@endphp

{{-- Kesehatan proyek: progres dibandingkan waktu berjalan (+ tugas lewat tenggat & kendala tinggi) --}}
<div class="card">
    <h2 class="card-title">Kesehatan proyek</h2>
    <p class="muted">Proyek sehat jika progres mengimbangi waktu yang sudah berjalan{{ $canOpen ? ' · klik untuk detail' : '' }}</p>

    <div class="mt-4 space-y-3">
        @forelse ($rows as ['project' => $project, 'h' => $h, 's' => $s])
            <{{ $canOpen ? 'a' : 'div' }} @if ($canOpen) href="{{ route('pm.projects.show', $project) }}" @endif
                class="block rounded-2xl border border-brand-line border-l-4 bg-slate-50/50 p-4 {{ $border[$h['status']] ?? 'border-l-slate-300' }} {{ $canOpen ? 'transition hover:-translate-y-0.5 hover:bg-white hover:shadow-md' : '' }}">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <b class="block text-[15px] text-brand-ink">{{ $project->name }}</b>
                        <span class="text-xs text-brand-muted">{{ $project->code }} · {{ $project->client->name }}</span>
                    </div>
                    <x-pill :status="$h['status']" />
                </div>

                <p class="mt-2 text-xs font-semibold text-slate-600">ⓘ {{ $h['reason'] }}</p>

                <div class="mt-3 flex justify-between text-xs font-semibold text-slate-500"><span>Progres</span><span>{{ $h['progress'] }}%</span></div>
                <x-bar :value="$h['progress']" class="mt-1" />

                <div class="mt-2 flex justify-between text-xs font-semibold text-slate-500"><span>Waktu berjalan</span><span>{{ $h['elapsed'] }}%</span></div>
                <x-bar :value="$h['elapsed']" tone="navy" class="mt-1" />

                @if ($s['penalty'] > 0)
                    <p class="mt-3 rounded-lg bg-red-50 px-3 py-1.5 text-xs font-bold text-red-600">Estimasi denda {{ rupiah($s['penalty']) }}</p>
                @endif
            </{{ $canOpen ? 'a' : 'div' }}>
        @empty
            <p class="muted">Belum ada proyek.</p>
        @endforelse
    </div>
</div>
