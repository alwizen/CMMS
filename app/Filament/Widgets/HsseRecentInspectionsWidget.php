<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\HsseMonthlyInspections\HsseMonthlyInspectionResource;
use App\Models\HsseMonthlyInspection;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Carbon;

class HsseRecentInspectionsWidget extends BaseWidget
{
    protected static ?string $heading = 'Inspection Bulanan Terbaru';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                HsseMonthlyInspection::query()
                    ->withProgressCounts()
                    ->latest('period')
                    ->limit(12)
            )
            ->columns([
                Tables\Columns\TextColumn::make('inspection_number')
                    ->label('No. Inspection')
                    ->searchable(),
                Tables\Columns\TextColumn::make('period')
                    ->label('Periode')
                    ->formatStateUsing(fn (string $state): string => Carbon::createFromFormat('Y-m', $state)->translatedFormat('F Y'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('progress')
                    ->label('Progres')
                    ->state(fn (HsseMonthlyInspection $record): string => $record->filledItemsCount().' / '.$record->totalItemsCount())
                    ->badge()
                    ->color(fn (HsseMonthlyInspection $record): string => $record->isFullyFilled() ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('status_overall')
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
                Action::make('view')
                    ->label('Lihat')
                    ->icon('heroicon-o-eye')
                    ->url(fn (HsseMonthlyInspection $record): string => HsseMonthlyInspectionResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
