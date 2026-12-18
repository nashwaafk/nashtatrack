@extends('layouts.app')
@section('title', 'Project Overview')

@section('content')
@php $actionCount = $submittedOvertimes->count() + $waitingTasks->count() + $submittedTimesheets->count(); @endphp

{{-- 1. Sapaan personal + tanggal + jam real time --}}
<x-greeting :subtitle="$actionCount ? $actionCount.' hal menunggu keputusan Anda.' : 'Semua antrian sudah beres.'" />

{{-- 2. Kartu angka: bisa diklik, ada ikon & keterangan --}}
<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Perlu tindakan" :value="$actionCount" icon="check" cta="Tinjau" :href="route('pm.overtimes.index')"
              :hint="$submittedOvertimes->count().' lembur · '.$submittedTimesheets->count().' laporan · '.$waitingTasks->count().' verifikasi'" />
    <x-metric label="Proyek berisiko" :value="$criticalCount + $watchCount" accent="teal" icon="alert" :href="route('pm.projects.index', ['sort' => 'health'])"
              :hint="$criticalCount.' kritis · '.$watchCount.' perlu perhatian'" />
    <x-metric label="Kendala" :value="$issueCount" accent="blue" icon="info" href="#kendala"
              :hint="$highIssueCount.' berurgensi tinggi'" />
</div>

<div class="grid gap-5 xl:grid-cols-[1.15fr_.85fr]">
    <div class="min-w-0 space-y-5">
        {{-- 3. Antrian persetujuan: tab + setujui langsung dari dashboard --}}
        <div class="card">
            <div class="flex items-center justify-between gap-3">
                <h2 class="card-title">Antrian persetujuan</h2>
            </div>

                <div class="nt-tabs2 mt-3" role="tablist">
                <button type="button" class="nt-tab2 is-on" data-tab="ot">Lembur {{ $submittedOvertimes->count() }}</button>
                <button type="button" class="nt-tab2" data-tab="ts">Laporan harian {{ $submittedTimesheets->count() }}</button>
                <button type="button" class="nt-tab2" data-tab="vf">Verifikasi tugas {{ $waitingTasks->count() }}</button>
            </div>

            {{-- Tab lembur --}}
            <div data-pane="ot">
                @forelse ($submittedOvertimes as $ot)
                    @php $weekUsed = \App\Models\Overtime::weekWorkdayHours($ot->user_id, $ot->work_date, $ot->id); @endphp
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-line bg-slate-50/50 p-4 sm:flex-nowrap">
                        <a href="{{ route('pm.overtimes.show', $ot) }}" class="min-w-0 flex-1 hover:text-brand-teal">
                            <b>{{ $ot->number }} · {{ $ot->user->name }}</b>
                            <p class="text-xs text-brand-muted">{{ $ot->work_date->translatedFormat('D, d M') }} · {{ $ot->timeRange() }} ·
                                <b class="text-brand-navy">{{ durasi($ot->planned_hours) }}</b> · {{ $ot->project?->name ?? 'Internal' }}</p>
                            @unless ($ot->isHoliday())
                                <p class="text-[11px] text-brand-muted">Minggu ini sudah {{ jam($weekUsed) }} dari {{ config('nashtatrack.overtime.max_weekly') }} jam</p>
                            @endunless
                        </a>
                        <div class="flex shrink-0 items-center gap-2">
                            <a href="{{ route('pm.overtimes.show', $ot) }}" class="btn btn-danger btn-sm" title="Tolak dengan catatan">Tolak</a>
                            <form method="POST" action="{{ route('pm.overtimes.approve', $ot) }}" class="m-0"
                                  data-msg="Setujui lembur {{ $ot->number }} ({{ $ot->timeRange() }})?" onsubmit="return confirm(this.dataset.msg)">
                                @csrf
                                <input type="hidden" name="from" value="dashboard">
                                <button class="btn btn-teal btn-sm">✓ Setujui</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="muted mt-3">Tidak ada pengajuan lembur menunggu.</p>
                @endforelse
                <a href="{{ route('pm.overtimes.index') }}" class="mt-3 inline-block text-xs font-bold text-teal-700">Semua pengajuan lembur →</a>
            </div>

            {{-- Tab laporan harian --}}
            <div data-pane="ts" hidden>
                @forelse ($submittedTimesheets as $ts)
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-line bg-slate-50/50 p-4 sm:flex-nowrap">
                        <a href="{{ route('pm.timesheets.show', $ts) }}" class="min-w-0 flex-1 hover:text-brand-teal">
                            <b>{{ $ts->number }} · {{ $ts->user->name }}</b>
                            <p class="text-xs text-brand-muted">{{ tgl($ts->work_date) }} · {{ $ts->projectNames() }} · <b class="text-brand-navy">{{ $ts->lines->count() }} aktivitas</b></p>
                        </a>
                        <div class="flex shrink-0 items-center gap-2">
                            <a href="{{ route('pm.timesheets.show', $ts) }}" class="btn btn-danger btn-sm" title="Tolak dengan catatan">Tolak</a>
                            <form method="POST" action="{{ route('pm.timesheets.approve', $ts) }}" class="m-0"
                                  data-msg="Setujui laporan {{ $ts->number }}?" onsubmit="return confirm(this.dataset.msg)">
                                @csrf
                                <input type="hidden" name="from" value="dashboard">
                                <button class="btn btn-teal btn-sm">✓ Setujui</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="muted mt-3">Tidak ada laporan harian menunggu.</p>
                @endforelse
                <a href="{{ route('pm.timesheets.index') }}" class="mt-3 inline-block text-xs font-bold text-teal-700">Semua laporan harian →</a>
            </div>

            {{-- Tab verifikasi tugas --}}
            <div data-pane="vf" hidden>
                @forelse ($waitingTasks as $task)
                    <x-task-card :task="$task" show-assignee :href="route('pm.verification.show', $task)">
                        <form method="POST" action="{{ route('pm.verification.approve', $task) }}" class="m-0"
                              data-msg="Verifikasi tugas &quot;{{ $task->name }}&quot;?" onsubmit="return confirm(this.dataset.msg)">
                            @csrf
                            <input type="hidden" name="from" value="dashboard">
                            <button class="btn btn-teal btn-sm">✓ Verifikasi</button>
                        </form>
                    </x-task-card>
                @empty
                    <p class="muted mt-3">Belum ada tugas menunggu verifikasi.</p>
                @endforelse
            </div>
        </div>

        {{-- 4. Daftar kendala terbuka --}}
        <div class="card" id="kendala">
            <div class="flex items-center justify-between gap-3">
                <h2 class="card-title">Kendala</h2>
                <span class="rounded-full bg-red-50 px-2.5 py-1 text-[11px] font-extrabold text-red-600">{{ $issueCount }} aktif</span>
            </div>
            <div class="mt-2">
                @forelse ($issues as $task)
                    @php $urgent = $task->urgency === 'Tinggi'; @endphp
                    <div class="flex gap-3 border-t border-slate-100 py-3 first:border-0">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl font-black {{ $urgent ? 'bg-red-50 text-red-600' : 'bg-amber-50 text-amber-700' }}">!</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <b class="text-sm text-brand-ink">{{ $task->issue }}</b>
                                @if ($task->urgency) <x-pill :status="$task->urgency" /> @endif
                            </div>
                            <p class="text-xs text-brand-muted">{{ $task->name }} · {{ $task->project->name }} · {{ $task->assignee->name }}</p>
                        </div>
                    </div>
                @empty
                    <p class="muted mt-2">Tidak ada kendala</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 5. Kesehatan proyek (berlabel, urut risiko, bisa diklik) --}}
    <div class="min-w-0 self-start">
        <x-project-health :projects="$projects" />
    </div>
</div>

<style>
    .nt-tabs2 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .25rem; padding: .25rem; border-radius: .75rem; background: #f1f5f9; }
    .nt-tab2 { border-radius: .6rem; padding: .45rem .6rem; font-size: .8rem; font-weight: 700; color: #5b6b80; text-align: center; }
    .nt-tab2.is-on { background: #fff; color: #233956; box-shadow: 0 3px 8px -4px rgba(37,70,109,.35); }
</style>
@endsection

@push('scripts')
<script>
{
    // Tab antrian: Lembur / Laporan harian / Verifikasi tugas
    const tabs = document.querySelectorAll('[data-tab]');
    tabs.forEach(tab => tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.toggle('is-on', t === tab));
        document.querySelectorAll('[data-pane]').forEach(p => p.hidden = p.dataset.pane !== tab.dataset.tab);
    }));
}
</script>
@endpush
