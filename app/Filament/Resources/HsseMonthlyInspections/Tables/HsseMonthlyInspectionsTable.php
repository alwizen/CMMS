<?php

namespace App\Filament\Resources\HsseMonthlyInspections\Tables;

use App\Filament\Support\SoftDeleteActions;
use App\Models\HsseMonthlyInspection;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

class HsseMonthlyInspectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('period', 'desc')
            ->paginated([12, 24, 48])
            ->columns([
                TextColumn::make('inspection_number')
                    ->label('No. Inspection')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('period')
                    ->label('Periode')
                    ->formatStateUsing(fn (string $state): string => Carbon::createFromFormat('Y-m', $state)->translatedFormat('F Y'))
                    ->sortable(),
                TextColumn::make('progress')
                    ->label('Progres')
                    ->state(fn (HsseMonthlyInspection $record): string => $record->filledItemsCount().' / '.$record->totalItemsCount())
                    ->badge()
                    ->color(fn (HsseMonthlyInspection $record): string => $record->isFullyFilled() ? 'success' : 'warning'),
                TextColumn::make('approval_status')
                    ->label('Review SPV HSSE')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => HsseMonthlyInspection::APPROVAL_STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        HsseMonthlyInspection::APPROVAL_APPROVED => 'success',
                        HsseMonthlyInspection::APPROVAL_REJECTED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('final_approval_status')
                    ->label('Approval FTM')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => HsseMonthlyInspection::FINAL_APPROVAL_STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        HsseMonthlyInspection::APPROVAL_APPROVED => 'success',
                        HsseMonthlyInspection::APPROVAL_REJECTED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('generatedBy.name')
                    ->label('Dibuat Oleh')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SoftDeleteActions::trashedFilter(),
                SelectFilter::make('approval_status')
                    ->label('Review SPV HSSE')
                    ->options(HsseMonthlyInspection::APPROVAL_STATUSES),
                SelectFilter::make('final_approval_status')
                    ->label('Approval FTM')
                    ->options(HsseMonthlyInspection::FINAL_APPROVAL_STATUSES),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    ...SoftDeleteActions::recordActions(),
                ])
                    ->icon('heroicon-o-adjustments-horizontal'),
            ])
            ->toolbarActions([
                ...SoftDeleteActions::toolbarActions(),
            ])
            ->emptyStateHeading('Belum ada inspection bulanan')
            ->emptyStateDescription('Gunakan tombol "Generate Inspection" untuk membuat inspection periode berjalan.');
    }
}
