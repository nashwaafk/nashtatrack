<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    {{-- CSS sederhana tanpa Tailwind supaya bisa dirender DomPDF --}}
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #233956; }
        h1 { font-size: 16px; margin: 0; color: #25466d; }
        .brand { color: #ff7023; font-weight: bold; }
        .brand span { color: #00bdb9; }
        .meta { color: #71839c; margin: 4px 0 14px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #eef6ff; text-align: left; }
        th, td { border: 1px solid #d1def0; padding: 5px 6px; }
        .total td { font-weight: bold; background: #f3f7fe; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <p class="brand">NashTa<span>Track</span></p>
    <h1>{{ $title }}</h1>
    <p class="meta">Periode {{ tgl($filters['start']) }} – {{ tgl($filters['end']) }} · dicetak {{ now()->translatedFormat('d M Y H:i') }}</p>

    <table>
        <thead><tr>@foreach ($header as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($rows as $row)
            <tr @class(['total' => ($row[0] ?? '') === 'TOTAL'])>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($header) }}">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>

    @isset($printMode)
        <p class="no-print" style="margin-top:12px">Paket DomPDF belum terpasang: gunakan Ctrl+P → Save as PDF.</p>
        <script>window.print()</script>
    @endisset
</body>
</html>
