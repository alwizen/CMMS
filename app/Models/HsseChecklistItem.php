<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Item checklist HSSE per tipe equipment (mis. RETAKAN, KOROSI, CAT).
 *
 * Nilai diisi memakai skala 0/1/4 (As Found & As Left).
 */
class HsseChecklistItem extends Model
{
    /**
     * Skala penilaian checklist HSSE, sesuai form Excel.
     *
     * @var array<string, string>
     */
    public const SCALE_OPTIONS = [
        '0' => '0 - Tidak dapat dilakukan (proses maintenance / tidak tersedia)',
        '1' => '1 - Visual baik, fungsi normal, dan kondisi bersih',
        '4' => '4 - Ditemukan kondisi/fungsi abnormal atau kotoran',
    ];

    /**
     * Tipe pekerjaan checklist HSSE (sama dengan Maintenance Checklist).
     *
     * @var array<string, string>
     */
    public const TYPES = [
        'maintenance' => 'Maintenance',
        'inspection' => 'Inspection',
        'testing' => 'Testing',
        'visual_check' => 'Visual Check',
        'measurement' => 'Measurement',
        'lubrication' => 'Lubrication',
        'cleaning' => 'Cleaning',
        'calibration' => 'Calibration',
        'replacement' => 'Replacement',
    ];

    /**
     * Tipe jawaban: kualitatif (skala kondisi) atau kuantitatif (angka).
     *
     * @var array<string, string>
     */
    public const ANSWER_TYPES = [
        'qualitative' => 'Qualitative',
        'quantitative' => 'Quantitative',
    ];

    protected $fillable = [
        'hsse_equipment_type_id',
        'name',
        'type',
        'answer_type',
        'reference',
        'optimum',
        'minimum',
        'maximum',
        'unit',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function equipmentType(): BelongsTo
    {
        return $this->belongsTo(HsseEquipmentType::class, 'hsse_equipment_type_id');
    }

    /**
     * Nilai ambang disimpan sebagai decimal(12,3); tampilkan tanpa nol berlebih
     * agar konsisten di web & aplikasi (mis. 10000.000 -> 10000).
     */
    protected function optimum(): Attribute
    {
        return Attribute::make(get: fn (?string $value): ?string => static::trimDecimal($value));
    }

    protected function minimum(): Attribute
    {
        return Attribute::make(get: fn (?string $value): ?string => static::trimDecimal($value));
    }

    protected function maximum(): Attribute
    {
        return Attribute::make(get: fn (?string $value): ?string => static::trimDecimal($value));
    }

    protected static function trimDecimal(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value) || ! str_contains($value, '.')) {
            return $value;
        }

        $trimmed = rtrim(rtrim($value, '0'), '.');

        return $trimmed === '' || $trimmed === '-' ? '0' : $trimmed;
    }

    /**
     * @return array<string, string>
     */
    public static function scaleOptions(): array
    {
        return self::SCALE_OPTIONS;
    }
}
