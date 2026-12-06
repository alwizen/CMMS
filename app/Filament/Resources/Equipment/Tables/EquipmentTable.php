<?php

namespace App\Filament\Resources\Equipment\Tables;

use App\Filament\Resources\Equipment\RelationManagers\MaintenanceHistoriesRelationManager;
use App\Filament\Support\SoftDeleteActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Guava\FilamentModalRelationManagers\Actions\RelationManagerAction;

class EquipmentTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->paginated([
                25,
                50,
                100,
            ])
            ->columns([
                TextColumn::make('no')
                    ->label('No')
                    ->rowIndex()
                    ->alignCenter()
                    ->width(1)
                    ->grow(false),
                TextColumn::make('tag_number')
                    ->label('Tag Number')
                    ->searchable(),
                TextColumn::make('pm_tag')
                    ->label('PM Tag')
                    ->searchable(),
                TextColumn::make('description')
                    ->label('Description')
                    ->limit(50)
                    ->tooltip(fn ($state): string => $state ?? '-'),
                TextColumn::make('area.name')
                    ->label('Area'),
                TextColumn::make('equipmentType.name')
                    ->label('Equipment Type')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'gray',
                        'retired' => 'danger',
                    }),
                TextColumn::make('criticality')
                    ->label('Criticality')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'low' => 'gray',
                        'medium' => 'warning',
                        'high' => 'danger',
                        'critical' => 'danger',
                    }),
            ])
            ->filters([
                SoftDeleteActions::trashedFilter(),
                SelectFilter::make('area_id')
                    ->label('Area')
                    ->relationship('area', 'name'),
                SelectFilter::make('equipment_type_id')
                    ->label('Equipment Type')
                    ->relationship('equipmentType', 'name'),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'retired' => 'Retired',
                    ]),
                SelectFilter::make('criticality')
                    ->label('Criticality')
                    ->options([
                        'low' => 'Low',
                        'medium' => 'Medium',
                        'high' => 'High',
                        'critical' => 'Critical',
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    RelationManagerAction::make('lesson-relation-manager')
                        ->label('View History')
                        ->icon(Heroicon::OutlinedClock)
                        ->compact()
                        ->relationManager(MaintenanceHistoriesRelationManager::class),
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
