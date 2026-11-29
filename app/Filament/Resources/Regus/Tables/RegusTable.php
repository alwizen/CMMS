<?php

namespace App\Filament\Resources\Regus\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class RegusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Regu')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label('Jumlah Anggota')
                    ->counts('users')
                    ->alignCenter(),
                TextColumn::make('hsse_equipment_count')
                    ->label('Equipment')
                    ->counts('hsseEquipment')
                    ->alignCenter(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Status Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada regu')
            ->emptyStateDescription('Tambahkan regu HSSE (A, B, C, D) lalu tetapkan anggotanya.');
    }
}
