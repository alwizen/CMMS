<?php

namespace App\Filament\Imports;

use App\Filament\Imports\Concerns\ResolvesImportValues;
use App\Models\Area;
use App\Models\HsseEquipment;
use App\Models\HsseEquipmentType;
use App\Models\Regu;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;

/**
 * Import master Equipment HSSE.
 *
 * Tipe equipment, area (master equipment), dan regu diisi dengan kode/nama
 * sehingga tidak perlu menghafal ID. Kunci update memakai kombinasi
 * tipe + kode equipment.
 */
class HsseEquipmentImporter extends Importer
{
    use ResolvesImportValues;

    protected static ?string $model = HsseEquipment::class;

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
            ImportColumn::make('code')
                ->label('Kode / Lokasi')
                ->requiredMapping()
                ->castStateUsing(fn (mixed $state): ?string => static::normalizeImportText($state))
                ->rules(['required', 'string', 'max:100'])
                ->helperText('Nomor/lokasi equipment. Contoh: No. 1, 16"-GV-542, FD. 3.')
                ->example('No. 1'),
            ImportColumn::make('area_id')
                ->label('Area')
                ->castStateUsing(fn (mixed $state): int|string|null => static::resolveModelId(Area::class, $state, ['name', 'code']))
                ->ignoreBlankState()
                ->rules(['nullable', 'integer', 'exists:areas,id'])
                ->helperText('Nama atau kode area equipment (master Area, bukan housekeeping). Contoh: Loading, LOAD.')
                ->example('Loading'),
            ImportColumn::make('regu_id')
                ->label('Regu')
                ->requiredMapping()
                ->castStateUsing(fn (mixed $state): int|string|null => static::resolveModelId(Regu::class, $state, ['name']))
                ->rules(['required', 'integer', 'exists:regus,id'])
                ->helperText('Nama regu penanggung jawab. Contoh: Regu A, Regu B.')
                ->example('Regu A'),
            ImportColumn::make('description')
                ->label('Deskripsi')
                ->castStateUsing(fn (mixed $state): ?string => static::normalizeImportText($state))
                ->ignoreBlankState()
                ->rules(['nullable', 'string'])
                ->example('Hydrant area fire station'),
            ImportColumn::make('is_active')
                ->label('Aktif')
                ->castStateUsing(fn (mixed $state): ?bool => $state === null ? null : static::parseImportBoolean($state))
                ->ignoreBlankState()
                ->rules(['nullable', 'boolean'])
                ->helperText('1/0, true/false, active/inactive, aktif/nonaktif (default: aktif).')
                ->example('1'),
        ];
    }

    public function resolveRecord(): HsseEquipment
    {
        $typeId = $this->data['hsse_equipment_type_id'] ?? null;
        $code = $this->data['code'] ?? null;

        if (blank($typeId) || blank($code)) {
            return new HsseEquipment;
        }

        return HsseEquipment::query()
            ->where('hsse_equipment_type_id', $typeId)
            ->whereRaw('LOWER(code) = ?', [mb_strtolower((string) $code)])
            ->first() ?? new HsseEquipment;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import equipment HSSE selesai: '.Number::format($import->successful_rows).' baris berhasil diproses.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' baris gagal diproses.';
        }

        return $body;
    }
}
