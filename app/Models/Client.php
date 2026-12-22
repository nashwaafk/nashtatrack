<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Eloquent untuk master data Klien beserta daftar opsi sektor dan jalur pengadaan.
 *
 * Konstanta pilihan:
 * - SECTORS      : ['Pemerintahan', 'BUMN', 'Swasta', 'Kesehatan', 'Lainnya']
 * - PROCUREMENTS : ['LPSE', 'Portal pengadaan BUMN', 'Quotation langsung', 'E-katalog']
 *
 * Kolom yang dapat diisi ($fillable):
 * - Identitas & kontak : code, name, sector, pic_name, email, phone, procurement
 *
 * Relasi & helper method:
 * -   projects() → HasMany : relasi ke model Project (proyek yang dimiliki klien)
 * -   nextCode() → static  : generate kode klien otomatis berikutnya (CLT-001, CLT-002, ...)
 */
class Client extends Model
{
    public const SECTORS = ['Pemerintahan', 'BUMN', 'Swasta', 'Kesehatan', 'Lainnya'];

    public const PROCUREMENTS = ['LPSE', 'Portal pengadaan BUMN', 'Quotation langsung', 'E-katalog'];

    protected $fillable = ['code', 'name', 'sector', 'pic_name', 'email', 'phone', 'procurement'];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /** Kode otomatis: CLT-001, CLT-002, ... */
    public static function nextCode(): string
    {
        $last = (int) static::query()->max('id');

        return 'CLT-'.str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT);
    }
}