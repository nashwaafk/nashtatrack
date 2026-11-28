<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · NashTaTrack</title>
    <link rel="icon" type="image/png" href="{{ asset('images/NashTa_Logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Bubble beranimasi + kolom kaca + animasi masuk + kotak form (CSS biasa, tidak perlu npm run build) --}}
    <style>
        .nt-bubble {
            position: absolute; border-radius: 9999px; pointer-events: none;
            background: radial-gradient(circle at 30% 28%, rgba(255,255,255,.95) 0%, rgba(255,255,255,.55) 38%, rgba(255,255,255,.12) 72%);
            border: 1.5px solid rgba(255,255,255,.85);
            box-shadow: 0 24px 60px -12px rgba(37,70,109,.28), inset 0 -10px 30px rgba(157,191,241,.45), inset 0 8px 18px rgba(255,255,255,.7);
            animation: nt-float var(--dur, 14s) ease-in-out var(--delay, 0s) infinite alternate;
        }
        .nt-bubble.is-blue   { background: radial-gradient(circle at 30% 28%, rgba(255,255,255,.75), rgba(157,191,241,.75) 55%, rgba(120,163,230,.55)); }
        .nt-bubble.is-orange { background: radial-gradient(circle at 30% 28%, #fff3ea, rgba(255,112,35,.75) 60%, rgba(255,112,35,.9)); border-color: rgba(255,255,255,.9); box-shadow: 0 16px 36px -8px rgba(255,112,35,.45), inset 0 6px 12px rgba(255,255,255,.6); }
        .nt-bubble.is-teal   { background: radial-gradient(circle at 30% 28%, #e8fffd, rgba(0,189,185,.7) 60%, rgba(0,189,185,.9)); border-color: rgba(255,255,255,.9); box-shadow: 0 16px 36px -8px rgba(0,189,185,.45), inset 0 6px 12px rgba(255,255,255,.6); }
        .nt-bubble.is-rise   { animation: nt-rise var(--dur, 18s) linear var(--delay, 0s) infinite; }

        @keyframes nt-float {
            0%   { transform: translate(0, 0) scale(1); }
            50%  { transform: translate(var(--dx, 18px), var(--dy, -26px)) scale(1.04); }
            100% { transform: translate(calc(var(--dx, 18px) * -0.6), calc(var(--dy, -26px) * 0.5)) scale(.98); }
        }
        @keyframes nt-rise {
            0%   { transform: translate(0, 0) scale(.8); opacity: 0; }
            10%  { opacity: 1; }
            50%  { transform: translate(var(--dx, 20px), -55vh) scale(1); }
            90%  { opacity: 1; }
            100% { transform: translate(calc(var(--dx, 20px) * -1), -115vh) scale(.9); opacity: 0; }
        }

        /* Kolom input & pilihan peran bergaya kaca */
        .nt-glass {
            background: rgba(255,255,255,.62);
            border: 1.5px solid rgba(255,255,255,.9);
            box-shadow: 0 8px 24px -10px rgba(37,70,109,.25);
            backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
        }
        .nt-glass:focus { outline: none; background: rgba(255,255,255,.85); border-color: #00bdb9; box-shadow: 0 0 0 4px rgba(0,189,185,.15); }

        /* ================= KOTAK FORM LOGIN (kaca) ================= */
        .nt-card {
            position: relative;
            border-radius: 2rem;
            padding: clamp(1rem, 3.2vh, 2.5rem) clamp(1.25rem, 2.6vw, 2.5rem);
            background: linear-gradient(145deg, rgba(255,255,255,.58), rgba(255,255,255,.30));
            border: 1.5px solid rgba(255,255,255,.95);
            box-shadow: 0 30px 70px -22px rgba(37,70,109,.38), inset 0 1px 0 rgba(255,255,255,.9);
            backdrop-filter: blur(18px) saturate(140%);
            -webkit-backdrop-filter: blur(18px) saturate(140%);
            animation: nt-card .9s cubic-bezier(.2,.8,.2,1) both;
        }
        /* Garis aksen oranye → teal di tepi atas kotak */
        .nt-card::before {
            content: ""; position: absolute; top: -1.5px; left: 12%; right: 12%; height: 4px;
            border-radius: 9999px; background: linear-gradient(90deg, #ff7023, #00bdb9);
        }
        /* Input & pilihan peran di dalam kotak dibuat lebih pekat agar kontras */
        .nt-card .nt-glass { background: rgba(255,255,255,.78); border-color: rgba(157,191,241,.55); box-shadow: 0 6px 18px -10px rgba(37,70,109,.25); }
        .nt-card .nt-glass:focus { background: #fff; border-color: #00bdb9; }
        @keyframes nt-card {
            from { opacity: 0; transform: translateY(28px) scale(.97); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* ================= TOMBOL MATA (lihat / sembunyikan kata sandi) ================= */
        .nt-eye {
            position: absolute; top: 50%; right: .6rem; transform: translateY(-50%);
            display: grid; place-items: center; width: 2.4rem; height: 2.4rem;
            border-radius: .75rem; color: #71839c; background: transparent;
            transition: color .2s, background .2s;
        }
        .nt-eye:hover { color: #00bdb9; background: rgba(0,189,185,.10); }
        .nt-eye:focus-visible { outline: none; box-shadow: 0 0 0 3px rgba(0,189,185,.25); }
        .nt-eye svg { width: 1.25rem; height: 1.25rem; }
        .nt-eye .is-hidden { display: none; }
        /* Sembunyikan tombol mata bawaan browser (Edge) agar hanya ada 1 mata */
        #password::-ms-reveal,
        #password::-ms-clear { display: none; }

        /* ================= ANIMASI SAAT HALAMAN DIBUKA / DI-REFRESH ================= */
        .nt-bubbles-in { animation: nt-bubbles-in 1.4s ease-out both; }
        @keyframes nt-bubbles-in {
            from { opacity: 0; transform: scale(.92); }
            to   { opacity: 1; transform: scale(1); }
        }

        .nt-reveal { opacity: 0; animation: nt-reveal .8s cubic-bezier(.2,.8,.2,1) var(--d, 0s) both; }
        @keyframes nt-reveal {
            from { opacity: 0; transform: translateY(22px); filter: blur(6px); }
            to   { opacity: 1; transform: translateY(0);    filter: blur(0); }
        }

        .nt-pop { opacity: 0; animation: nt-pop .9s cubic-bezier(.34,1.56,.64,1) var(--d, 0s) both; }
        @keyframes nt-pop {
            0%   { opacity: 0; transform: scale(.4) rotate(-12deg); }
            100% { opacity: 1; transform: scale(1) rotate(0); }
        }

        .nt-grow { transform-origin: left; animation: nt-grow 1s cubic-bezier(.2,.8,.2,1) var(--d, 0s) both; }
        @keyframes nt-grow { from { transform: scaleX(0); } to { transform: scaleX(1); } }

        /* ================= ANIMASI TOMBOL SAAT LOGIN DIPROSES ================= */
        .nt-spinner {
            width: 1.1em; height: 1.1em; border-radius: 9999px;
            border: 2.5px solid rgba(255,255,255,.45); border-top-color: #fff;
            animation: nt-spin .7s linear infinite;
        }
        @keyframes nt-spin { to { transform: rotate(360deg); } }

        /* Hormati pengguna yang mematikan animasi di sistem operasinya */
        @media (prefers-reduced-motion: reduce) {
            .nt-bubble, .nt-bubbles-in, .nt-reveal, .nt-pop, .nt-grow, .nt-card { animation: none !important; opacity: 1 !important; transform: none !important; filter: none !important; }
        }
    </style>
</head>
<body class="relative min-h-screen overflow-x-hidden bg-gradient-to-br from-brand-soft via-[#d8e8fc] to-brand-sky lg:h-screen lg:overflow-hidden">
@php
    $roles = [
        'engineer' => 'Engineer',
        'pm' => 'Project Manager',
        'owner' => 'Owner / Management',
        'admin' => 'Admin / HR',
    ];
    $selectedRole = old('role', 'engineer');
@endphp

{{-- ===== Bubble beranimasi (di seluruh layar, di belakang konten) ===== --}}
<div class="nt-bubbles-in pointer-events-none fixed inset-0 z-0 overflow-hidden">
    
    {{-- sedang & kecil --}}
    <div class="nt-bubble is-blue" style="left:47%; top:30vh; width:9vh; height:9vh; --dur:11s; --dx:18px; --dy:-24px; --delay:-2s;"></div>
    <div class="nt-bubble is-orange" style="left:38%; bottom:9vh; width:7vh; height:7vh; --dur:9s; --dx:-16px; --dy:-20px;"></div>
    <div class="nt-bubble is-orange" style="top:20%; bottom:8vh; width:7vh; height:7vh; --dur:9s; --dx:-5px; --dy:-7px;"></div>
    <div class="nt-bubble is-teal" style="left:20%; top:14vh; width:4vh; height:4vh; --dur:8s; --dx:12px; --dy:16px; --delay:-4s;"></div>
    <div class="nt-bubble is-teal" style="right:6%; top:46vh; width:5vh; height:5vh; --dur:10s; --dx:-14px; --dy:-18px; --delay:-1s;"></div>
    <div class="nt-bubble is-orange" style="right:42%; top:10vh; width:2.6vh; height:2.6vh; --dur:9s; --dx:10px; --dy:14px; --delay:-6s;"></div>
    {{-- naik perlahan --}}
    <div class="nt-bubble is-rise" style="left:10%; bottom:-6vh; width:4vh; height:4vh; --dur:17s; --dx:24px;"></div>
    <div class="nt-bubble is-rise is-teal" style="left:36%; bottom:-6vh; width:2.6vh; height:2.6vh; --dur:21s; --dx:-30px; --delay:-7s;"></div>
    <div class="nt-bubble is-rise is-orange" style="left:52%; bottom:-6vh; width:2.2vh; height:2.2vh; --dur:19s; --dx:18px; --delay:-12s;"></div>
    <div class="nt-bubble is-rise" style="right:8%; bottom:-6vh; width:5vh; height:5vh; --dur:24s; --dx:-20px; --delay:-15s;"></div>
</div>

{{-- ===== Konten ===== --}}
<main class="relative z-10 mx-auto grid min-h-screen max-w-[1500px] items-center gap-10 px-6 py-10 sm:px-12 lg:h-screen lg:grid-cols-[1.1fr_.9fr] lg:gap-[5vw] lg:px-[clamp(2.5rem,6vw,7rem)] lg:py-[clamp(1.5rem,6vh,4rem)]">

    {{-- ---------- KIRI: identitas ---------- --}}
    <section class="hidden h-full flex-col justify-between lg:flex">
        <p class="nt-reveal flex w-fit items-center gap-2.5 whitespace-nowrap rounded-full border-[1.5px] border-brand-teal bg-white/60 px-[clamp(.9rem,2vh,1.25rem)] py-[clamp(.4rem,1.2vh,.65rem)] text-[clamp(9px,1.5vh,11px)] font-black tracking-[0.2em] text-brand-navy shadow-sm backdrop-blur-md" style="--d:.1s">
            NASHTA GROUP DIGITAL WORKSPACE
        </p>

        <div>
            <p class="nt-reveal text-[clamp(9px,1.6vh,12px)] font-black tracking-[0.22em] text-brand-teal" style="--d:.25s">EMPLOYEE &amp; PROJECT MONITORING SYSTEM</p>
            <h1 class="nt-reveal mt-[2.2vh] whitespace-nowrap text-[clamp(2.6rem,min(8.6vh,4.6vw),5.5rem)] font-black leading-[1.03] tracking-tight text-brand-ink" style="--d:.35s">
                One workspace<br><span class="text-brand-orange">Better progress</span>
            </h1>
            <p class="nt-reveal mt-[2.6vh] max-w-xl text-[clamp(.85rem,2.2vh,1.1rem)] leading-relaxed text-brand-navy/80" style="--d:.5s">
                Kelola pekerjaan harian, catat jam kerja, dan pantau performa proyek dalam satu pengalaman digital yang terintegrasi.
            </p>
            <br>
            {{-- Fitur --}}
            <p class="nt-reveal flex w-fit items-center gap-2.5 whitespace-nowrap rounded-full border-[1.5px] border-brand-teal bg-white/60 px-[clamp(.9rem,2vh,1.25rem)] py-[clamp(.4rem,1.2vh,.65rem)] text-[clamp(9px,1.5vh,11px)] font-black tracking-[0.2em] text-brand-navy shadow-sm backdrop-blur-md" style="--d:.65s">
                @foreach (['Aktivitas harian', 'Monitoring proyek', 'Kinerja berbasis data'] as $i => $chip)
                    <span class="whitespace-nowrap"><b class="text-brand-orange">0{{ $i + 1 }}</b> {{ $chip }}</span>
                @endforeach
            </p>
        </div>

        <div class="nt-grow flex h-1 w-20 overflow-hidden rounded-full" style="--d:.8s">
            <span class="w-1/2 bg-brand-orange"></span><span class="w-1/2 bg-brand-teal"></span>
        </div>
    </section>

    {{-- ---------- KANAN: form di dalam kotak kaca ---------- --}}
    <section class="nt-card mx-auto w-full" style="max-width: 32rem;">
        {{-- Logo --}}
        <div class="flex items-center gap-[clamp(.7rem,1.8vh,1rem)]">
            <span class="nt-pop grid shrink-0 place-items-center rounded-2xl bg-white shadow-lg shadow-sky-900/15 ring-1 ring-white"
                  style="--d:.2s; width: clamp(2.75rem, 7.5vh, 4rem); height: clamp(2.75rem, 7.5vh, 4rem);">
                <img src="{{ asset('images/NashTa_Logo.png') }}" alt="Logo NashTaTrack" style="width: 68%; height: 68%; object-fit: contain;">
            </span>
            <span class="nt-reveal text-[clamp(1.6rem,4.6vh,2.4rem)] font-black tracking-tight" style="--d:.35s"><span class="text-brand-orange">NashTa</span><span class="text-brand-teal">Track</span></span>
        </div>

        <h2 class="nt-reveal mt-[4vh] text-[clamp(16px,1.6vh,16px)] font-black tracking-[0.22em] text-brand-teal" style="--d:.45s">SELAMAT DATANG DI NASHTATRACK</h2>
        <p class="nt-reveal mt-[.5vh] text-[clamp(.8rem,2vh,1rem)] text-brand-navy/70" style="--d:.5s">Pilih peran, lalu masuk dengan akun Anda.</p>

        @if (session('success'))
            <div class="nt-glass nt-reveal mt-[1.5vh] rounded-xl px-4 py-2 text-sm font-semibold text-teal-800" style="--d:.55s">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" novalidate class="nt-reveal mt-[2.6vh]" style="--d:.6s" id="login-form">
            @csrf

            {{-- Peran --}}
            <p class="mb-[1vh] text-[clamp(.75rem,1.9vh,.9rem)] font-bold text-brand-navy">Masuk sebagai</p>
            <div class="grid grid-cols-2 gap-[clamp(.5rem,1.3vh,.8rem)]">
                @foreach ($roles as $key => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="role" value="{{ $key }}" class="peer sr-only" @checked($selectedRole === $key)>
                        <span class="nt-glass block rounded-2xl px-[clamp(.9rem,2vh,1.2rem)] py-[clamp(.45rem,1.6vh,1rem)] text-[clamp(.8rem,2vh,.98rem)] font-bold text-brand-navy transition
                                     hover:bg-white/80
                                     peer-checked:!border-brand-orange peer-checked:!bg-white peer-checked:text-brand-orange peer-checked:shadow-lg peer-checked:shadow-orange-200/60
                                     peer-focus-visible:ring-4 peer-focus-visible:ring-orange-100">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('role') <p class="error">{{ $message }}</p> @enderror

            {{-- Email --}}
            <label class="mt-[2vh] mb-[.7vh] block text-[clamp(.75rem,1.9vh,.9rem)] font-bold text-brand-navy" for="email">Email kerja</label>
            <input class="nt-glass w-full rounded-2xl px-[clamp(.9rem,2vh,1.2rem)] py-[clamp(.5rem,1.6vh,.95rem)] text-[clamp(.85rem,2.1vh,1rem)] text-brand-ink"
                   id="email" type="email" name="email" value="{{ old('email', 'engineer@nashtatrack.demo') }}" autocomplete="username" required>
            @error('email') <p class="error">{{ $message }}</p> @enderror

            {{-- Kata sandi + Ingat saya --}}
            <div class="mt-[1.8vh] mb-[.7vh] flex items-center justify-between">
                <label class="text-[clamp(.75rem,1.9vh,.9rem)] font-bold text-brand-navy" for="password">Kata sandi</label>
                <label class="flex items-center gap-2 text-[clamp(.72rem,1.8vh,.88rem)] text-brand-navy/80">
                    <input type="checkbox" name="remember" value="1" class="accent-brand-teal"> Ingat saya
                </label>
            </div>
            <div class="relative">
                <input class="nt-glass w-full rounded-2xl py-[clamp(.5rem,1.6vh,.95rem)] pr-14 pl-[clamp(.9rem,2vh,1.2rem)] text-[clamp(.85rem,2.1vh,1rem)] text-brand-ink"
                       id="password" type="password" name="password" autocomplete="current-password" required>
                {{-- Tombol mata: default tertutup (kata sandi tersembunyi), klik → terbuka (kata sandi terlihat) --}}
                <button type="button" id="toggle-password" class="nt-eye" aria-label="Lihat kata sandi" title="Lihat kata sandi">
                    {{-- mata tertutup (default) --}}
                    <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6.4 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94"/>
                        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.4 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19"/>
                        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                        <path d="M2 2l20 20"/>
                    </svg>
                    {{-- mata terbuka --}}
                    <svg class="eye-open is-hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>
            @error('password') <p class="error">{{ $message }}</p> @enderror

            <button id="login-submit" class="mt-[2.8vh] flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-brand-orange to-[#ff8f4d] py-[clamp(.65rem,2.1vh,1.1rem)] text-[clamp(.9rem,2.4vh,1.15rem)] font-black text-white shadow-xl shadow-orange-300/50 transition hover:brightness-105 disabled:cursor-wait disabled:opacity-90">
                <span id="login-label">↪ Masuk</span>
            </button>
        </form>

        <p class="nt-reveal mt-[1.8vh] text-center text-[clamp(.7rem,1.75vh,.85rem)] text-brand-navy/70" style="--d:.75s">
            Akun demo terisi otomatis sesuai peran · kata sandi <span class="font-bold text-brand-orange">Demo123!</span>
        </p>
    </section>
</main>

<script>
    // Memilih peran → email akun demo terisi otomatis
    const demoEmails = { engineer: 'engineer@nashtatrack.demo', pm: 'pm@nashtatrack.demo', owner: 'owner@nashtatrack.demo', admin: 'admin.hr@nashtatrack.demo' };
    document.querySelectorAll('input[name=role]').forEach(radio => radio.addEventListener('change', () => {
        document.getElementById('email').value = demoEmails[radio.value];
    }));

    // Tombol mata: tertutup = kata sandi tersembunyi, terbuka = kata sandi terlihat
    const pwd = document.getElementById('password');
    const eyeBtn = document.getElementById('toggle-password');
    eyeBtn.addEventListener('click', () => {
        const show = pwd.type === 'password';
        pwd.type = show ? 'text' : 'password';
        eyeBtn.querySelector('.eye-open').classList.toggle('is-hidden', !show);
        eyeBtn.querySelector('.eye-closed').classList.toggle('is-hidden', show);
        const label = show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi';
        eyeBtn.setAttribute('aria-label', label);
        eyeBtn.title = label;
        pwd.focus();
    });

    // Animasi tombol saat login diproses: spinner + cegah klik dua kali
    document.getElementById('login-form').addEventListener('submit', () => {
        const btn = document.getElementById('login-submit');
        btn.disabled = true;
        btn.innerHTML = '<span class="nt-spinner"></span><span>Memproses…</span>';
    });

    // Kembali lewat tombol Back → tombol aktif lagi
    window.addEventListener('pageshow', e => {
        if (e.persisted) {
            const btn = document.getElementById('login-submit');
            btn.disabled = false;
            btn.innerHTML = '<span id="login-label">↪ Masuk</span>';
        }
    });
</script>
</body>
</html>