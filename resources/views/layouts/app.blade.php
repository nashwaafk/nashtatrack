<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · NashTaTrack</title>
    <link rel="icon" type="image/png" href="{{ asset('images/NashTa_Logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* Notifikasi sukses (toast) di pojok kanan atas, hilang otomatis */
        .nt-toast { position: fixed; top: 86px; right: 24px; z-index: 60; display: flex; align-items: center; gap: .75rem; max-width: min(420px, calc(100vw - 32px));
                    overflow: hidden; border: 1px solid #b8ecea; border-radius: 14px; background: #fff; padding: .7rem .9rem; font-size: .875rem; font-weight: 700; color: #0f766e;
                    box-shadow: 0 16px 34px -16px rgba(37,70,109,.5); animation: nt-toast-in .35s ease both; transition: opacity .3s, transform .3s; }
        .nt-toast.is-hide { opacity: 0; transform: translateY(-8px); }
        .nt-toast button { color: #9fb0c6; font-size: 1.1rem; line-height: 1; font-weight: 900; }
        .nt-toast button:hover { color: #25466d; }
        .nt-toast i { position: absolute; left: 0; bottom: 0; height: 3px; width: 100%; background: #00bdb9; transform-origin: left; animation: nt-toast-timer 4.5s linear forwards; }
        @keyframes nt-toast-in { from { opacity: 0; transform: translateY(-10px); } }
        @keyframes nt-toast-timer { to { transform: scaleX(0); } }
        .nt-blink { animation: nt-blink 1s steps(2) infinite; }
        @keyframes nt-blink { 50% { opacity: .25; } }
        /* Baris filter (cari + pilihan + tombol): memenuhi lebar kotak & seimbang */
        .nt-filter { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .75rem; }
        .nt-filter > * { flex: 1 1 11rem; min-width: 0; }
        .nt-filter > input[type="search"] { flex: 2 1 16rem; }
        .nt-filter > .btn { flex: 0 0 7.5rem; justify-content: center; }
        @media (max-width: 767px) { .nt-filter > *, .nt-filter > .btn { flex: 1 1 100%; } }
        @media (prefers-reduced-motion: reduce) { .nt-toast, .nt-toast i, .nt-blink { animation: none; } }
    </style>
</head>
<body class="relative min-h-screen bg-gradient-to-br from-brand-soft via-[#e6f0fd] to-brand-sky bg-fixed">
{{-- Bubble latar --}}
<div class="pointer-events-none fixed inset-0 -z-0 overflow-hidden">
    <div class="absolute -left-40 top-1/3 h-[520px] w-[520px] rounded-full bg-white/30"></div>
    <div class="absolute -right-32 -bottom-40 h-[560px] w-[560px] rounded-full bg-white/25"></div>
    <div class="absolute right-1/4 -top-24 h-72 w-72 rounded-full bg-[#9dbff1]/25"></div>
</div>
@php
    $authUser = auth()->user();
        $menus = [
        'engineer' => [
            ['dashboard', 'My Workday', 'briefcase-business'],
            ['engineer.tasks.index', 'Tugas Saya', 'list-checks'],
            ['engineer.attendance.index', 'Absensi', 'map-pin'],
            ['engineer.corrections.index', 'Koreksi Presensi', 'calendar-clock'],
        ],
        'pm' => [
            ['dashboard', 'Project Overview', 'layout-dashboard'],
            ['pm.projects.index', 'Proyek', 'folder-kanban'],
            ['pm.clients.index', 'Klien', 'building-2'],
            ['pm.verification.index', 'Verifikasi Tugas', 'badge-check'],
            ['pm.reports.index', 'Rekap & Ekspor', 'file-down'],
        ],
        'owner' => [
            ['dashboard', 'Executive Dashboard', 'gauge'],
            ['owner.productivity.index', 'Produktivitas', 'chart-column'],
        ],
        'admin' => [
            ['dashboard', 'Admin Dashboard', 'layout-dashboard'],
            ['admin.users.index', 'Akun Karyawan', 'users'],
            ['admin.attendance.index', 'Kehadiran', 'calendar-check'],
            ['admin.corrections.index', 'Koreksi Presensi', 'clipboard-check'],
        ],
    ][$authUser->role];
@endphp

{{-- ===== Top bar ===== --}}
<header class="sticky top-0 z-30 border-b border-brand-line bg-white/95 backdrop-blur">
    <div class="flex h-1"><span class="w-1/2 bg-brand-orange"></span><span class="w-1/2 bg-brand-teal"></span></div>
    <div class="mx-auto flex max-w-[1440px] items-center justify-between gap-4 px-4 py-3 lg:px-7">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-white shadow-md shadow-sky-900/10 ring-1 ring-brand-line">
                <img src="{{ asset('images/NashTa_Logo.png') }}" alt="Logo NashTaTrack" class="h-7 w-auto">
            </span>
            <span class="leading-tight">
                <span class="block text-xl font-black tracking-tight"><span class="text-brand-orange">NashTa</span><span class="text-brand-teal">Track</span></span>
                <span class="hidden text-[9px] font-extrabold tracking-[0.18em] text-slate-400 sm:block">EMPLOYEE &amp; PROJECT MONITORING</span>
            </span>
        </a>
        <div class="flex items-center gap-3">
            <div class="hidden items-center gap-2 border-r border-brand-line pr-3 sm:flex">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-gradient-to-br from-brand-orange to-brand-teal text-xs font-black text-white">{{ $authUser->initials() }}</span>
                <span class="leading-tight">
                    <span class="block text-sm font-bold text-brand-navy">{{ $authUser->name }}</span>
                    <span class="block text-xs text-brand-muted">{{ $authUser->roleLabel() }}</span>
                </span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-sm border border-orange-200 bg-orange-50 text-orange-600">↪ Keluar</button>
            </form>
        </div>
    </div>
</header>

<div class="relative mx-auto grid max-w-[1440px] lg:grid-cols-[240px_1fr]">
    {{-- ===== Sidebar (desktop) / bottom nav (mobile) ===== --}}
    <aside class="fixed inset-x-0 bottom-0 z-20 border-t border-brand-line bg-white/95 p-1.5 backdrop-blur lg:sticky lg:top-[72px] lg:h-[calc(100vh-72px)] lg:border-t-0 lg:border-r lg:bg-white/60 lg:backdrop-blur lg:p-5">
        <div class="mb-5 hidden rounded-2xl border border-brand-line bg-white p-4 lg:block">
            <p class="eyebrow">Ruang kerja aktif</p>
            <p class="mt-1 font-bold text-brand-navy">{{ $authUser->roleLabel() }}</p>
            <p class="text-xs text-brand-muted">{{ $authUser->department }}</p>
        </div>
        <nav class="grid gap-1 lg:block lg:space-y-1" style="grid-template-columns: repeat({{ count($menus) }}, minmax(0, 1fr))">
            @foreach ($menus as [$route, $label, $icon])
                @php $active = request()->routeIs($route) || ($route !== 'dashboard' && request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.').'.*')); @endphp
                <a href="{{ route($route) }}" @class(['nav-link flex-col gap-0.5 px-1 py-1.5 text-center text-[10px] lg:flex-row lg:gap-3 lg:px-3 lg:py-2.5 lg:text-left lg:text-sm', 'active' => $active])>
                    <x-icon :name="$icon" class="h-5 w-5 shrink-0" />{{ $label }}
                </a>
            @endforeach
        </nav>
    </aside>

    {{-- ===== Konten ===== --}}
    <main class="min-w-0 px-4 pt-6 pb-28 lg:px-8 lg:pb-12">
        @if (session('success'))
            <div class="nt-toast" role="status" data-toast>
                <span>✓ {{ session('success') }}</span>
                <button type="button" aria-label="Tutup notifikasi" data-toast-close>×</button>
                <i></i>
            </div>
        @endif
        
                {{-- Notifikasi Engineer: absensi dihapus Admin → absen ulang --}}
        @if ($authUser->role === 'engineer')
            @foreach ($authUser->unreadNotifications->where('type', \App\Notifications\AttendanceDeleted::class) as $notice)
                @php $isToday = $notice->data['date'] === today()->toDateString(); @endphp
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm" style="color: #78350f">
                    <p>
                        <b>⚠ Absensi {{ tgl($notice->data['date']) }} dihapus oleh Admin/HR.</b>
                        Alasan: {{ $notice->data['reason'] }}.
                        {{ $isToday ? 'Silakan lakukan absen ulang.' : 'Silakan ajukan koreksi presensi untuk tanggal tersebut.' }}
                    </p>
                    <form method="POST" action="{{ route('engineer.notifications.read', $notice->id) }}">
                        @csrf
                        <button class="btn btn-primary btn-sm">{{ $isToday ? 'Absen ulang →' : 'Ajukan koreksi →' }}</button>
                    </form>
                </div>
            @endforeach
        @endif
        
        @if (session('error'))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">⚠ {{ session('error') }}</div>
        @endif
        @if ($errors->any() && ! isset($inlineErrors))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <p class="font-bold">Periksa kembali isian Anda:</p>
                <ul class="ml-5 list-disc">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script>
{
    // 1) Toast sukses: hilang sendiri setelah 4,5 detik atau saat × diklik
    const toast = document.querySelector('[data-toast]');
    if (toast) {
        const hide = () => { toast.classList.add('is-hide'); setTimeout(() => toast.remove(), 300); };
        toast.querySelector('[data-toast-close]').addEventListener('click', hide);
        setTimeout(hide, 4500);
    }

    // 2) Jam & tanggal real time (elemen data-live-clock / data-live-date), mengikuti jam server
    const offset = {{ now()->getTimestampMs() }} - Date.now();
    const tz = '{{ config('app.timezone') }}';
    const fTime = new Intl.DateTimeFormat('id-ID', { timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
    const fDate = new Intl.DateTimeFormat('id-ID', { timeZone: tz, weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
    const clocks = document.querySelectorAll('[data-live-clock]');
    const dates = document.querySelectorAll('[data-live-date]');
    if (clocks.length || dates.length) {
        const tick = () => {
            const now = new Date(Date.now() + offset);
            clocks.forEach(el => el.textContent = fTime.format(now).replace(/\./g, ':'));
            dates.forEach(el => el.textContent = fDate.format(now));
        };
        tick();
        setInterval(tick, 1000);
    }

    // 3) Angka di kartu naik dari 0 saat halaman dibuka (hanya angka bulat / persen)
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('[data-count]').forEach(el => {
            const m = el.textContent.trim().match(/^(\d+)(%?)$/);
            if (!m || +m[1] === 0) return;
            const target = +m[1], suffix = m[2], start = performance.now(), dur = 700;
            const step = t => {
                const k = Math.min(1, (t - start) / dur);
                el.textContent = Math.round(target * (1 - Math.pow(1 - k, 3))) + suffix;
                if (k < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        });
    }
}
</script>
@stack('scripts')
</body>
</html>
