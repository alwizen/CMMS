<?php

namespace App\Filament\Resources\HsseChecklistItems\Tables;

use App\Models\HsseChecklistItem;
use App\Models\HsseEquipmentType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class HsseChecklistItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('equipmentType.name')
                    ->label('Tipe Equipment')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Nama Item')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => HsseChecklistItem::TYPES[$state] ?? ucfirst(str_replace('_', ' ', $state))),
                TextColumn::make('answer_type')
                    ->label('Tipe Jawaban')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'quantitative' ? 'info' : 'gray')
                    ->formatStateUsing(fn (string $state): string => HsseChecklistItem::ANSWER_TYPES[$state] ?? ucfirst($state)),
                TextColumn::make('optimum')
                    ->label('Optimum')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('minimum')
                    ->label('Minimum')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('maximum')
                    ->label('Maximum')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('unit')
                    ->label('Satuan')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('hsse_equipment_type_id')
                    ->label('Tipe Equipment')
                    ->options(fn (): array => HsseEquipmentType::query()
                        ->orderBy('sort_order')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable(),
                SelectFilter::make('type')
                    ->label('Tipe')
                    ->options(HsseChecklistItem::TYPES),
                SelectFilter::make('answer_type')
                    ->label('Tipe Jawaban')
                    ->options(HsseChecklistItem::ANSWER_TYPES),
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
            ->emptyStateHeading('Belum ada item checklist HSSE')
            ->emptyStateDescription('Tambahkan item checklist (mis. RETAKAN, KOROSI, CAT) beserta tipe dan tipe jawabannya, atau import lewat CSV.');
    }
}
