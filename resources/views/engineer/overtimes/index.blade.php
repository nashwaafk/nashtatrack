@extends('layouts.app')
@section('title', 'Lembur')

@section('content')
<x-page-header title="Lembur" subtitle="Ajukan lembur ke PM. Jam yang dibayar dihitung otomatis dari jam check-out absensi.">
    <x-slot:actions>
        <a href="{{ route('engineer.overtimes.create') }}" class="btn btn-primary">+ Ajukan lembur</a>
    </x-slot:actions>
</x-page-header>

@unless ($hasSalary)
    <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-800">
        Gaji Anda belum diisi Admin/HR, jadi upah lembur belum bisa dihitung. Jam lembur tetap tercatat.
    </div>
@endunless

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Lembur minggu ini (hari kerja)" :value="jam($weekHours).' / '.$maxWeekly" icon="clock"
              :hint="'Sisa '.durasi(max(0, $maxWeekly - $weekHours)).' · maks. 4 jam/hari'" />
    <x-metric label="Realisasi {{ bulan($month) }}" :value="durasi($monthHours)" accent="teal" icon="check"
              hint="Dari jam check-out absensi" />
    <x-metric label="Upah lembur {{ bulan($month) }}" :value="rupiah($monthPay)" accent="blue" icon="money"
              :hint="$pendingPay ? 'Estimasi menunggu: '.rupiah($pendingPay) : 'Sesuai PP 35/2021'" />
</div>

<div class="grid gap-5 xl:grid-cols-[1.35fr_.65fr]">
    <div class="card min-w-0">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-1.5">
                @foreach (['Semua', ...\App\Models\Overtime::STATUSES] as $option)
                    <a href="{{ request()->fullUrlWithQuery(['status' => $option]) }}"
                       @class(['rounded-full px-3 py-1.5 text-xs font-bold', 'bg-teal-100 text-teal-800' => $status === $option, 'bg-slate-100 text-slate-500' => $status !== $option])>{{ $option }}</a>
                @endforeach
            </div>
            <form method="GET">
                <input type="hidden" name="status" value="{{ $status }}">
                <input class="input" type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" aria-label="Bulan">
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>No.</th><th>Tanggal</th><th>Jadwal</th><th>Jam</th><th>Upah</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse ($overtimes as $ot)
                    <tr>
                        <td class="whitespace-nowrap font-bold">{{ $ot->number }}</td>
                        <td>{{ $ot->work_date->translatedFormat('D, d M') }}
                            <span class="block text-xs text-brand-muted">{{ $ot->day_type }}{{ $ot->project ? ' · '.$ot->project->name : '' }}</span></td>
                        <td class="whitespace-nowrap">{{ $ot->timeRange() }}</td>
                        <td>
                            @if ($ot->status === 'Selesai')
                                <b>{{ durasi($ot->actual_hours) }}</b>
                                <span class="block text-xs text-brand-muted">rencana {{ durasi($ot->planned_hours) }}</span>
                            @else
                                {{ durasi($ot->planned_hours) }}
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            @php $pay = $ot->payOrEstimate(); @endphp
                            @if ($ot->status === 'Selesai') <b>{{ rupiah($pay) }}</b>
                            @elseif ($pay) <span class="text-brand-muted">± {{ rupiah($pay) }}</span>
                            @else <span class="muted">—</span> @endif
                        </td>
                        <td>
                            <x-pill :status="$ot->status" />
                            @if ($ot->status === 'Ditolak' && $ot->review_note)
                                <p class="mt-1 max-w-48 text-xs text-red-600">{{ $ot->review_note }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap"><a href="{{ route('engineer.overtimes.show', $ot) }}" class="btn btn-soft btn-sm">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center">Belum ada pengajuan lembur di {{ bulan($month) }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-5">
        <x-overtime-week :user="auth()->user()" />
        <div class="rounded-2xl border border-teal-100 bg-teal-50 p-5 text-sm leading-relaxed text-teal-900">
            <b>Alur lembur</b>
            <ol class="mt-2 list-decimal space-y-1 pl-5">
                <li>Ajukan jadwal & alasan → <x-pill status="Diajukan" /></li>
                <li>PM menyetujui → <x-pill status="Disetujui" /></li>
                <li>Hari H: lakukan <b>check-out</b> di menu Absensi setelah lembur selesai.</li>
                <li>Sistem menghitung jam & upah → <x-pill status="Selesai" /></li>
            </ol>
            <p class="mt-2 text-xs">Tidak ada absensi di jam lembur → <x-pill status="Tidak terlaksana" /></p>
        </div>
    </div>
</div>
@endsection
