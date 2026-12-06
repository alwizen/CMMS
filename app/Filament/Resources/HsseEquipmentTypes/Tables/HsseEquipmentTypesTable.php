<?php

namespace App\Filament\Resources\HsseEquipmentTypes\Tables;

use App\Filament\Resources\HsseEquipmentTypes\RelationManagers\HsseEquipmentRelationManager;
use App\Filament\Support\SoftDeleteActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Guava\FilamentModalRelationManagers\Actions\RelationManagerAction;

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
                SoftDeleteActions::trashedFilter(),
                TernaryFilter::make('is_active')->label('Status Aktif'),
            ])
            ->recordActions([
                ActionGroup::make([
                    RelationManagerAction::make('equipment-relation-manager')
                        ->label('Lihat Equipment')
                        ->icon(Heroicon::OutlinedListBullet)
                        ->compact()
                        ->modalWidth('7xl')
                        ->relationManager(HsseEquipmentRelationManager::class),
                    EditAction::make(),
                    ...SoftDeleteActions::recordActions(),
                ])
                    ->icon('heroicon-o-adjustments-horizontal'),
            ])
            ->toolbarActions([
                ...SoftDeleteActions::toolbarActions(),
            ])
            ->emptyStateHeading('Belum ada tipe equipment HSSE')
            ->emptyStateDescription('Tambahkan tipe equipment HSSE (HIDRANT, VALVE, APAR, dll) beserta item checklist-nya.');
    }
}
