<?php

namespace App\Filament\Resources\HsseEquipments\Schemas;

use App\Models\Area;
use App\Models\HsseEquipmentType;
use App\Models\Regu;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HsseEquipmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Equipment HSSE')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('hsse_equipment_type_id')
                            ->label('Tipe Equipment HSSE')
                            ->options(fn (): array => HsseEquipmentType::query()
                                ->where('is_active', true)
                                ->orderBy('sort_order')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required(),
                        Select::make('regu_id')
                            ->label('Regu')
                            ->options(fn (): array => Regu::options())
                            ->searchable()
                            ->placeholder('Belum ditentukan')
                            ->helperText('Semua anggota regu ini boleh mengisi checklist equipment. Boleh dikosongkan dulu, mis. hasil import dari Maintenance.'),
                        Select::make('area_id')
                            ->label('Area (Equipment)')
                            ->options(fn (): array => Area::query()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->placeholder('Pilih area equipment')
                            ->helperText('Memakai master Area equipment (bukan area housekeeping).'),
                        TextInput::make('code')
                            ->label('Kode / Lokasi')
                            ->required()
                            ->placeholder('e.g., No. 1, 16"-GV-542, FD. 3')
                            ->helperText('Nomor/lokasi equipment sesuai form (kolom NO/LOKASI/TAGGING).'),
                        TextInput::make('description')
                            ->label('Deskripsi')
                            ->nullable()
                            ->placeholder('Keterangan tambahan (opsional)'),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }
}
