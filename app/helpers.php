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
