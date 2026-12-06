<?php

namespace App\Filament\Resources\MaintenanceHistories\Tables;

use App\Filament\Support\SoftDeleteActions;
use App\Models\Area;
use App\Support\Downtime;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MaintenanceHistoriesTable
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
                TextColumn::make('work_order_number')
                    ->label('WO Number')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('equipment.tag_number')
                    ->label('Tag Number')
                    ->sortable(),
                TextColumn::make('equipment.equipmentType.name')
                    ->label('Equipment')
                    ->sortable(),
                TextColumn::make('classification')
                    ->label('Classification')
                    ->sortable(),
                TextColumn::make('maintenance_date')
                    ->label('Maintenance Date')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('performedBy.name')
                    ->label('Performed By')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->sortable(),
                TextColumn::make('duration_minutes')
                    ->label('Duration (min)')
                    ->toggleable(),
                TextColumn::make('downtime_minutes')
                    ->label('Downtime')
                    ->toggleable()
                    ->state(fn ($record): ?int => $record->downtimeMinutes())
                    ->formatStateUsing(fn ($state): string => Downtime::formatMinutes($state === null ? null : (int) $state))
                    ->placeholder('-')
                    ->tooltip(fn ($record): ?string => $record->downtimeStart() && $record->downtimeEnd()
                        ? $record->downtimeStart()->format('d M Y H:i').' → '.$record->downtimeEnd()->format('d M Y H:i')
                        : null),
            ])
            ->filters([
                SoftDeleteActions::trashedFilter(),
                SelectFilter::make('area_id')
                    ->label('Area')
                    ->options(fn (): array => Area::query()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value']),
                        fn (Builder $query) => $query->whereHas(
                            'equipment',
                            fn (Builder $equipmentQuery) => $equipmentQuery->where('area_id', $data['value']),
                        ),
                    )),
                SelectFilter::make('equipment_id')
                    ->label('Equipment')
                    ->relationship('equipment', 'tag_number'),
                SelectFilter::make('classification')
                    ->label('Classification')
                    ->options([
                        'preventive' => 'Preventive',
                        'corrective' => 'Corrective',
                    ]),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'completed' => 'Completed',
                        'in_progress' => 'In Progress',
                        'pending' => 'Pending',
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    // EditAction::make(),
                    ...SoftDeleteActions::recordActions(),
                ])
                    ->icon('heroicon-o-adjustments-horizontal'),
            ])
            ->toolbarActions([
                ...SoftDeleteActions::toolbarActions(),
            ]);
    }
}
