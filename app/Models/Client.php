<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
