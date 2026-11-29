<?php

namespace App\Filament\Resources\HsseEquipmentTypes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class HsseEquipmentTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('equipment_count')
                    ->label('Equipment')
                    ->counts('equipment')
                    ->alignCenter(),
                TextColumn::make('checklist_items_count')
                    ->label('Item Checklist')
                    ->counts('checklistItems')
                    ->alignCenter(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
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
            ->emptyStateHeading('Belum ada tipe equipment HSSE')
            ->emptyStateDescription('Tambahkan tipe equipment HSSE (HIDRANT, VALVE, APAR, dll) beserta item checklist-nya.');
    }
}
