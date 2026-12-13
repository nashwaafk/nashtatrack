@extends('layouts.app')
@section('title', 'Rekap Lembur')

@section('content')
<x-page-header title="Rekap Lembur" :subtitle="'Upah lembur '.bulan($f['month']).' per karyawan untuk penggajian · PP 35/2021'">
    <x-slot:actions>
        <a href="{{ route('admin.overtimes.export', request()->query()) }}" class="btn btn-primary">⇩ Unduh CSV</a>
    </x-slot:actions>
</x-page-header>

@if ($noSalary->isNotEmpty())
    <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-800">
        <b>Gaji belum diisi:</b>
        @foreach ($noSalary as $u)
            <a href="{{ route('admin.users.edit', $u) }}" class="font-bold underline">{{ $u->name }}</a>{{ $loop->last ? '' : ',' }}
        @endforeach
        — upah lembur mereka belum dapat dihitung.
    </div>
@endif

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Total upah lembur" :value="rupiah($totalPay)" icon="money" :hint="bulan($f['month'])" />
    <x-metric label="Jam lembur terealisasi" :value="durasi($totalHours)" accent="teal" icon="clock" :hint="$rows->count().' karyawan'" />
    <x-metric label="Mendekati batas minggu ini" :value="$nearLimit->count().' orang'" accent="red" icon="alert"
              :hint="$nearLimit->isEmpty() ? 'Semua di bawah 80% dari 18 jam' : $nearLimit->map(fn ($r) => $r['user']->name.' '.jam($r['hours']))->implode(', ')" />
</div>

<div class="card">
    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <input class="input md:w-44" type="month" name="month" value="{{ $f['month'] }}" onchange="this.form.submit()" aria-label="Bulan">
        <select class="input md:w-52" name="department" onchange="this.form.submit()">
            @foreach (['Semua', ...$departments] as $d)
                <option @selected($f['department'] === $d)>{{ $d }}</option>
            @endforeach
        </select>
        <input class="input md:w-64" type="search" name="q" value="{{ $f['q'] }}" placeholder="Cari nama / NIK...">
        <select class="input md:w-56" name="sort" onchange="this.form.submit()">
            @foreach (['pay' => 'Upah terbesar', 'hours' => 'Jam terbanyak', 'name' => 'Nama A–Z'] as $key => $label)
                <option value="{{ $key }}" @selected($f['sort'] === $key)>Urutkan: {{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-soft">Terapkan</button>
    </form>

    <h2 class="card-title mb-2">Ringkasan per karyawan</h2>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Karyawan</th><th>Gaji / upah sejam</th><th class="text-right">Pengajuan</th><th class="text-right">Jam disetujui</th><th class="text-right">Realisasi</th><th class="text-right">Di hari libur</th><th class="text-right">Upah lembur</th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="font-bold text-brand-navy">{{ $row['user']->name }}<span class="block text-xs font-normal text-brand-muted">{{ $row['user']->nik }} · {{ $row['user']->department }}</span></td>
                    <td>{{ $row['user']->salary ? rupiah($row['user']->salary) : '—' }}<span class="block text-xs text-brand-muted">{{ $row['user']->salary ? rupiah($row['user']->hourlyRate()).'/jam' : 'belum diisi' }}</span></td>
                    <td class="text-right">{{ $row['count'] }}</td>
                    <td class="text-right">{{ durasi($row['approved']) }}</td>
                    <td class="text-right font-bold">{{ durasi($row['actual']) }}</td>
                    <td class="text-right">{{ durasi($row['holiday']) }}</td>
                    <td class="text-right font-black">{{ rupiah($row['pay']) }}@if ($row['missing']) <span class="block text-xs font-normal text-amber-700">{{ $row['missing'] }} belum dihitung</span> @endif</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-6 text-center">Belum ada lembur di {{ bulan($f['month']) }}.</td></tr>
            @endforelse
            @if ($rows->isNotEmpty())
                <tr class="bg-slate-50 font-black">
                    <td colspan="4" class="text-right">TOTAL</td>
                    <td class="text-right">{{ durasi($totalHours) }}</td><td></td>
                    <td class="text-right">{{ rupiah($totalPay) }}</td>
                </tr>
            @endif
            </tbody>
        </table>
    </div>

    <h2 class="card-title mt-8 mb-2">Rincian pengajuan</h2>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>No.</th><th>Tanggal</th><th>Karyawan</th><th>Jenis hari</th><th>Jadwal</th><th class="text-right">Realisasi</th><th class="text-right">Pengali</th><th class="text-right">Upah</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($items as $o)
                <tr>
                    <td class="whitespace-nowrap font-bold">{{ $o->number }}</td>
                    <td>{{ $o->work_date->translatedFormat('D, d M') }}</td>
                    <td>{{ $o->user->name }}</td>
                    <td><x-pill :status="$o->day_type" /></td>
                    <td class="whitespace-nowrap">{{ $o->timeRange() }}</td>
                    <td class="text-right">{{ $o->actual_hours !== null ? durasi($o->actual_hours) : '—' }}</td>
                    <td class="text-right">{{ $o->status === 'Selesai' ? '× '.str_replace('.', ',', (string) $o->multiplier()) : '—' }}</td>
                    <td class="text-right font-bold">{{ $o->status === 'Selesai' && $o->pay_amount !== null ? rupiah($o->pay_amount) : '—' }}</td>
                    <td><x-pill :status="$o->status" /></td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-6 text-center">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-4 rounded-xl bg-sky-50 p-4 text-xs leading-relaxed text-slate-600">
        Upah sejam = 1/173 × gaji sebulan. Hari kerja: jam ke-1 ×1,5, jam berikutnya ×2.
        Hari libur (5 hari kerja): jam ke-1–8 ×2, jam ke-9 ×3, jam ke-10–12 ×4. Hanya status <b>Selesai</b> yang dibayar.
    </p>
</div>
@endsection
