<?php

namespace App\Filament\Resources\HsseEquipments\Tables;

use App\Models\HsseEquipmentType;
use App\Models\Regu;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class HsseEquipmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('equipmentType.name')
                    ->label('Tipe')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('code')
                    ->label('Kode / Lokasi')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('area.name')
                    ->label('Area (Equipment)')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('regu.name')
                    ->label('Regu')
                    ->badge()
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('hsse_equipment_type_id')
                    ->label('Tipe')
                    ->options(fn (): array => HsseEquipmentType::orderBy('sort_order')->pluck('name', 'id')->all())
                    ->searchable(),
                SelectFilter::make('regu_id')
                    ->label('Regu')
                    ->options(fn (): array => Regu::options()),
                SelectFilter::make('area_id')
                    ->label('Area (Equipment)')
                    ->relationship('area', 'name')
                    ->searchable(),
                TernaryFilter::make('is_active')->label('Status Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada equipment HSSE')
            ->emptyStateDescription('Tambahkan equipment HSSE beserta tipe dan regu penanggung jawabnya.');
    }
}
