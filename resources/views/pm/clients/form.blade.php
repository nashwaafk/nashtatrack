@extends('layouts.app')
@section('title', $client->exists ? 'Ubah Klien' : 'Tambah Klien')

@php $inlineErrors = true; @endphp

@section('content')
<x-page-header :title="$client->exists ? 'Ubah data klien' : 'Tambah klien baru'" :subtitle="$client->exists ? $client->code : 'Kode klien dibuat otomatis'" />

<form method="POST" novalidate class="card max-w-3xl"
      action="{{ $client->exists ? route('pm.clients.update', $client) : route('pm.clients.store') }}">
    @csrf
    @if ($client->exists) @method('PUT') @endif

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="label" for="name">Nama instansi / perusahaan *</label>
            <input class="input" id="name" name="name" value="{{ old('name', $client->name) }}">
            @error('name') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="sector">Sektor *</label>
            <select class="input" id="sector" name="sector">
                @foreach (\App\Models\Client::SECTORS as $s)
                    <option @selected(old('sector', $client->sector) === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="pic_name">Nama PIC *</label>
            <input class="input" id="pic_name" name="pic_name" value="{{ old('pic_name', $client->pic_name) }}">
            @error('pic_name') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="procurement">Metode pengadaan *</label>
            <select class="input" id="procurement" name="procurement">
                @foreach (\App\Models\Client::PROCUREMENTS as $p)
                    <option @selected(old('procurement', $client->procurement) === $p)>{{ $p }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="email">Email PIC *</label>
            <input class="input" type="email" id="email" name="email" value="{{ old('email', $client->email) }}">
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="phone">Telepon *</label>
            <input class="input" id="phone" name="phone" value="{{ old('phone', $client->phone) }}" placeholder="021-1234-5678">
            @error('phone') <p class="error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="mt-6 flex justify-end gap-2">
        <a href="{{ route('pm.clients.index') }}" class="btn btn-outline">Batal</a>
        <button class="btn btn-primary">Simpan klien</button>
    </div>
</form>
@endsection
