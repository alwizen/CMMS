<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Equipment HSSE. Area diambil dari master data yang sama dengan MOS,
 * sedangkan tipe equipment & checklist terpisah.
 */
class HsseEquipment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'hsse_equipment_type_id',
        'area_id',
        'regu_id',
        'code',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function equipmentType(): BelongsTo
    {
        return $this->belongsTo(HsseEquipmentType::class, 'hsse_equipment_type_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function regu(): BelongsTo
    {
        return $this->belongsTo(Regu::class);
    }
}
