<?php

namespace App\Filament\Resources\EquipmentTypes\Tables;

use App\Filament\Resources\EquipmentTypes\RelationManagers\EquipmentRelationManager;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Guava\FilamentModalRelationManagers\Actions\RelationManagerAction;

class EquipmentTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('no')
                    ->label('No')
                    ->rowIndex()
                    ->alignCenter()
                    ->width(1)
                    ->grow(false),
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('fungsi')
                    ->label('Fungsi')
                    ->badge()
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('equipment_count')
                    ->label('Total Equipment')
                    ->counts('equipment')
                    ->sortable(),
                IconColumn::make('status')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('status')
                    ->label('Status'),
            ])
            ->recordActions([
                RelationManagerAction::make('equipment-relation-manager')
                    ->label('List Equipment')
                    ->icon(Heroicon::OutlinedListBullet)
                    ->compact()
                    ->modalWidth('7xl')
                    ->relationManager(EquipmentRelationManager::class),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
