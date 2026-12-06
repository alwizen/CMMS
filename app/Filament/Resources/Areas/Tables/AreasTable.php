<?php

namespace App\Filament\Resources\Areas\Tables;

use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Support\SoftDeleteActions;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AreasTable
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
                TextColumn::make('company.name')
                    ->label('Company')
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Description')
                    ->limit(50),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SoftDeleteActions::trashedFilter(),
                SelectFilter::make('company_id')
                    ->label('Company')
                    ->relationship('company', 'name'),
                TernaryFilter::make('is_active')
                    ->label('Status'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('view_equipment')
                        ->label('Lihat Equipment')
                        ->icon('heroicon-m-wrench-screwdriver')
                        ->url(fn ($record) => AreaResource::getUrl('equipment', ['record' => $record], shouldGuessMissingParameters: true)),
                    ...SoftDeleteActions::recordActions(),
                ])
                    ->icon('heroicon-o-adjustments-horizontal'),
            ])
            ->toolbarActions([
                ...SoftDeleteActions::toolbarActions(),
            ]);
    }
}
