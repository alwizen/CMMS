<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Regu kerja HSSE (A, B, C, D).
 *
 * Semua anggota regu boleh mengisi checklist equipment yang ditugaskan ke
 * regu tersebut (kolaboratif, bukan lock satu orang).
 */
class Regu extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function hsseEquipment(): HasMany
    {
        return $this->hasMany(HsseEquipment::class);
    }

    /**
     * Opsi regu aktif untuk select.
     *
     * @return array<int, string>
     */
    public static function options(): array
    {
        return static::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
