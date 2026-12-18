@extends('layouts.app')
@section('title', 'Project Overview')

@section('content')
@php $actionCount = $waitingTasks->count(); @endphp

{{-- 1. Sapaan personal + tanggal + jam real time --}}
<x-greeting :subtitle="$actionCount ? $actionCount.' hal menunggu keputusan Anda.' : 'Semua antrian sudah beres.'" />

{{-- 2. Kartu angka: bisa diklik, ada ikon & keterangan --}}
<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Menunggu verifikasi" :value="$actionCount" icon="check" cta="Tinjau" :href="route('pm.verification.index')"
              :hint="$actionCount ? 'Tugas siap diperiksa PM' : 'Tidak ada antrian'" />
    <x-metric label="Proyek berisiko" :value="$criticalCount + $watchCount" accent="teal" icon="alert" :href="route('pm.projects.index', ['sort' => 'health'])"
              :hint="$criticalCount.' kritis · '.$watchCount.' perlu perhatian'" />
    <x-metric label="Kendala terbuka" :value="$issueCount" accent="blue" icon="info" href="#kendala"
              :hint="$highIssueCount.' berurgensi tinggi'" />
</div>

<div class="grid gap-5 xl:grid-cols-[1.15fr_.85fr]">
    <div class="min-w-0 space-y-5">
        {{-- 3. Antrian verifikasi tugas: verifikasi langsung dari dashboard --}}
        <div class="card">
            <div class="flex items-center justify-between gap-3">
                <h2 class="card-title">Menunggu verifikasi · {{ $waitingTasks->count() }}</h2>
                <a href="{{ route('pm.verification.index') }}" class="btn btn-soft btn-sm">Semua →</a>
            </div>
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

        {{-- 4. Daftar kendala terbuka --}}
        <div class="card" id="kendala">
            <div class="flex items-center justify-between gap-3">
                <h2 class="card-title">Kendala terbuka</h2>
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
                    <p class="muted mt-2">Tidak ada kendala terbuka.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 5. Kesehatan proyek (berlabel, urut risiko, bisa diklik) --}}
    <div class="min-w-0 self-start">
        <x-project-health :projects="$projects" />
    </div>
</div>

@endsection