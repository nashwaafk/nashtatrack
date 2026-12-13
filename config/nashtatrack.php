<?php

/*
|--------------------------------------------------------------------------
| Parameter bisnis NashTaTrack
|--------------------------------------------------------------------------
| Semua angka aturan perhitungan otomatis dikumpulkan di sini supaya mudah
| diubah saat live code (contoh: config('nashtatrack.overtime.max_daily')).
*/

return [
    // Jam kerja normal (sistem 5 hari kerja, 8 jam sehari, 40 jam seminggu)
    'work_start' => '08:00',
    'work_end' => '17:00',

    // Laporan harian (timesheet) hanya boleh diisi maksimal N hari ke belakang
    'backdate_days' => 14,

    // Denda keterlambatan proyek: 1 permil (0,001) x nilai kontrak per hari
    'penalty_rate' => 0.001,

    // Denda dihitung maksimal 50 hari (lebih dari itu berisiko blacklist)
    'penalty_max_days' => 50,

    /*
    |----------------------------------------------------------------------
    | LEMBUR — acuan PP No. 35 Tahun 2021 (turunan UU Cipta Kerja)
    |----------------------------------------------------------------------
    | Pasal 26 : lembur paling lama 4 jam/hari dan 18 jam/minggu
    |            (di luar hari istirahat mingguan / hari libur resmi)
    | Pasal 31 : pengali upah lembur
    | Pasal 32 : upah sejam = 1/173 x upah sebulan
    */
    'overtime' => [
        'hourly_divisor' => 173,
        'max_daily' => 4,            // hari kerja
        'max_weekly' => 18,          // hari kerja, Senin–Minggu
        'max_daily_holiday' => 12,   // hari libur (tabel pengali berhenti di jam ke-12)
        'min_hours' => 0.5,
        'backdate_days' => 3,        // boleh diajukan susulan maks. 3 hari
        'advance_days' => 30,        // boleh diajukan maks. 30 hari ke depan
        'warning_pct' => 80,         // ≥ 80% dari 18 jam = mendekati batas
    ],
];
