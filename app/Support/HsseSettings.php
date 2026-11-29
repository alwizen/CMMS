<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Pengaturan modul HSSE bulanan (auto generate inspection).
 */
class HsseSettings
{
    public const AUTO_GENERATE = 'hsse.auto_generate';

    public const GENERATE_DAY = 'hsse.generate_day';

    public const LABELS = [
        self::AUTO_GENERATE => 'Buat Inspection HSSE Otomatis',
        self::GENERATE_DAY => 'Tanggal Generate Otomatis',
    ];

    /**
     * Default nonaktif: inspection bulanan dibuat manual dari dashboard.
     */
    public static function autoGenerate(): bool
    {
        return (bool) Setting::get(self::AUTO_GENERATE, false);
    }

    /**
     * Tanggal (1-28) pada awal bulan untuk menjalankan generator otomatis.
     * Dibatasi 28 agar selalu valid di semua bulan.
     */
    public static function generateDay(): int
    {
        $value = (int) Setting::get(self::GENERATE_DAY, 1);

        return max(1, min(28, $value));
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return [
            'auto_generate' => static::autoGenerate(),
            'generate_day' => static::generateDay(),
        ];
    }
}
