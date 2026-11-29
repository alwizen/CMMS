<?php

namespace App\Filament\App\Widgets;

use App\Filament\App\Resources\HsseMonthlyInspections\HsseMonthlyInspectionResource;
use App\Models\HsseMonthlyInspection;
use App\Support\HsseVisibility;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Carbon;

class FieldRecentHsseInspectionsWidget extends BaseWidget
{
    protected static ?string $heading = 'Inspection Bulanan';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('ViewAny:HsseMonthlyInspection');
    }

    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                HsseVisibility::scopeInspections(
                    HsseMonthlyInspection::query()->withProgressCounts()->latest('period')->limit(12),
                    auth()->user(),
                )
            )
            ->columns([
                Tables\Columns\TextColumn::make('period')
                    ->label('Periode')
                    ->formatStateUsing(fn (string $state): string => Carbon::createFromFormat('Y-m', $state)->translatedFormat('F Y')),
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
