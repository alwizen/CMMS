<?php

namespace App\Filament\Resources\Regus\Tables;

use App\Filament\Support\SoftDeleteActions;
use Filament\Actions\ActionGroup;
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
                SoftDeleteActions::trashedFilter(),
                TernaryFilter::make('is_active')->label('Status Aktif'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    ...SoftDeleteActions::recordActions(),
                ])
                    ->icon('heroicon-o-adjustments-horizontal'),
            ])
            ->toolbarActions([
                ...SoftDeleteActions::toolbarActions(),
            ])
            ->emptyStateHeading('Belum ada regu')
            ->emptyStateDescription('Tambahkan regu HSSE (A, B, C, D) lalu tetapkan anggotanya.');
    }
}
