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
            // Item dianggap tereksekusi bila jawaban sebelum & sesudah sudah diisi,
            // baik berupa skala kualitatif maupun nilai kuantitatif.
            $item->executed = $item->isFilled();
        });
    }

    /**
     * Tipe jawaban item mengikuti master checklist-nya (default kualitatif).
     */
    public function answerType(): string
    {
        return $this->checklistItem?->answer_type ?: 'qualitative';
    }

    public function isQuantitative(): bool
    {
        return $this->answerType() === 'quantitative';
    }

    /**
     * Kedua sisi (As Found & As Left) sudah terisi.
     */
    public function isFilled(): bool
    {
        return filled($this->as_found) && filled($this->as_left);
    }

    /**
     * Item dianggap abnormal bila hasil akhir di luar ambang batas
     * (kuantitatif) atau bernilai 4 (kualitatif).
     */
    public function isAbnormal(): bool
    {
        return $this->isFilled() && $this->isValueAbnormal($this->as_left);
    }

    /**
     * Cek satu nilai jawaban terhadap definisi abnormal tipe checklist.
     */
    public function isValueAbnormal(?string $value): bool
    {
        if (! $this->isQuantitative()) {
            return (string) $value === '4';
        }

        if (! is_numeric($value)) {
            return false;
        }

        $number = (float) $value;
        $minimum = $this->checklistItem?->minimum;
        $maximum = $this->checklistItem?->maximum;

        return ($minimum !== null && $number < (float) $minimum)
            || ($maximum !== null && $number > (float) $maximum);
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
