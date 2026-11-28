@extends('layouts.app')
@section('title', 'Admin Dashboard')

@section('content')
<x-page-header title="Admin Dashboard" subtitle="Kelola akun, hak akses, kehadiran, dan permintaan koreksi presensi." />

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-metric label="Akun aktif" :value="$activeUsers" />
    <x-metric label="Check-in hari ini" :value="$presentToday" accent="teal" />
    <x-metric label="Koreksi menunggu" :value="$pendingCorrections->count()" accent="blue" />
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
