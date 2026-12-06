<?php

namespace App\Filament\Resources\HsseEquipmentTypes\RelationManagers;

use App\Models\Regu;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HsseEquipmentRelationManager extends RelationManager
{
    protected static string $relationship = 'equipment';

    protected static ?string $title = 'Equipment HSSE';

    protected static ?string $modelLabel = 'equipment HSSE';

    protected static bool $isLazy = false;

    /**
     * Daftar equipment hanya untuk dilihat. Akses sudah dibatasi oleh resource
     * induk (tipe equipment HSSE), jadi lewati otorisasi per-relasi agar modal
     * tetap terbuka bagi pengelola master data.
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
                TextColumn::make('code')
                    ->label('Kode / Lokasi')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->limit(50)
                    ->tooltip(fn (?string $state): string => $state ?? '-')
                    ->placeholder('-'),
                TextColumn::make('area.name')
                    ->label('Area')
                    ->placeholder('-'),
                SelectColumn::make('regu_id')
                    ->label('Regu')
                    ->options(fn (): array => Regu::options())
                    ->placeholder('-')
                    ->rules(['nullable', 'integer', 'exists:regus,id']),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->defaultSort('code')
            ->emptyStateHeading('Belum ada equipment HSSE')
            ->emptyStateDescription('Tipe equipment HSSE ini belum memiliki equipment terdaftar.');
    }
}
