<?php

namespace App\Filament\App\Resources\HsseMonthlyInspections\RelationManagers;

use App\Models\HsseChecklistItem;
use App\Models\HsseEquipmentType;
use App\Models\HsseInspectionItem;
use App\Support\HsseVisibility;
use App\Support\ImageCompressor;
use App\Support\Media;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengisian checklist inspection HSSE oleh petugas (sesuai regu).
 */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Checklist Inspection';

    protected static ?string $modelLabel = 'item checklist';

    protected static bool $isLazy = false;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return HsseVisibility::canViewInspection($ownerRecord, auth()->user());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Hasil Pemeriksaan')
                    ->description('Pilih skala 0/1/4 untuk kondisi sebelum (As Found) dan sesudah (As Left).')
                    ->schema([
                        Select::make('as_found')
                            ->label('As Found (sebelum)')
                            ->options(HsseChecklistItem::scaleOptions())
                            ->nullable(),
                        Select::make('as_left')
                            ->label('As Left (sesudah)')
                            ->options(HsseChecklistItem::scaleOptions())
                            ->nullable(),
                        Textarea::make('note')
                            ->label('Keterangan')
                            ->nullable()
                            ->columnSpanFull(),
                        FileUpload::make('photos')
                            ->label('Foto Dokumentasi (opsional, maks. 3)')
                            ->multiple()
                            ->maxFiles(3)
                            ->image()
                            ->disk(Media::disk())
                            ->directory('hsse-inspection-items')
                            ->saveUploadedFileUsing(ImageCompressor::storeFilamentUpload(...))
                            ->reorderable()
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => HsseVisibility::scopeItems($query, auth()->user()))
            ->defaultSort('id')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('equipment.code')
                    ->label('Equipment')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('checklistItem.name')
                    ->label('Item')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('as_found')
                    ->label('As Found')
                    ->badge()
                    ->color(fn (?string $state): string => $this->scaleColor($state)),
                TextColumn::make('as_left')
                    ->label('As Left')
                    ->badge()
                    ->color(fn (?string $state): string => $this->scaleColor($state)),
                TextColumn::make('photos')
                    ->label('Foto')
                    ->badge()
                    ->state(fn (HsseInspectionItem $record): string => count($record->photos ?? []).' foto')
                    ->color(fn (HsseInspectionItem $record): string => count($record->photos ?? []) > 0 ? 'success' : 'gray'),
                TextColumn::make('note')
                    ->label('Keterangan')
                    ->limit(30)
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('hsse_equipment_type')
                    ->label('Tipe Equipment')
                    ->options(fn (): array => HsseEquipmentType::query()
                        ->orderBy('sort_order')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('equipment', fn (Builder $q) => $q->where('hsse_equipment_type_id', $data['value']))
                        : $query),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Isi')
                    ->visible(fn (HsseInspectionItem $record): bool => HsseVisibility::canFillItem($record, auth()->user()))
                    ->after(function (): void {
                        Notification::make()
                            ->title('Checklist disimpan')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    protected function scaleColor(?string $state): string
    {
        return match ($state) {
            '0' => 'gray',
            '1' => 'success',
            '4' => 'danger',
            default => 'gray',
        };
    }
}
