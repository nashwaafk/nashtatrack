@extends('layouts.app')
@section('title', $user->name)

@section('content')
<x-page-header :title="$user->name" :subtitle="$user->nik.' · '.$user->roleLabel()">
    <x-slot:actions>
        <x-pill :status="$user->status" />
        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary btn-sm">Ubah akun</a>
    </x-slot:actions>
</x-page-header>

<div class="card max-w-4xl">
    <dl class="grid gap-4 md:grid-cols-2">
        @foreach ([
            'Email' => $user->email, 'Username' => $user->username, 'Telepon' => $user->phone ?? '—',
            'Jabatan' => $user->job_title, 'Kompetensi / Bagian' => $user->department, 'Bergabung' => tgl($user->joined_at),
            'Gaji sebulan' => $user->salary ? rupiah($user->salary).' · upah lembur '.rupiah($user->hourlyRate()).'/jam' : 'Belum diisi',
            'Jumlah tugas' => $taskCount.' tugas', 'Tugas aktif' => $activeTaskCount.' tugas',
        ] as $label => $value)
            <div><dt class="label">{{ $label }}</dt><dd class="font-semibold text-brand-navy">{{ $value }}</dd></div>
        @endforeach
    </dl>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline mt-6">← Kembali</a>
</div>
@endsection
