<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tipe equipment HSSE (HIDRANT, VALVE, APAR, dst). Terpisah dari
 * EquipmentType MOS agar master data tidak tercampur.
 */
class HsseEquipmentType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function equipment(): HasMany
    {
        return $this->hasMany(HsseEquipment::class);
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(HsseChecklistItem::class);
    }

    public function activeChecklistItems(): HasMany
    {
        return $this->checklistItems()->where('is_active', true)->orderBy('sort_order');
    }
}
