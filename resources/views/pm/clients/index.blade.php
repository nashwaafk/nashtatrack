@extends('layouts.app')
@section('title', 'Data Klien')

@section('content')
<x-page-header title="Data Klien" subtitle="Kelola data pelanggan dan segmennya (pemerintahan, BUMN, swasta, kesehatan).">
    <x-slot:actions><a href="{{ route('pm.clients.create') }}" class="btn btn-primary">+ Tambah Klien</a></x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <input class="input md:w-80" type="search" name="q" value="{{ $q }}" placeholder="Cari kode / nama / PIC / email...">
        <select class="input md:w-48" name="sector" onchange="this.form.submit()">
            @foreach (['Semua', ...\App\Models\Client::SECTORS] as $option)
                <option @selected($sector === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <select class="input md:w-60" name="sort" onchange="this.form.submit()">
            @foreach (['name' => 'Nama A–Z', 'projects' => 'Jumlah proyek', 'value' => 'Total nilai kontrak', 'code' => 'Kode'] as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>Urutkan: {{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-soft">Cari</button>
    </form>

    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Kode / Nama</th><th>Sektor</th><th>PIC & kontak</th><th>Pengadaan</th><th>Proyek</th><th>Total kontrak</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($clients as $client)
                <tr>
                    <td><b class="text-brand-navy">{{ $client->name }}</b><p class="text-xs">{{ $client->code }}</p></td>
                    <td><span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-bold text-sky-700">{{ $client->sector }}</span></td>
                    <td>{{ $client->pic_name }}<p class="text-xs">{{ $client->email }} · {{ $client->phone }}</p></td>
                    <td>{{ $client->procurement }}</td>
                    <td>{{ $client->projects_count }}</td>
                    <td>{{ rupiah($client->projects_sum_contract_value) }}</td>
                    <td class="space-x-1 whitespace-nowrap">
                        <a href="{{ route('pm.clients.edit', $client) }}" class="btn btn-outline btn-sm">Ubah</a>
                        <form method="POST" action="{{ route('pm.clients.destroy', $client) }}" class="inline" onsubmit="return confirm('Hapus klien {{ $client->name }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-6 text-center">Tidak ada klien sesuai pencarian/filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $clients->links() }}</div>
</div>
@endsection
