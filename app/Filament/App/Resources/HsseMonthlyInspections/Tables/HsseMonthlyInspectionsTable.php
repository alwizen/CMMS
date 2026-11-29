<?php

namespace App\Filament\App\Resources\HsseMonthlyInspections\Tables;

use App\Models\HsseMonthlyInspection;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

class HsseMonthlyInspectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('period', 'desc')
            ->columns([
                TextColumn::make('period')
                    ->label('Periode')
                    ->formatStateUsing(fn (string $state): string => Carbon::createFromFormat('Y-m', $state)->translatedFormat('F Y'))
                    ->sortable(),
                TextColumn::make('inspection_number')
                    ->label('No. Inspection')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('progress')
                    ->label('Progres')
                    ->state(fn (HsseMonthlyInspection $record): string => $record->filledItemsCount().' / '.$record->totalItemsCount())
                    ->badge()
                    ->color(fn (HsseMonthlyInspection $record): string => $record->isFullyFilled() ? 'success' : 'warning'),
                TextColumn::make('status_overall')
                    ->label('Status')
                    ->state(fn (HsseMonthlyInspection $record): string => $record->overallStatus())
                    ->badge()
                    ->color(fn (HsseMonthlyInspection $record): string => match ($record->overallStatus()) {
                        'Selesai' => 'success',
                        'Ditolak FTM', 'Ditolak SPV HSSE' => 'danger',
                        'Menunggu FTM' => 'info',
                        default => 'warning',
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->emptyStateHeading('Belum ada inspection bulanan')
            ->emptyStateDescription('Inspection dibuat oleh SPV HSSE setiap awal bulan.');
    }
}
