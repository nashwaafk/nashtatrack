<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Halaman tidak ditemukan · NashTaTrack</title>
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center bg-gradient-to-br from-brand-soft to-brand-sky p-6">
    <div class="card max-w-md text-center">
        <img src="{{ asset('images/nashtatrack-logo.png') }}" alt="NashTaTrack" class="mx-auto h-14 w-auto">
        <p class="mt-3 text-5xl font-black text-brand-orange">404</p>
        <h1 class="mt-2 text-xl font-bold">Halaman tidak ditemukan</h1>
        <p class="muted mt-2">Alamat yang Anda buka tidak tersedia atau data tidak ditemukan.</p>
        <a href="{{ url('/dashboard') }}" class="btn btn-primary mt-5">Kembali ke dashboard</a>
    </div>
</body>
</html>