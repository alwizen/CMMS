<?php

namespace App\Filament\Resources\EquipmentTypes\Tables;

use App\Filament\Resources\EquipmentTypes\RelationManagers\EquipmentRelationManager;
use App\Filament\Support\SoftDeleteActions;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SelectColumn;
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
                SelectColumn::make('fungsi')
                    ->label('Fungsi')
                    ->options(User::FUNGSI)
                    ->placeholder('-')
                    ->rules(['nullable', 'string'])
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
                SoftDeleteActions::trashedFilter(),
                TernaryFilter::make('status')
                    ->label('Status'),
            ])
            ->recordActions([
                ActionGroup::make([
                    RelationManagerAction::make('equipment-relation-manager')
                        ->label('List Equipment')
                        ->icon(Heroicon::OutlinedListBullet)
                        ->compact()
                        ->modalWidth('7xl')
                        ->relationManager(EquipmentRelationManager::class),
                    EditAction::make(),
                    ...SoftDeleteActions::recordActions(),
                ])
                    ->icon('heroicon-o-adjustments-horizontal'),
            ])
            ->toolbarActions([
                ...SoftDeleteActions::toolbarActions(),
            ]);
    }
}
