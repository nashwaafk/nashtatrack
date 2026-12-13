<?php

use Illuminate\Support\Carbon;

/*
| Fungsi bantu format tampilan. Didaftarkan lewat composer.json -> autoload -> files.
*/

if (! function_exists('rupiah')) {
    function rupiah(float|int|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}

if (! function_exists('jam')) {
    function jam(float|int|string|null $value): string
    {
        $number = round((float) $value, 1);
        $text = number_format($number, 1, ',', '.');

        return (str_ends_with($text, ',0') ? substr($text, 0, -2) : $text).' jam';
    }
}

if (! function_exists('tgl')) {
    function tgl(mixed $date): string
    {
        return $date ? Carbon::parse($date)->translatedFormat('d M Y') : '—';
    }
}

if (! function_exists('durasi')) {
    /** 2.67 → "2 jam 40 mnt", 3 → "3 jam" */
    function durasi(float|int|string|null $hours): string
    {
        $minutes = (int) round((float) $hours * 60);
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return match (true) {
            $minutes === 0 => '0 jam',
            $m === 0 => "{$h} jam",
            $h === 0 => "{$m} mnt",
            default => "{$h} jam {$m} mnt",
        };
    }
}

if (! function_exists('bulan')) {
    /** "2026-12" → "Desember 2026" */
    function bulan(string $month): string
    {
        return Carbon::parse($month.'-01')->translatedFormat('F Y');
    }
}
