<?php

namespace App\Filament\Imports;

use App\Filament\Imports\Concerns\ResolvesImportValues;
use App\Models\HsseChecklistItem;
use App\Models\HsseEquipmentType;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;

/**
 * Import master item checklist HSSE.
 *
 * Tipe equipment diisi dengan kode/nama sehingga tidak perlu menghafal ID.
 * Kunci update memakai kombinasi tipe equipment + nama item, sehingga import
 * ulang memperbarui data yang ada tanpa membuat duplikat.
 */
class HsseChecklistItemImporter extends Importer
{
    use ResolvesImportValues;

    protected static ?string $model = HsseChecklistItem::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('hsse_equipment_type_id')
                ->label('Tipe Equipment')
                ->requiredMapping()
                ->castStateUsing(fn (mixed $state): int|string|null => static::resolveModelId(HsseEquipmentType::class, $state, ['code', 'name']))
                ->rules(['required', 'integer', 'exists:hsse_equipment_types,id'])
                ->helperText('Kode atau nama tipe equipment HSSE. Contoh: hidrant, HIDRANT.')
                ->example('hidrant'),
            ImportColumn::make('name')
                ->label('Nama Item')
                ->requiredMapping()
                ->castStateUsing(fn (mixed $state): ?string => static::normalizeImportText($state))
                ->rules(['required', 'string', 'max:100'])
                ->helperText('Nama item checklist. Kombinasi dengan tipe equipment dipakai sebagai kunci update.')
                ->example('KOROSI'),
            ImportColumn::make('type')
                ->label('Tipe')
                ->requiredMapping()
                ->castStateUsing(fn (mixed $state): ?string => static::normalizeImportKey($state))
                ->rules(['required', 'in:'.implode(',', array_keys(HsseChecklistItem::TYPES))])
                ->helperText(implode(' | ', array_keys(HsseChecklistItem::TYPES)))
                ->example('inspection'),
            ImportColumn::make('answer_type')
                ->label('Tipe Jawaban')
                ->requiredMapping()
                ->castStateUsing(fn (mixed $state): ?string => static::normalizeImportKey($state))
                ->rules(['required', 'in:'.implode(',', array_keys(HsseChecklistItem::ANSWER_TYPES))])
                ->helperText(implode(' | ', array_keys(HsseChecklistItem::ANSWER_TYPES)))
                ->example('qualitative'),
            ImportColumn::make('reference')
                ->label('Referensi')
                ->castStateUsing(fn (mixed $state): ?string => static::normalizeImportText($state))
                ->ignoreBlankState()
                ->rules(['nullable', 'string'])
                ->example('ISO 10816'),
            ImportColumn::make('optimum')
                ->label('Optimum')
                ->numeric()
                ->ignoreBlankState()
                ->rules(['nullable', 'numeric'])
                ->example('2.8'),
            ImportColumn::make('minimum')
                ->label('Minimum')
                ->numeric()
                ->ignoreBlankState()
                ->rules(['nullable', 'numeric'])
                ->example('2.8'),
            ImportColumn::make('maximum')
                ->label('Maximum')
                ->numeric()
                ->ignoreBlankState()
                ->rules(['nullable', 'numeric'])
                ->example('7.1'),
            ImportColumn::make('unit')
                ->label('Satuan')
                ->castStateUsing(fn (mixed $state): ?string => static::normalizeImportText($state))
                ->ignoreBlankState()
                ->rules(['nullable', 'string', 'max:30'])
                ->example('mm/s'),
            ImportColumn::make('is_active')
                ->label('Aktif')
                ->castStateUsing(fn (mixed $state): ?bool => $state === null ? null : static::parseImportBoolean($state))
                ->ignoreBlankState()
                ->rules(['nullable', 'boolean'])
                ->helperText('1/0, true/false, active/inactive, aktif/nonaktif (default: aktif).')
                ->example('1'),
        ];
    }

    public function resolveRecord(): HsseChecklistItem
    {
        $typeId = $this->data['hsse_equipment_type_id'] ?? null;
        $name = $this->data['name'] ?? null;

        if (blank($typeId) || blank($name)) {
            return new HsseChecklistItem;
        }

        return HsseChecklistItem::query()
            ->where('hsse_equipment_type_id', $typeId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $name)])
            ->first() ?? new HsseChecklistItem;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import item checklist HSSE selesai: '.Number::format($import->successful_rows).' baris berhasil diproses.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' baris gagal diproses.';
        }

        return $body;
    }
}
