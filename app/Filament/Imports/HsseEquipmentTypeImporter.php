<?php

namespace App\Filament\Imports;

use App\Filament\Imports\Concerns\ResolvesImportValues;
use App\Models\HsseEquipmentType;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;

/**
 * Import master Tipe Equipment HSSE (HIDRANT, VALVE, APAR, dst).
 *
 * Kunci update memakai `code`, sehingga import ulang akan memperbarui data
 * yang sudah ada tanpa membuat duplikat.
 */
class HsseEquipmentTypeImporter extends Importer
{
    use ResolvesImportValues;

    protected static ?string $model = HsseEquipmentType::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('code')
                ->label('Kode')
                ->requiredMapping()
                ->castStateUsing(fn (mixed $state): ?string => static::normalizeImportText($state))
                ->rules(['required', 'string', 'max:50'])
                ->helperText('Unik. Dipakai sebagai kunci update saat import ulang. Contoh: hidrant, valve.')
                ->example('hidrant'),
            ImportColumn::make('name')
                ->label('Nama')
                ->requiredMapping()
                ->castStateUsing(fn (mixed $state): ?string => static::normalizeImportText($state))
                ->rules(['required', 'string', 'max:100'])
                ->helperText('Nama tipe equipment. Contoh: HIDRANT, VALVE, APAR DCP.')
                ->example('HIDRANT'),
            ImportColumn::make('description')
                ->label('Deskripsi')
                ->castStateUsing(fn (mixed $state): ?string => static::normalizeImportText($state))
                ->ignoreBlankState()
                ->rules(['nullable', 'string'])
                ->example('Checklist pemeliharaan & inspeksi hydrant bulanan'),
            ImportColumn::make('is_active')
                ->label('Aktif')
                ->castStateUsing(fn (mixed $state): ?bool => $state === null ? null : static::parseImportBoolean($state))
                ->ignoreBlankState()
                ->rules(['nullable', 'boolean'])
                ->helperText('1/0, true/false, active/inactive, aktif/nonaktif (default: aktif).')
                ->example('1'),
        ];
    }

    public function resolveRecord(): HsseEquipmentType
    {
        $code = $this->data['code'] ?? null;

        if (blank($code)) {
            return new HsseEquipmentType;
        }

        return HsseEquipmentType::query()
            ->whereRaw('LOWER(code) = ?', [mb_strtolower((string) $code)])
            ->first() ?? new HsseEquipmentType;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import tipe equipment HSSE selesai: '.Number::format($import->successful_rows).' baris berhasil diproses.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' baris gagal diproses.';
        }

        return $body;
    }
}
