@extends('layouts.app')
@section('title', 'Absensi')

@section('content')
<x-page-header title="Absensi" subtitle="Check-in dan check-out dengan lokasi GPS yang tercatat di Google Maps.">
    {{-- Jam real time di pojok kanan atas (mengikuti jam server WIB, berdetak tiap detik) --}}
    <x-slot:actions class="md:self-start">
        <span class="nt-clock" title="Waktu sekarang (WIB)"><i></i><span id="live-clock">{{ now()->format('H:i:s') }}</span> WIB</span>
    </x-slot:actions>
</x-page-header>

<style>
    .nt-map { position: relative; overflow: hidden; border-radius: 1rem; border: 1px solid #b8ecea; background: #e3f9f8; }
    .nt-map iframe { display: block; width: 100%; height: 300px; border: 0; }
    .nt-map-btn { position: absolute; right: .75rem; top: .75rem; display: inline-flex; align-items: center; gap: .35rem; border-radius: 9999px; padding: .45rem .85rem; background: #fff; color: #25466d; font-size: .8rem; font-weight: 800; box-shadow: 0 6px 18px -6px rgba(37,70,109,.35); }
    .nt-map-btn:hover { color: #00908d; }
    .nt-tab { border-radius: 9999px; padding: .35rem .9rem; font-size: .8rem; font-weight: 800; color: #25466d; background: #eef3fb; }
    .nt-tab.is-active { background: #00bdb9; color: #fff; }
    .nt-clock { display: inline-flex; align-items: center; gap: .35rem; border-radius: 9999px; padding: .22rem .65rem; background: #25466d; color: #fff; font-weight: 700; font-size: .78rem; font-variant-numeric: tabular-nums; letter-spacing: .02em; }
    .nt-clock i { width: .4rem; height: .4rem; border-radius: 9999px; background: #00bdb9; animation: nt-blink 1s steps(2) infinite; }
    @keyframes nt-blink { 50% { opacity: .25; } }
    .nt-step { display: flex; align-items: center; gap: .6rem; }
    .nt-step b { display: grid; place-items: center; width: 1.6rem; height: 1.6rem; border-radius: 9999px; border: 2px solid #dce7f5; background: #fff; color: #fff; font-size: .75rem; }
    .nt-step.is-done b { border-color: #00bdb9; background: #00bdb9; }
    .nt-step small { display: block; font-size: .72rem; font-weight: 700; color: #71839c; text-transform: uppercase; letter-spacing: .06em; }
    .nt-step span { font-size: 1.35rem; font-weight: 900; color: #25466d; font-variant-numeric: tabular-nums; }
    .nt-step:not(.is-done) span { color: #b4c2d4; }
    .nt-step-line { flex: 1; height: 2px; min-width: 2rem; background: #dce7f5; border-radius: 2px; }
    .nt-step-line.is-done { background: #00bdb9; }
    .nt-reset { display: inline-flex; align-items: center; gap: .35rem; font-size: .78rem; font-weight: 700; color: #71839c; }
    .nt-reset:hover { color: #ff7023; }
    .nt-reset svg { width: .95rem; height: .95rem; transition: transform .45s ease; }
    .nt-reset:hover svg { transform: rotate(-180deg); }
    .nt-spin { width: 1em; height: 1em; border-radius: 9999px; border: 2.5px solid rgba(255,255,255,.45); border-top-color: #fff; animation: nt-spin .7s linear infinite; }
    @keyframes nt-spin { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) { .nt-spin, .nt-clock i { animation: none; } .nt-reset svg { transition: none; } }
</style>

<div class="grid gap-5 xl:grid-cols-2">
    {{-- ================= KIRI: absensi hari ini ================= --}}
    @php
        $state = $today?->check_out ? 'done' : ($today?->check_in ? 'in' : 'none');
        $pill = [
            'none' => ['Belum check-in', 'bg-slate-100 text-slate-600'],
            'in'   => ['Sudah check-in', 'bg-teal-50 text-teal-700'],
            'done' => ['Selesai', 'bg-emerald-50 text-emerald-700'],
        ][$state];
        $hasOut = $today?->check_out && $today->hasPoint('out');
    @endphp
    <div class="card min-w-0">
        {{-- 1. Status (kiri) & tanggal real time (kanan) --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-extrabold {{ $pill[1] }}">
                <span class="h-2 w-2 rounded-full bg-current"></span>{{ $pill[0] }}
            </span>
            <p id="live-date" class="text-sm font-semibold text-brand-muted">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
        </div>

        {{-- 2. Progres dua langkah: Masuk → Pulang --}}
        <div class="mt-5 flex items-center gap-3">
            <div class="nt-step {{ $today?->check_in ? 'is-done' : '' }}">
                <b>✓</b>
                <div><small>Masuk</small><span>{{ \App\Models\Attendance::hm($today?->check_in) }}</span></div>
            </div>
            <div class="nt-step-line {{ $today?->check_out ? 'is-done' : '' }}"></div>
            <div class="nt-step {{ $today?->check_out ? 'is-done' : '' }}">
                <b>✓</b>
                <div><small>Pulang</small><span>{{ \App\Models\Attendance::hm($today?->check_out) }}</span></div>
            </div>
        </div>

        {{-- Lembur hari ini (jika ada) --}}
        @if ($overtimeToday)
            <a href="{{ route('engineer.overtimes.show', $overtimeToday) }}"
               class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-800">
                @if ($overtimeToday->status === 'Selesai')
                    <span>⧗ Lembur {{ $overtimeToday->timeRange() }} terealisasi <b>{{ durasi($overtimeToday->actual_hours) }}</b></span>
                @else
                    <span>⧗ Lembur disetujui <b>{{ $overtimeToday->timeRange() }}</b> — check-out <b>setelah</b> lembur selesai agar jamnya terhitung.</span>
                @endif
                <span class="font-extrabold">Detail →</span>
            </a>
        @endif
        @error('latitude') <p class="error mt-3">{{ $message }}</p> @enderror

        {{-- 3. Peta Google Maps + alamat --}}
        @if ($today?->check_in)
            <div class="mt-5">
                @if ($hasOut)
                    <div class="mb-2 flex gap-2">
                        <button type="button" class="nt-tab" data-map="in">Lokasi masuk</button>
                        <button type="button" class="nt-tab is-active" data-map="out">Lokasi pulang</button>
                    </div>
                @endif

                @foreach (['in', 'out'] as $type)
                    @continue($type === 'out' && ! $hasOut)
                    <div class="map-pane" data-pane="{{ $type }}" @if ($hasOut && $type === 'in') hidden @endif>
                        @if ($today->hasPoint($type))
                            <div class="nt-map">
                                <iframe src="{{ $today->embedUrl($type) }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                                        title="Peta lokasi {{ $type === 'in' ? 'masuk' : 'pulang' }}"></iframe>
                                <a href="{{ $today->mapsUrl($type) }}" target="_blank" rel="noopener" class="nt-map-btn">Buka di Maps ↗</a>
                            </div>
                        @endif
                        <p class="mt-3 flex items-start gap-2 text-sm">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-brand-teal" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/>
                            </svg>
                            <span class="min-w-0">
                                <span class="font-semibold {{ $today->hasAddress($type) ? 'text-brand-navy' : 'text-brand-muted' }}">{{ $today->placeLabel($type) }}</span>
                                @if ($today->{$type.'_accuracy'})
                                    <span class="text-brand-muted"> · ±{{ $today->{$type.'_accuracy'} }} m</span>
                                @endif
                            </span>
                        </p>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- 4. Tombol utama selebar kartu --}}
        @if (! $today?->check_out)
            @php $isIn = ! $today?->check_in; @endphp
            <form method="POST" id="att-form" class="mt-5"
                  action="{{ $isIn ? route('engineer.attendance.check-in') : route('engineer.attendance.check-out') }}">
                @csrf
                <input type="hidden" name="latitude" id="latitude">
                <input type="hidden" name="longitude" id="longitude">
                <input type="hidden" name="accuracy" id="accuracy">
                <input type="hidden" name="address" id="address">

                <button id="att-submit" class="btn {{ $isIn ? 'btn-primary' : 'btn-teal' }} flex w-full items-center justify-center gap-2 py-3 text-base">
                    <span id="att-label">{{ $isIn ? 'Check-in & rekam lokasi' : 'Check-out & rekam lokasi' }}</span>
                </button>
            </form>
        @endif

        {{-- 5. Keterangan singkat (kiri) & reset demo (kanan) --}}
        <div class="mt-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <p id="gps-msg" class="text-xs text-brand-muted">
                {{ $state === 'done' ? 'Absensi hari ini sudah lengkap.' : 'Lokasi diambil sekali saat tombol diklik.' }}
            </p>
            @if ($today?->check_in)
                <form method="POST" action="{{ route('engineer.attendance.reset') }}" class="m-0"
                      onsubmit="return confirm('Reset absensi hari ini?\n\nJam masuk, jam pulang, dan lokasi hari ini akan dihapus, lalu Anda bisa absen ulang.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="nt-reset" title="Hapus absensi hari ini untuk uji coba">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>
                        </svg>
                        Reset (demo)
                    </button>
                </form>
            @endif
        </div>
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
        const status = document.getElementById('gps-msg');
        const btn = document.getElementById('att-submit');
        const label = document.getElementById('att-label');
        const original = label.textContent;
        const set = (id, v) => document.getElementById(id).value = v ?? '';

        const busy = (text) => { btn.disabled = true; label.textContent = text; btn.querySelector('.nt-spin') || btn.insertAdjacentHTML('afterbegin', '<span class="nt-spin"></span>'); };
        const fail = (text) => {
            btn.disabled = false; label.textContent = original; btn.querySelector('.nt-spin')?.remove();
            status.textContent = text; status.classList.add('text-red-600');
        };

        // Koordinat → alamat (OpenStreetMap Nominatim, gratis, tanpa API key). Dicoba 2x, maks. 10 detik per percobaan.
        async function findAddress(lat, lng) {
            const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&accept-language=id&lat=${lat}&lon=${lng}`;
            for (let attempt = 1; attempt <= 2; attempt++) {
                try {
                    const ctrl = new AbortController();
                    const timer = setTimeout(() => ctrl.abort(), 10000);
                    const res = await fetch(url, { signal: ctrl.signal });
                    clearTimeout(timer);
                    const data = await res.json();
                    if (data.display_name) return data.display_name;
                } catch (e) { /* coba sekali lagi */ }
                status.textContent = 'Mencari alamat… (percobaan ' + (attempt + 1) + ')';
            }
            return '';   // gagal → server menyimpan koordinat saja
        }

        async function submitWith(pos) {
            set('latitude', pos.latitude.toFixed(7));
            set('longitude', pos.longitude.toFixed(7));
            set('accuracy', Math.round(pos.accuracy || 0));
            busy('Mencari alamat…');
            status.textContent = 'Lokasi ditemukan (±' + Math.round(pos.accuracy || 0) + ' m). Mencari alamat…';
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
