<?php

namespace App\Filament\Resources\EquipmentTypes\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class EquipmentRelationManager extends RelationManager
{
    protected static string $relationship = 'equipment';

    protected static ?string $title = 'Equipment';

    protected static ?string $modelLabel = 'equipment';

    protected static bool $isLazy = false;

    /**
     * Daftar equipment hanya untuk dilihat. Akses sudah dibatasi oleh resource
     * induk (tipe equipment), jadi lewati otorisasi per-relasi agar modal tetap
     * terbuka bagi pengelola master data.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        static::skipAuthorization();

        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->paginated([25, 50, 100, 250])
            ->columns([
                TextColumn::make('no')
                    ->label('No')
                    ->rowIndex()
                    ->alignCenter()
                    ->width(1)
                    ->grow(false),
                TextColumn::make('tag_number')
                    ->label('Tag Number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('pm_tag')
                    ->label('PM Tag')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('description')
                    ->label('Description')
                    ->limit(50)
                    ->tooltip(fn (?string $state): string => $state ?? '-')
                    ->placeholder('-'),
                TextColumn::make('area.name')
                    ->label('Area')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'gray',
                        'retired' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('criticality')
                    ->label('Criticality')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'low' => 'gray',
                        'medium' => 'warning',
                        'high' => 'danger',
                        'critical' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('tag_number')
            ->emptyStateHeading('Belum ada equipment')
            ->emptyStateDescription('Tipe equipment ini belum memiliki equipment terdaftar.');
    }
}
