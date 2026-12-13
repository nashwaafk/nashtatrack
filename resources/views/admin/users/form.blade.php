@extends('layouts.app')
@section('title', $user->exists ? 'Ubah Akun' : 'Tambah Akun')

@php $inlineErrors = true; @endphp

@section('content')
<x-page-header :title="$user->exists ? 'Ubah data karyawan' : 'Tambah akun karyawan'" subtitle="NIK, email, dan username tidak boleh duplikat." />

<form method="POST" novalidate class="card max-w-4xl"
      action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    @php
        $fields = [
            ['nik', 'NIK internal *', 'text', 'NST-007'],
            ['name', 'Nama lengkap *', 'text', ''],
            ['email', 'Email *', 'email', 'nama@nashtatrack.demo'],
            ['username', 'Username *', 'text', 'nama.belakang'],
            ['phone', 'Telepon', 'text', '0812-xxxx-xxxx'],
            ['job_title', 'Jabatan *', 'text', ''],
        ];
    @endphp

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($fields as [$field, $label, $type, $placeholder])
            <div>
                <label class="label" for="{{ $field }}">{{ $label }}</label>
                <input class="input" type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $user->$field) }}" placeholder="{{ $placeholder }}">
                @error($field) <p class="error">{{ $message }}</p> @enderror
            </div>
        @endforeach

        <div>
            <label class="label" for="department">Kompetensi / Bagian *</label>
            <select class="input" id="department" name="department">
                @foreach (\App\Models\User::DEPARTMENTS as $d)
                    <option @selected(old('department', $user->department) === $d)>{{ $d }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="salary">Gaji sebulan (Rp)</label>
            <input class="input" type="text" inputmode="numeric" id="salary" name="salary" placeholder="8650000"
                   value="{{ old('salary', $user->salary) }}" data-salary>
            <p class="mt-1 text-xs text-brand-muted">Gaji pokok + tunjangan tetap. Upah lembur per jam = 1/173 × gaji
                → <b id="salary-hint">{{ $user->salary ? rupiah($user->hourlyRate()) : 'Rp 0' }}</b>/jam.</p>
            @error('salary') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="joined_at">Tanggal bergabung *</label>
            <input class="input" type="date" id="joined_at" name="joined_at" value="{{ old('joined_at', $user->joined_at?->toDateString()) }}">
            @error('joined_at') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="role">Peran (hak akses) *</label>
            <select class="input" id="role" name="role">
                @foreach (\App\Models\User::ROLES as $key => $label)
                    <option value="{{ $key }}" @selected(old('role', $user->role) === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('role') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="status">Status *</label>
            <select class="input" id="status" name="status">
                @foreach (['Aktif', 'Nonaktif'] as $s)
                    <option @selected(old('status', $user->status) === $s)>{{ $s }}</option>
                @endforeach
            </select>
            @error('status') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="password">Kata sandi {{ $user->exists ? '(kosongkan jika tidak diubah)' : '*' }}</label>
            <input class="input" type="password" id="password" name="password" autocomplete="new-password">
            <p class="mt-1 text-xs text-brand-muted">Minimal 8 karakter, berisi huruf dan angka.</p>
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">Ulangi kata sandi</label>
            <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
        </div>
    </div>

    <div class="mt-6 flex justify-end gap-2">
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Batal</a>
        <button class="btn btn-primary">Simpan akun</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
{
    // Pratinjau upah sejam = gaji ÷ 173 (PP 35/2021 Pasal 32)
    const input = document.querySelector('[data-salary]');
    const hint = document.getElementById('salary-hint');
    const update = () => {
        const salary = parseInt((input.value || '').replace(/\D/g, ''), 10) || 0;
        hint.textContent = 'Rp ' + Math.round(salary / {{ config('nashtatrack.overtime.hourly_divisor') }}).toLocaleString('id-ID');
    };
    input.addEventListener('input', update);
}
</script>
@endpush
