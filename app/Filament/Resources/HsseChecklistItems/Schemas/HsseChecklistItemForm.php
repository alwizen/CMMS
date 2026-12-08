<?php

namespace App\Filament\Resources\HsseChecklistItems\Schemas;

use App\Models\HsseChecklistItem;
use App\Models\HsseEquipmentType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HsseChecklistItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Item Checklist HSSE')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('hsse_equipment_type_id')
                            ->label('Tipe Equipment HSSE')
                            ->options(fn (): array => HsseEquipmentType::query()
                                ->orderBy('sort_order')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required(),
                        TextInput::make('name')
                            ->label('Nama Item')
                            ->required()
                            ->placeholder('e.g., RETAKAN, KOROSI, CAT, GREASING')
                            ->helperText('Nama sub-kolom pemeriksaan sesuai form HSSE.'),
                        Select::make('type')
                            ->label('Tipe')
                            ->options(HsseChecklistItem::TYPES)
                            ->required()
                            ->placeholder('Pilih tipe pekerjaan'),
                        Select::make('answer_type')
                            ->label('Tipe Jawaban')
                            ->options(HsseChecklistItem::ANSWER_TYPES)
                            ->default('qualitative')
                            ->required()
                            ->helperText('Kualitatif memakai skala kondisi 0/1/4. Kuantitatif memakai nilai optimum/minimum/maximum.'),
                        Textarea::make('reference')
                            ->label('Referensi')
                            ->nullable()
                            ->placeholder('Acuan pemeriksaan (opsional)'),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ])
                    ->columns(2),

                Section::make('Nilai Ambang (Kuantitatif)')
                    ->description('Dipakai bila Tipe Jawaban = Quantitative.')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('optimum')
                            ->label('Optimum')
                            ->numeric()
                            ->nullable()
                            ->placeholder('e.g., 2.8'),
                        TextInput::make('minimum')
                            ->label('Minimum')
                            ->numeric()
                            ->nullable()
                            ->placeholder('e.g., 3.5'),
                        TextInput::make('maximum')
                            ->label('Maximum')
                            ->numeric()
                            ->nullable()
                            ->placeholder('e.g., 5.5'),
                        TextInput::make('unit')
                            ->label('Satuan')
                            ->nullable()
                            ->placeholder('e.g., mm/s, bar, °C'),
                    ])
                    ->columns(2),
            ]);
    }
}
