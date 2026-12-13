<?php

namespace App\Support;

/**
 * PERHITUNGAN UPAH LEMBUR (fitur wajib 05)
 * Acuan: PP No. 35 Tahun 2021 tentang PKWT, Alih Daya, Waktu Kerja dan Waktu Istirahat, dan PHK.
 *
 * Pasal 32 : upah sejam = 1/173 x upah sebulan
 * Pasal 31 ayat (1) — lembur di HARI KERJA:
 *     jam ke-1                 = 1,5 x upah sejam
 *     jam ke-2 dst.            = 2   x upah sejam
 * Pasal 31 ayat (2) huruf b — lembur di HARI LIBUR (sistem 5 hari kerja, 40 jam/minggu):
 *     jam ke-1 s.d. ke-8       = 2   x upah sejam
 *     jam ke-9                 = 3   x upah sejam
 *     jam ke-10 s.d. ke-12     = 4   x upah sejam
 *
 * Jam yang tidak bulat dihitung proporsional, contoh 2,5 jam di hari kerja:
 *     1 x 1,5 + 1,5 x 2 = 4,5 x upah sejam
 */
class OvertimePay
{
    public const WORKDAY = 'Hari kerja';
    public const HOLIDAY = 'Hari libur';

    /** [jumlah jam dalam kelompok, pengali] — urut dari jam pertama */
    public const TIERS = [
        self::WORKDAY => [[1, 1.5], [INF, 2]],
        self::HOLIDAY => [[8, 2], [1, 3], [INF, 4]],
    ];

    /** Upah sejam = upah sebulan ÷ 173 (dibulatkan ke rupiah) */
    public static function hourlyRate(?int $salary): ?int
    {
        return $salary ? (int) round($salary / config('nashtatrack.overtime.hourly_divisor')) : null;
    }

    /**
     * Rincian per kelompok jam, untuk ditampilkan apa adanya ke pengguna.
     *
     * @return array<int, array{label: string, hours: float, factor: float, units: float}>
     */
    public static function breakdown(float $hours, string $dayType): array
    {
        $rows = [];
        $left = max(0, $hours);
        $start = 1;

        foreach (self::TIERS[$dayType] ?? self::TIERS[self::WORKDAY] as [$size, $factor]) {
            if ($left <= 0) {
                break;
            }
            $take = min($left, $size);
            $end = $start + (int) ceil($take) - 1;
            $rows[] = [
                'label' => $end > $start ? "Jam ke-{$start} s.d. ke-{$end}" : "Jam ke-{$start}",
                'hours' => round($take, 2),
                'factor' => $factor,
                'units' => round($take * $factor, 4),
            ];
            $left -= $take;
            $start += is_infinite($size) ? 0 : (int) $size;
        }

        return $rows;
    }

    /** Total pengali, contoh 2,5 jam hari kerja → 4,5 */
    public static function multiplier(float $hours, string $dayType): float
    {
        return round(array_sum(array_column(self::breakdown($hours, $dayType), 'units')), 4);
    }

    /** Upah lembur = upah sejam x total pengali */
    public static function pay(?int $hourlyRate, float $hours, string $dayType): ?int
    {
        return $hourlyRate === null ? null : (int) round($hourlyRate * self::multiplier($hours, $dayType));
    }
}
