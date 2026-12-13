@extends('layouts.app')
@section('title', 'Admin Dashboard')

@section('content')
<x-greeting subtitle="Kelola akun, kehadiran, koreksi presensi, dan rekap lembur.">
    <a href="{{ route('admin.overtimes.index') }}" class="btn btn-primary">Rekap lembur →</a>
</x-greeting>

@if ($noSalaryCount)
    <a href="{{ route('admin.users.index', ['role' => 'engineer']) }}" class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
        <span><b>{{ $noSalaryCount }} Engineer belum diisi gajinya.</b> Upah lembur mereka belum bisa dihitung.</span>
        <span class="font-extrabold">Lengkapi →</span>
    </a>
@endif

<div class="mb-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
    <x-metric label="Akun aktif" :value="$activeUsers" icon="users" :href="route('admin.users.index')"
              :hint="$engineerCount.' di antaranya Engineer'" />
    <x-metric label="Check-in hari ini" :value="$presentToday" accent="teal" icon="pin" :href="route('admin.attendance.index')"
              :hint="max(0, $engineerCount - $presentToday).' Engineer belum absen'" />
    <x-metric label="Koreksi menunggu" :value="$pendingCorrections->count()" accent="blue" icon="edit" cta="Tinjau"
              :href="route('admin.corrections.index')" hint="Perlu disetujui atau ditolak" />
    <x-metric label="Upah lembur bulan ini" :value="rupiah($monthOvertime->sum('pay_amount'))" accent="navy" icon="money" cta="Rekap"
              :href="route('admin.overtimes.index')" :hint="jam($monthOvertime->sum('actual_hours')).' · '.$monthOvertime->count().' pengajuan selesai'" />
</div>

<div class="grid gap-5 xl:grid-cols-2">
    <div class="card">
        <div class="flex items-center justify-between">
            <h2 class="card-title">Koreksi perlu verifikasi</h2>
            <a href="{{ route('admin.corrections.index') }}" class="btn btn-soft btn-sm">Lihat pengajuan →</a>
        </div>
        @forelse ($pendingCorrections->take(4) as $c)
            <div class="my-3 flex items-center justify-between gap-3 rounded-xl border border-brand-line p-4">
                <div>
                    <b>{{ $c->user->name }}</b>
                    <p class="text-xs text-brand-muted">{{ tgl($c->date) }} · {{ $c->reason }}</p>
                </div>
                <a href="{{ route('admin.corrections.show', $c) }}" class="btn btn-primary btn-sm">Tinjau</a>
            </div>
        @empty
            <p class="muted mt-3">Tidak ada koreksi menunggu.</p>
        @endforelse
    </div>

    <div class="card">
        <div class="flex items-center justify-between">
            <h2 class="card-title">Akun terbaru</h2>
            <a href="{{ route('admin.users.index') }}" class="btn btn-soft btn-sm">Kelola akun →</a>
        </div>
        @foreach ($recentUsers as $u)
            <div class="flex items-center justify-between border-b border-slate-100 py-3 last:border-0">
                <div>
                    <b>{{ $u->name }}</b>
                    <p class="text-xs text-brand-muted">{{ $u->roleLabel() }} · {{ $u->department }}</p>
                </div>
                <x-pill :status="$u->status" />
            </div>
        @endforeach
    </div>
</div>
@endsection
