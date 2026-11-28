<?php

/*
|--------------------------------------------------------------------------
| Parameter bisnis NashTaTrack
|--------------------------------------------------------------------------
| Semua angka aturan perhitungan otomatis dikumpulkan di sini supaya mudah
| diubah saat live code (contoh: config('nashtatrack.week_capacity')).
*/

return [
    // Kapasitas jam kerja Engineer per minggu (5 hari x 8 jam)
    'week_capacity' => 40,

    // Batas jam per timesheet (1 hari), sudah termasuk lembur
    'daily_max' => 12,

    // Timesheet hanya boleh diisi maksimal N hari ke belakang
    'backdate_days' => 14,

    // Denda keterlambatan: 1 permil (0,001) x nilai kontrak per hari
    'penalty_rate' => 0.001,

    // Denda dihitung maksimal 50 hari (lebih dari itu berisiko blacklist)
    'penalty_max_days' => 50,

    // Persentase pemakaian anggaran jam yang dianggap "Menipis"
    'budget_warning_pct' => 80,
];
