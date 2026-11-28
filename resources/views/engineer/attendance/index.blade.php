@extends('layouts.app')
@section('title', 'Absensi')

@section('content')
<x-page-header title="Absensi" subtitle="Check-in dan check-out dengan lokasi perangkat." />

<div class="grid gap-5 xl:grid-cols-2">
    <div class="card">
        <div class="flex items-center justify-between">
            <h2 class="card-title">Absensi hari ini</h2>
            <span id="gps-status" class="text-xs font-bold text-brand-muted">Lokasi belum diambil</span>
        </div>
        <p class="mt-3 text-2xl font-black text-brand-navy">
            @if (! $today?->check_in) Belum check-in
            @elseif (! $today->check_out) Sudah check-in {{ \App\Models\Attendance::hm($today->check_in) }}
            @else Selesai ({{ \App\Models\Attendance::hm($today->check_in) }} – {{ \App\Models\Attendance::hm($today->check_out) }})
            @endif
        </p>
        @error('latitude') <p class="error">{{ $message }}</p> @enderror

        @if (! $today?->check_in)
            <form method="POST" action="{{ route('engineer.attendance.check-in') }}" id="checkin-form" class="mt-5">
                @csrf
                <input type="hidden" name="latitude" id="latitude">
                <input type="hidden" name="longitude" id="longitude">
                <label class="mb-4 flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" id="demo-location" class="accent-brand-teal">
                    Gunakan lokasi simulasi (demo tanpa GPS/internet)
                </label>
                <button class="btn btn-primary">Check-in</button>
            </form>
        @elseif (! $today->check_out)
            <form method="POST" action="{{ route('engineer.attendance.check-out') }}" class="mt-5">
                @csrf
                <button class="btn btn-teal">Check-out</button>
            </form>
        @endif

        <p class="mt-5 rounded-xl bg-teal-50 p-4 text-xs text-teal-800">
            <b>Privasi:</b> lokasi hanya diminta saat check-in, bukan pelacakan terus-menerus.
        </p>
    </div>

    <div class="card">
        <h2 class="card-title mb-3">Riwayat 10 hari terakhir</h2>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($history as $a)
                    <tr>
                        <td>{{ tgl($a->date) }}</td>
                        <td>{{ \App\Models\Attendance::hm($a->check_in) }}</td>
                        <td>{{ \App\Models\Attendance::hm($a->check_out) }}</td>
                        <td><x-pill :status="$a->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center">Belum ada riwayat.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <a href="{{ route('engineer.corrections.index') }}" class="btn btn-soft btn-sm mt-4">Ajukan koreksi presensi →</a>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const form = document.getElementById('checkin-form');
    if (form) {
        form.addEventListener('submit', e => {
            const lat = document.getElementById('latitude'), lng = document.getElementById('longitude');
            const status = document.getElementById('gps-status');
            if (lat.value) return;                                   // lokasi sudah terisi → kirim
            e.preventDefault();
            if (document.getElementById('demo-location').checked) {  // koordinat contoh: Jakarta
                lat.value = -6.2425; lng.value = 106.8227; form.submit(); return;
            }
            if (!navigator.geolocation) { status.textContent = 'Perangkat tidak mendukung GPS'; return; }
            status.textContent = 'Mengambil lokasi...';
            navigator.geolocation.getCurrentPosition(
                pos => { lat.value = pos.coords.latitude; lng.value = pos.coords.longitude; form.submit(); },
                () => { status.textContent = 'Izin lokasi ditolak/tidak tersedia. Aktifkan GPS atau centang lokasi simulasi.'; status.classList.add('text-red-600'); },
                { timeout: 8000 }
            );
        });
    }
</script>
@endpush
