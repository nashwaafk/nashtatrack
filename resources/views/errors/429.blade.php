<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terlalu banyak percobaan · NashTaTrack</title>
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center bg-gradient-to-br from-brand-soft to-brand-sky p-6">
    <div class="card max-w-md text-center">
        <img src="{{ asset('images/nashtatrack-logo.png') }}" alt="NashTaTrack" class="mx-auto h-14 w-auto">
        <p class="mt-3 text-5xl font-black text-brand-orange">429</p>
        <h1 class="mt-2 text-xl font-bold">Terlalu banyak percobaan</h1>
        <p class="muted mt-2">Terlalu banyak percobaan login. Silakan tunggu 1 menit lalu coba lagi.</p>
        <a href="{{ url('/login') }}" class="btn btn-primary mt-5">Kembali ke halaman login</a>
    </div>
</body>
</html>