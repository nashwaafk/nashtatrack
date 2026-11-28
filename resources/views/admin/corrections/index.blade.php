@extends('layouts.app')
@section('title', 'Koreksi Presensi')

@section('content')
<x-page-header title="Verifikasi Koreksi Presensi" subtitle="Cek data awal, lalu setujui atau tolak dengan alasan." />

<div class="card">
    <div class="mb-4 flex flex-wrap gap-1.5">
        @foreach (['Semua', 'Menunggu', 'Disetujui', 'Ditolak'] as $option)
            <a href="{{ route('admin.corrections.index', ['status' => $option]) }}"
               @class(['rounded-full px-3 py-1.5 text-xs font-bold', 'bg-teal-100 text-teal-800' => $status === $option, 'bg-slate-100 text-slate-500' => $status !== $option])>{{ $option }}</a>
        @endforeach
    </div>

    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Karyawan</th><th>Tanggal</th><th>Jam diminta</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($corrections as $c)
                <tr>
                    <td><b class="text-brand-navy">{{ $c->user->name }}</b><p class="text-xs">{{ $c->reason }}</p></td>
                    <td>{{ tgl($c->date) }}</td>
                    <td>{{ \App\Models\Attendance::hm($c->after_in) }} – {{ \App\Models\Attendance::hm($c->after_out) }}</td>
                    <td><x-pill :status="$c->status" /></td>
                    <td><a href="{{ route('admin.corrections.show', $c) }}" class="btn btn-sm {{ $c->status === 'Menunggu' ? 'btn-primary' : 'btn-soft' }}">{{ $c->status === 'Menunggu' ? 'Tinjau' : 'Detail' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center">Tidak ada pengajuan untuk status ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $corrections->links() }}</div>
</div>
@endsection
