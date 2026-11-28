@extends('layouts.app')
@section('title', 'Absensi')

@section('content')
<x-page-header title="Absensi" subtitle="Check-in dan check-out dengan lokasi perangkat." />

{{-- Animasi panel peta & titik lokasi (CSS biasa, tidak perlu npm run build) --}}
<style>
    .nt-map-panel { overflow: hidden; max-height: 0; opacity: 0; transform: translateY(-8px);
                    transition: max-height .45s ease, opacity .35s ease, transform .35s ease, margin .35s ease; }
    .nt-map-panel.is-open { max-height: 480px; opacity: 1; transform: translateY(0); margin-bottom: 1rem; }
    .nt-pin-pulse { position: absolute; width: 18px; height: 18px; border-radius: 9999px;
                    background: rgba(0,189,185,.35); transform: translate(-50%,-50%);
                    animation: nt-pulse 1.8s ease-out infinite; }
    @keyframes nt-pulse { 0% { box-shadow: 0 0 0 0 rgba(0,189,185,.55); } 100% { box-shadow: 0 0 0 26px rgba(0,189,185,0); } }
    @media (prefers-reduced-motion: reduce) { .nt-pin-pulse { animation: none; } .nt-map-panel { transition: none; } }
</style>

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

                <label class="mb-4 flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" id="demo-location" class="accent-brand-teal">
                    Gunakan lokasi simulasi (demo tanpa GPS/internet)
                </label>

                {{-- Peta lokasi simulasi: muncul saat checkbox dicentang --}}
                <div id="demo-map" class="nt-map-panel" aria-hidden="true">
                    <div class="overflow-hidden rounded-2xl border border-teal-200 bg-white shadow-sm">
                        <div class="relative">
                            <img src="{{ asset('images/peta-simulasi.png') }}" alt="Peta lokasi simulasi"
                                 class="block h-56 w-full object-cover">
                            {{-- Denyut di titik lokasi pada peta --}}
                            <span class="nt-pin-pulse" style="left: 43.7%; top: 47%;"></span>
                            <span class="absolute top-3 left-3 rounded-full bg-white/90 px-3 py-1 text-[11px] font-extrabold tracking-wide text-teal-700 shadow">
                                📍 LOKASI SIMULASI
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                            <div>
                                <p class="text-sm font-bold text-brand-navy">Kementerian Keuangan RI, Jakarta Pusat</p>
                                <p class="text-xs text-brand-muted">Koordinat: -6.1707, 106.8377</p>
                            </div>
                            <x-pill status="Aktif" />
                        </div>
                    </div>
                </div>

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
        const demo   = document.getElementById('demo-location');
        const map    = document.getElementById('demo-map');
        const status = document.getElementById('gps-status');
        const lat = document.getElementById('latitude'), lng = document.getElementById('longitude');
        const DEMO = { lat: -6.1707, lng: 106.8377 };   // sesuai titik pada gambar peta

        // Centang → peta muncul; hapus centang → peta tertutup
        demo.addEventListener('change', () => {
            const on = demo.checked;
            map.classList.toggle('is-open', on);
            map.setAttribute('aria-hidden', on ? 'false' : 'true');
            status.classList.remove('text-red-600', 'text-teal-600', 'text-brand-muted');
            status.classList.add(on ? 'text-teal-600' : 'text-brand-muted');
            status.textContent = on ? 'Lokasi simulasi aktif' : 'Lokasi belum diambil';
            lat.value = ''; lng.value = '';
        });

        form.addEventListener('submit', e => {
            if (lat.value) return;                         // lokasi sudah terisi → kirim
            e.preventDefault();
            if (demo.checked) {
                lat.value = DEMO.lat; lng.value = DEMO.lng; form.submit(); return;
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