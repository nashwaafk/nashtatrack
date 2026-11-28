<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses ditolak · NashTaTrack</title>
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center p-6">
    <div class="card max-w-md text-center">
        <p class="text-5xl font-black text-brand-orange">403</p>
        <h1 class="mt-2 text-xl font-bold">Akses ditolak</h1>
        <p class="muted mt-2">{{ $exception->getMessage() ?: 'Peran Anda tidak memiliki hak akses ke halaman ini.' }}</p>
        <a href="{{ url('/dashboard') }}" class="btn btn-primary mt-5">Kembali ke dashboard</a>
    </div>
</body>
</html>
