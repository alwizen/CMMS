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
use Filament\Forms\Components\TextInput;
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
                    ->schema($this->resultFields(null))
                    ->columns(2),
            ]);
    }

    /**
     * Field jawaban menyesuaikan tipe checklist item: skala 0/1/4 untuk
     * kualitatif, isian angka (+ satuan & ambang) untuk kuantitatif.
     *
     * @return array<int, mixed>
     */
    protected function resultFields(?HsseInspectionItem $record): array
    {
        $answerFields = $record?->isQuantitative()
            ? $this->quantitativeFields($record)
            : $this->qualitativeFields();

        return [
            ...$answerFields,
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
        ];
    }

    /**
     * @return array<int, mixed>
     */
    protected function quantitativeFields(HsseInspectionItem $record): array
    {
        $unit = $record->checklistItem?->unit;
        $threshold = $this->thresholdText($record->checklistItem);

        return [
            TextInput::make('as_found')
                ->label('As Found (sebelum)')
                ->numeric()
                ->nullable()
                ->suffix($unit)
                ->helperText($threshold),
            TextInput::make('as_left')
                ->label('As Left (sesudah)')
                ->numeric()
                ->nullable()
                ->suffix($unit)
                ->helperText($threshold),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    protected function qualitativeFields(): array
    {
        return [
            Select::make('as_found')
                ->label('As Found (sebelum)')
                ->options(HsseChecklistItem::scaleOptions())
                ->nullable(),
            Select::make('as_left')
                ->label('As Left (sesudah)')
                ->options(HsseChecklistItem::scaleOptions())
                ->nullable(),
        ];
    }

    protected function thresholdText(?HsseChecklistItem $item): ?string
    {
        if ($item === null) {
            return null;
        }

        $parts = array_filter([
            $item->optimum !== null ? 'Optimum '.$item->optimum : null,
            $item->minimum !== null ? 'Min '.$item->minimum : null,
            $item->maximum !== null ? 'Max '.$item->maximum : null,
        ]);

        return $parts === [] ? null : implode(' • ', $parts);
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
                    ->formatStateUsing(fn (?string $state, HsseInspectionItem $record): string => $this->answerLabel($state, $record))
                    ->color(fn (?string $state, HsseInspectionItem $record): string => $this->answerColor($state, $record)),
                TextColumn::make('as_left')
                    ->label('As Left')
                    ->badge()
                    ->formatStateUsing(fn (?string $state, HsseInspectionItem $record): string => $this->answerLabel($state, $record))
                    ->color(fn (?string $state, HsseInspectionItem $record): string => $this->answerColor($state, $record)),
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
                    ->schema(fn (HsseInspectionItem $record): array => [
                        Section::make('Hasil Pemeriksaan')
                            ->schema($this->resultFields($record))
                            ->columns(2),
                    ])
                    ->after(function (): void {
                        Notification::make()
                            ->title('Checklist disimpan')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    protected function answerLabel(?string $state, HsseInspectionItem $record): string
    {
        if ($record->isQuantitative()) {
            if (blank($state)) {
                return '-';
            }

            $unit = $record->checklistItem?->unit;

            return blank($unit) ? $state : $state.' '.$unit;
        }

        return $state ?? '-';
    }

    protected function answerColor(?string $state, HsseInspectionItem $record): string
    {
        if ($record->isQuantitative()) {
            if (blank($state)) {
                return 'gray';
            }

            return $record->isValueAbnormal($state) ? 'danger' : 'success';
        }

        return $this->scaleColor($state);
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
