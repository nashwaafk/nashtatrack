@extends('layouts.app')
@section('title', 'Akun Karyawan')

@section('content')
<x-page-header title="User & Account Management" subtitle="Tambah akun, cari karyawan, ubah peran, atau hapus akun yang memenuhi syarat.">
    <x-slot:actions><a href="{{ route('admin.users.create') }}" class="btn btn-primary">+ Tambah akun</a></x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <input class="input md:w-80" type="search" name="q" value="{{ $q }}" placeholder="Cari nama / NIK / username / email...">
        <select class="input md:w-52" name="role" onchange="this.form.submit()">
            <option value="Semua">Semua peran</option>
            @foreach (\App\Models\User::ROLES as $key => $label)
                <option value="{{ $key }}" @selected($role === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select class="input md:w-56" name="sort" onchange="this.form.submit()">
            @foreach (['name' => 'Nama A–Z', 'nik' => 'NIK', 'joined' => 'Bergabung terbaru'] as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>Urutkan: {{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-soft">Cari</button>
    </form>

    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Nama / NIK</th><th>Jabatan</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td><b class="text-brand-navy">{{ $u->name }}</b><p class="text-xs">{{ $u->nik }} · {{ $u->username }}</p></td>
                    <td>{{ $u->job_title }}<p class="text-xs">{{ $u->department }}</p></td>
                    <td><span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-bold text-sky-700">{{ $u->roleLabel() }}</span></td>
                    <td><x-pill :status="$u->status" /></td>
                    <td class="space-x-1 whitespace-nowrap">
                        <a href="{{ route('admin.users.show', $u) }}" class="btn btn-soft btn-sm">Detail</a>
                        <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-outline btn-sm">Ubah</a>
                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus akun {{ $u->name }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center">Tidak ada akun sesuai pencarian/filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</div>
@endsection
