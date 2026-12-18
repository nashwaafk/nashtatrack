<?php

/*
|--------------------------------------------------------------------------
| Parameter bisnis NashTaTrack
|--------------------------------------------------------------------------
| Semua angka aturan perhitungan otomatis dikumpulkan di sini supaya mudah
| diubah saat live code (contoh: config('nashtatrack.work_start')).
*/

return [
    // Jam kerja normal (sistem 5 hari kerja). Check-in setelah work_start = terlambat.
    'work_start' => '08:00',
    'work_end' => '17:00',

    // Laporan harian (timesheet) hanya boleh diisi maksimal N hari ke belakang
    'backdate_days' => 14,
];
