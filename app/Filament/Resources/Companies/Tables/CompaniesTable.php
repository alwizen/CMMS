<?php

namespace App\Filament\Resources\Companies\Tables;

use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Support\SoftDeleteActions;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Description')
                    ->limit(50),
                // IconColumn::make('geofence')
                //     ->label('Geofence')
                //     ->icon(fn ($state) => $state ? 'heroicon-m-map-pin' : 'heroicon-o-exclamation-triangle')
                //     ->color(fn ($state) => $state ? 'success' : 'warning')
                //     ->tooltip(fn ($state) => $state ? 'Geofence terpasang' : 'Belum ada geofence — widget peta tidak tampil'),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SoftDeleteActions::trashedFilter(),
                TernaryFilter::make('is_active')
                    ->label('Status'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('view_areas')
                        ->label('Lihat Area')
                        ->icon('heroicon-m-map-pin')
                        ->url(fn ($record) => AreaResource::getUrl('index', [
                            'tableFilters' => [
                                'company_id' => ['value' => $record->id],
                            ],
                        ])),
                    ...SoftDeleteActions::recordActions(),
                ])
                    ->icon('heroicon-o-adjustments-horizontal'),
            ])
            ->toolbarActions([
                ...SoftDeleteActions::toolbarActions(),
            ]);
    }
}
