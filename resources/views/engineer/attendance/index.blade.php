@extends('layouts.app')
@section('title', 'Absensi')

@section('content')
<x-page-header title="Absensi" subtitle="Check-in dan check-out dengan lokasi GPS yang tercatat di Google Maps." />

<style>
    .nt-map { position: relative; overflow: hidden; border-radius: 1rem; border: 1px solid #b8ecea; background: #e3f9f8; }
    .nt-map iframe { display: block; width: 100%; height: 280px; border: 0; }
    .nt-tab { border-radius: 9999px; padding: .35rem .9rem; font-size: .8rem; font-weight: 800; color: #25466d; background: #eef3fb; }
    .nt-tab.is-active { background: #00bdb9; color: #fff; }
    .nt-clock { display: inline-flex; align-items: center; gap: .45rem; border-radius: 9999px; padding: .3rem .8rem; background: #25466d; color: #fff; font-weight: 800; font-size: .95rem; font-variant-numeric: tabular-nums; letter-spacing: .02em; }
    .nt-clock i { width: .5rem; height: .5rem; border-radius: 9999px; background: #00bdb9; animation: nt-blink 1s steps(2) infinite; }
    @keyframes nt-blink { 50% { opacity: .25; } }
    .nt-spin { width: 1em; height: 1em; border-radius: 9999px; border: 2.5px solid rgba(255,255,255,.45); border-top-color: #fff; animation: nt-spin .7s linear infinite; }
    @keyframes nt-spin { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) { .nt-spin, .nt-clock i { animation: none; } }
</style>

<div class="grid gap-5 xl:grid-cols-2">
    {{-- ================= KIRI: absensi hari ini ================= --}}
    <div class="card min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="card-title">Absensi hari ini</h2>
                {{-- Jam real time (mengikuti jam server WIB, berdetak tiap detik) --}}
                <span class="nt-clock" title="Waktu sekarang (WIB)"><i></i><span id="live-clock">{{ now()->format('H:i:s') }}</span></span>
            </div>
            <span id="gps-status" class="text-xs font-bold text-brand-muted">
                {{ $today?->check_out ? 'Selesai' : ($today?->check_in ? 'Sudah check-in' : 'Belum check-in') }}
            </span>
        </div>
        <p id="live-date" class="mt-1 text-sm font-semibold text-brand-muted">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>

        <p class="mt-3 text-2xl font-black text-brand-navy">
            @if (! $today?->check_in) Belum check-in
            @elseif (! $today->check_out) Check-in {{ \App\Models\Attendance::hm($today->check_in) }}
            @else {{ \App\Models\Attendance::hm($today->check_in) }} – {{ \App\Models\Attendance::hm($today->check_out) }}
            @endif
        </p>
        @error('latitude') <p class="error">{{ $message }}</p> @enderror

        {{-- Peta lokasi yang sudah tercatat (Google Maps) --}}
        @if ($today?->check_in)
            @php $hasOut = $today->check_out && $today->hasPoint('out'); @endphp
            <div class="mt-4">
                @if ($hasOut)
                    <div class="mb-2 flex gap-2">
                        <button type="button" class="nt-tab" data-map="in">Lokasi check-in</button>
                        <button type="button" class="nt-tab is-active" data-map="out">Lokasi check-out</button>
                    </div>
                @endif

                @foreach (['in' => 'Check-in', 'out' => 'Check-out'] as $type => $label)
                    @continue($type === 'out' && ! $hasOut)
                    <div class="map-pane" data-pane="{{ $type }}" @if ($hasOut && $type === 'in') hidden @endif>
                        @if ($today->hasPoint($type))
                            <div class="nt-map">
                                <iframe src="{{ $today->embedUrl($type) }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                                        title="Peta lokasi {{ strtolower($label) }}"></iframe>
                            </div>
                        @endif
                        <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold uppercase tracking-wider text-brand-muted">
                                    {{ $label }} · {{ \App\Models\Attendance::hm($type === 'in' ? $today->check_in : $today->check_out) }}
                                    @if ($today->{$type.'_accuracy'}) · akurasi ±{{ $today->{$type.'_accuracy'} }} m @endif
                                </p>
                                <p class="mt-1 text-sm font-semibold text-brand-navy">{{ $today->placeLabel($type) }}</p>
                            </div>
                            @if ($today->mapsUrl($type))
                                <a href="{{ $today->mapsUrl($type) }}" target="_blank" rel="noopener" class="btn btn-soft btn-sm shrink-0">Buka di Google Maps ↗</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Form check-in / check-out: lokasi diambil otomatis saat tombol diklik --}}
        @if (! $today?->check_out)
            @php $isIn = ! $today?->check_in; @endphp
            <form method="POST" id="att-form" class="mt-5"
                  action="{{ $isIn ? route('engineer.attendance.check-in') : route('engineer.attendance.check-out') }}">
                @csrf
                <input type="hidden" name="latitude" id="latitude">
                <input type="hidden" name="longitude" id="longitude">
                <input type="hidden" name="accuracy" id="accuracy">
                <input type="hidden" name="address" id="address">

                <button id="att-submit" class="btn {{ $isIn ? 'btn-primary' : 'btn-teal' }} inline-flex items-center gap-2">
                    <span id="att-label">{{ $isIn ? 'Check-in & rekam lokasi' : 'Check-out & rekam lokasi' }}</span>
                </button>
            </form>
        @endif

        <p class="mt-5 rounded-xl bg-teal-50 p-4 text-xs text-teal-800">
            <b>Privasi:</b> lokasi hanya diambil sekali saat tombol check-in/check-out diklik, bukan dilacak terus-menerus.
            Laptop tanpa GPS memakai perkiraan dari jaringan WiFi, jadi akurasinya bisa ratusan meter.
        </p>
    </div>

    {{-- ================= KANAN: riwayat ================= --}}
    <div class="card min-w-0">
        <h2 class="card-title mb-3">Riwayat 10 hari terakhir</h2>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Lokasi check-in</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($history as $a)
                    <tr>
                        <td class="whitespace-nowrap">{{ tgl($a->date) }}</td>
                        <td>{{ \App\Models\Attendance::hm($a->check_in) }}</td>
                        <td>{{ \App\Models\Attendance::hm($a->check_out) }}</td>
                        <td class="min-w-[12rem] whitespace-normal">
                            @if ($a->mapsUrl('in'))
                                <a href="{{ $a->mapsUrl('in') }}" target="_blank" rel="noopener"
                                   class="font-semibold text-brand-navy hover:text-brand-teal hover:underline" title="{{ $a->placeLabel('in') }}">{{ $a->shortPlace('in') }}</a>
                            @else
                                <span class="font-semibold text-brand-navy">{{ $a->shortPlace('in') }}</span>
                            @endif
                        </td>
                        <td><x-pill :status="$a->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center">Belum ada riwayat.</td></tr>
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
{
    // Jam & tanggal real time — dimulai dari jam server agar sama dengan jam yang tercatat saat absen
    const offset = {{ now()->getTimestampMs() }} - Date.now();
    const clock = document.getElementById('live-clock');
    const dateEl = document.getElementById('live-date');
    const tz = '{{ config('app.timezone') }}';
    const fmtTime = new Intl.DateTimeFormat('id-ID', { timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
    const fmtDate = new Intl.DateTimeFormat('id-ID', { timeZone: tz, weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
    const tick = () => {
        const now = new Date(Date.now() + offset);
        clock.textContent = fmtTime.format(now).replace(/\./g, ':');
        dateEl.textContent = fmtDate.format(now);
    };
    tick();
    setInterval(tick, 1000);

    // Tab peta check-in / check-out
    document.querySelectorAll('[data-map]').forEach(btn => btn.addEventListener('click', () => {
        document.querySelectorAll('[data-map]').forEach(b => b.classList.toggle('is-active', b === btn));
        document.querySelectorAll('.map-pane').forEach(p => p.hidden = p.dataset.pane !== btn.dataset.map);
    }));

    const form = document.getElementById('att-form');
    if (form) {
        const status = document.getElementById('gps-status');
        const btn = document.getElementById('att-submit');
        const label = document.getElementById('att-label');
        const original = label.textContent;
        const set = (id, v) => document.getElementById(id).value = v ?? '';

        const busy = (text) => { btn.disabled = true; label.textContent = text; btn.querySelector('.nt-spin') || btn.insertAdjacentHTML('afterbegin', '<span class="nt-spin"></span>'); };
        const fail = (text) => {
            btn.disabled = false; label.textContent = original; btn.querySelector('.nt-spin')?.remove();
            status.textContent = text; status.classList.add('text-red-600');
        };

        // Koordinat → alamat (OpenStreetMap Nominatim, gratis, tanpa API key)
        async function findAddress(lat, lng) {
            try {
                const ctrl = new AbortController();
                const timer = setTimeout(() => ctrl.abort(), 6000);
                const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&accept-language=id&lat=${lat}&lon=${lng}`;
                const res = await fetch(url, { signal: ctrl.signal });
                clearTimeout(timer);
                const data = await res.json();
                return data.display_name || '';
            } catch (e) {
                return '';   // tanpa internet → server menyimpan koordinat saja
            }
        }

        async function submitWith(pos) {
            set('latitude', pos.latitude.toFixed(7));
            set('longitude', pos.longitude.toFixed(7));
            set('accuracy', Math.round(pos.accuracy || 0));
            busy('Mencari alamat…');
            status.textContent = 'Lokasi ditemukan (±' + Math.round(pos.accuracy || 0) + ' m)';
            set('address', await findAddress(pos.latitude, pos.longitude));
            label.textContent = 'Menyimpan…';
            form.submit();
        }

        form.addEventListener('submit', e => {
            e.preventDefault();
            status.classList.remove('text-red-600');

            if (!navigator.geolocation) {
                fail('Browser tidak mendukung GPS. Gunakan Chrome/Edge versi terbaru.');
                return;
            }

            busy('Mengambil lokasi…');
            status.textContent = 'Meminta izin lokasi…';
            navigator.geolocation.getCurrentPosition(
                p => submitWith(p.coords),
                err => fail(err.code === 1
                    ? 'Izin lokasi ditolak. Klik ikon gembok di address bar → izinkan Lokasi.'
                    : 'Lokasi tidak bisa diambil. Pastikan lokasi perangkat aktif, lalu coba lagi.'),
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        });
    }
}
</script>
@endpush