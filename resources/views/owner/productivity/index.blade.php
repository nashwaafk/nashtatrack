@extends('layouts.app')
@section('title', 'Produktivitas Karyawan')

@section('content')
<x-page-header title="Produktivitas Karyawan" subtitle="Peringkat karyawan paling rajin berdasarkan persentase kehadiran.">
    <x-slot:actions class="flex-col !items-stretch md:!items-end">
        <form method="GET">
            <select class="input" style="min-width: 15rem" name="period" onchange="this.form.submit()" aria-label="Bulan">
                @foreach ($periods as $key => $label)
                    <option value="{{ $key }}" @selected($period === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </x-slot:actions>
</x-page-header>

<div class="nt-prod-grid">
    {{-- ===== Atas: Diagram Top 5 ===== --}}
    <section class="card flex flex-col">
        <div class="mb-5">
            <h3 class="card-title">Top 5 Karyawan Produktif</h3>
            <p class="muted">Persentase kehadiran = hari hadir ÷ hari kerja</p>
        </div>

        @if ($top->isEmpty())
            <p class="rounded-xl border border-dashed border-sky-200 p-6 text-center text-sm text-brand-muted">Belum ada data karyawan.</p>
        @else
            <div class="nt-chart">
                {{-- Sumbu Y + garis bantu --}}
                <div class="nt-yaxis">
                    @foreach ([100, 75, 50, 25, 0] as $y)
                        <span style="bottom: {{ $y }}%">{{ $y }}%</span>
                    @endforeach
                </div>
                <div class="nt-plot">
                    @foreach ([100, 75, 50, 25] as $y)
                        <div class="nt-grid" style="bottom: {{ $y }}%"></div>
                    @endforeach
                    @foreach ($top as $i => $row)
                        <div class="nt-col" title="{{ $row['user']->name }}: {{ $row['present'] }} dari {{ $workDays }} hari kerja">
                            <div class="nt-bar {{ $i === 0 ? 'nt-bar-1' : '' }}" style="height: {{ max($row['attendancePct'], 2) }}%">
                                <b>{{ $row['attendancePct'] }}%</b>
                            </div>
                        </div>
                    @endforeach
                </div>
                {{-- Label nama di bawah batang --}}
                <div></div>
                <div class="nt-xlabels">
                    @foreach ($top as $i => $row)
                        <div class="min-w-0 text-center">
                            <span class="nt-rank {{ $i === 0 ? 'nt-rank-1' : '' }}">{{ $i + 1 }}</span>
                            <b class="nt-ellipsis mt-1 text-sm text-brand-navy">{{ $row['user']->name }}</b>
                            <span class="nt-ellipsis text-xs text-brand-muted">{{ $row['user']->department }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    {{-- ===== Bawah: Data kehadiran ===== --}}
    <section class="card flex flex-col">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div>
                <h3 class="card-title">Data Kehadiran Karyawan</h3>
                <p class="muted">{{ $periods[$period] }}</p>
            </div>
            <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-bold text-brand-navy">{{ $rows->count() }} karyawan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Nama Karyawan</th><th>Kompetensi</th><th class="text-center">Tugas</th><th class="text-center">TCR*</th><th>Total Kehadiran**</th><th></th></tr></thead>
                <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="font-bold text-brand-navy">{{ $row['user']->name }}</td>
                        <td>{{ $row['user']->department }}</td>
                        <td class="text-center">{{ $row['tasks'] }}</td>
                        <td class="text-center">{{ $row['tcr'] }}%</td>
                        <td>
                            <b class="text-brand-navy">{{ $row['present'] }} hari</b>
                            <span class="block text-xs text-brand-muted">{{ $row['onTime'] }} tepat waktu</span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('owner.productivity.show', ['user' => $row['user'], 'period' => $period]) }}" class="btn btn-soft btn-sm">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center">Tidak ada karyawan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <p class="mt-auto rounded-xl bg-sky-50 p-4 text-xs leading-relaxed text-slate-600" style="margin-top: 1.25rem">
            * TCR (Task Completion Rate) = tugas Terverifikasi ÷ seluruh tugas.<br>
            ** Total kehadiran = jumlah hari check-in pada bulan ini; tepat waktu = check-in paling lambat {{ config('nashtatrack.work_start') }}.
        </p>
    </section>
</div>

<style>
    .nt-prod-grid { display: grid; gap: 1.5rem; }

    .nt-chart { display: grid; grid-template-columns: 2.75rem 1fr; row-gap: .9rem; max-width: 56rem; margin: 0 auto; width: 100%; }
    .nt-yaxis { position: relative; height: 16rem; font-size: .7rem; font-weight: 700; color: #94a3b8; }
    .nt-yaxis span { position: absolute; right: .6rem; transform: translateY(50%); }
    .nt-plot, .nt-xlabels { display: grid; grid-template-columns: repeat({{ max($top->count(), 1) }}, minmax(0, 1fr)); gap: 1.25rem; }
    .nt-plot { position: relative; height: 16rem; border-bottom: 2px solid #cbd5e1; }
    .nt-grid { position: absolute; left: 0; right: 0; border-top: 1px dashed #e2e8f0; }
    .nt-col { position: relative; display: flex; align-items: flex-end; justify-content: center; height: 100%; }
    .nt-bar { position: relative; width: min(100%, 4.5rem); border-radius: .8rem .8rem .25rem .25rem;
              background: linear-gradient(0deg, #14b8a6, #5eead4); }
    .nt-bar-1 { background: linear-gradient(0deg, #ff7a1a, #ffb067); }
    .nt-bar b { position: absolute; bottom: 100%; left: 50%; transform: translateX(-50%); padding-bottom: .3rem; font-size: .85rem; color: #25466d; white-space: nowrap; }
    .nt-rank { display: inline-grid; place-items: center; width: 1.6rem; height: 1.6rem; border-radius: 999px; background: #e2e8f0;
               font-weight: 900; font-size: .75rem; color: #25466d; }
    .nt-rank-1 { background: linear-gradient(135deg, #ff7a1a, #ffb067); color: #fff; }
    .nt-ellipsis { display: block; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
    @media (max-width: 640px) { .nt-plot, .nt-xlabels { gap: .5rem; } .nt-yaxis, .nt-plot { height: 12rem; } }
</style>
@endsection