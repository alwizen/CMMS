<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris checklist bulanan HSSE: satu equipment × satu item checklist.
 *
 * `as_found` = kondisi sebelum tindakan, `as_left` = kondisi setelah tindakan.
 * Nilai memakai skala 0/1/4.
 */
class HsseInspectionItem extends Model
{
    protected $fillable = [
        'hsse_monthly_inspection_id',
        'hsse_equipment_id',
        'hsse_checklist_item_id',
        'regu_id',
        'as_found',
        'as_left',
        'executed',
        'note',
        'photos',
    ];

    protected $casts = [
        'executed' => 'boolean',
        'photos' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (HsseInspectionItem $item): void {
            // Item dianggap tereksekusi bila kedua sisi sudah diisi.
            $item->executed = filled($item->as_found) && filled($item->as_left);
        });
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(HsseMonthlyInspection::class, 'hsse_monthly_inspection_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(HsseEquipment::class, 'hsse_equipment_id');
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(HsseChecklistItem::class, 'hsse_checklist_item_id');
    }

    public function regu(): BelongsTo
    {
        return $this->belongsTo(Regu::class);
    }

    /**
     * Apakah item ini masih boleh diisi: inspection belum final approved dan
     * berada pada bulan berjalan.
     */
    public function isEditable(): bool
    {
        return $this->inspection !== null
            && $this->inspection->isFillablePeriod()
            && ! $this->inspection->isFinalApproved();
    }
}
