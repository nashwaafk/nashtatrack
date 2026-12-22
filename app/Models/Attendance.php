<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Eloquent untuk data Absensi / Kehadiran karyawan beserta koordinat GPS check-in & check-out.
 *
 * Kolom yang dapat diisi ($fillable):
 * - Identitas & waktu : user_id, date, check_in, check_out, location, status
 * - Titik check-in    : in_lat, in_lng, in_accuracy, in_address
 * - Titik check-out   : out_lat, out_lng, out_accuracy, out_address
 *
 * Relasi & helper method ($type: 'in' untuk check-in, 'out' untuk check-out):
 * -   user()       → BelongsTo : relasi ke model User (pemilik absensi)
 * -   hm()         → static    : ubah format "08:15:00" menjadi "08:15" (atau "—" jika kosong)
 * -   hasPoint()   → bool      : cek apakah lat & lng tersedia
 * -   mapsUrl()    → ?string   : URL pencarian Google Maps untuk membuka titik lokasi
 * -   embedUrl()   → ?string   : URL embed Google Maps (<iframe>) tanpa API key
 * -   placeLabel() → string    : label alamat utama (alamat asli → koordinat cadangan → location lama → "—")
 * -   hasAddress() → bool      : pastikan alamat bukan string kosong atau sekadar format "lat,lng"
 * -   shortPlace() → string    : ringkas alamat menjadi maksimal 3 segmen pertama untuk tampilan tabel
 *
 * @property \Illuminate\Support\Carbon $date
 */
class Attendance extends Model
{
    protected $fillable = [
        'user_id', 'date', 'check_in', 'check_out', 'location', 'status',
        'in_lat', 'in_lng', 'in_accuracy', 'in_address',
        'out_lat', 'out_lng', 'out_accuracy', 'out_address',
    ];

    protected function casts(): array
    {
        return ['date' => 'date', 'in_lat' => 'float', 'in_lng' => 'float', 'out_lat' => 'float', 'out_lng' => 'float'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** "08:15:00" → "08:15" */
    public static function hm(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '—';
    }

    /** Apakah titik GPS check-in / check-out tersedia. $type: 'in' atau 'out' */
    public function hasPoint(string $type = 'in'): bool
    {
        return $this->{$type.'_lat'} !== null && $this->{$type.'_lng'} !== null;
    }

    /** Link untuk membuka titik di aplikasi/website Google Maps */
    public function mapsUrl(string $type = 'in'): ?string
    {
        return $this->hasPoint($type)
            ? 'https://www.google.com/maps/search/?api=1&query='.$this->{$type.'_lat'}.','.$this->{$type.'_lng'}
            : null;
    }

    /** URL peta Google Maps untuk <iframe> (tanpa API key) */
    public function embedUrl(string $type = 'in'): ?string
    {
        return $this->hasPoint($type)
            ? 'https://maps.google.com/maps?q='.$this->{$type.'_lat'}.','.$this->{$type.'_lng'}.'&z=17&hl=id&output=embed'
            : null;
    }

    /** Alamat yang ditampilkan: alamat hasil pencarian, atau koordinat, atau teks lokasi lama */
    public function placeLabel(string $type = 'in'): string
    {
        if ($this->hasAddress($type)) {
            return $this->{$type.'_address'};
        }
        if ($this->hasPoint($type)) {
            return 'Alamat tidak ditemukan · '.round($this->{$type.'_lat'}, 5).', '.round($this->{$type.'_lng'}, 5);
        }

        return $type === 'in' && $this->location ? $this->location : '—';
    }

    /** Alamat asli tersedia (bukan sekadar koordinat cadangan) */
    public function hasAddress(string $type = 'in'): bool
    {
        $address = (string) $this->{$type.'_address'};

        return $address !== '' && ! preg_match('/^\s*-?\d+(\.\d+)?\s*,\s*-?\d+(\.\d+)?\s*$/', $address);
    }

    /** Alamat ringkas untuk tabel: 3 bagian pertama alamat */
    public function shortPlace(string $type = 'in'): string
    {
        $parts = array_map('trim', explode(',', $this->placeLabel($type)));

        return $this->hasAddress($type) && count($parts) > 3 ? implode(', ', array_slice($parts, 0, 3)) : $this->placeLabel($type);
    }
}