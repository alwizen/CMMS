<?php

namespace App\Filament\Resources\HsseMonthlyInspections\RelationManagers;

use App\Models\HsseChecklistItem;
use App\Models\HsseEquipmentType;
use App\Models\HsseInspectionItem;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Checklist Inspection';

    protected static ?string $modelLabel = 'item checklist';

    protected static bool $isLazy = false;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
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
        if ($record?->isQuantitative()) {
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
                Textarea::make('note')
                    ->label('Keterangan')
                    ->nullable()
                    ->columnSpanFull(),
            ];
        }

        return [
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
            ->defaultSort('id')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('equipment.equipmentType.name')
                    ->label('Tipe')
                    ->badge()
                    ->sortable(),
                TextColumn::make('equipment.code')
                    ->label('Equipment')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('checklistItem.name')
                    ->label('Item')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('regu.name')
                    ->label('Regu')
                    ->badge()
                    ->placeholder('-'),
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
                    ->query(fn ($query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('equipment', fn ($q) => $q->where('hsse_equipment_type_id', $data['value']))
                        : $query),
                SelectFilter::make('regu_id')
                    ->label('Regu')
                    ->relationship('regu', 'name'),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (HsseInspectionItem $record): bool => ! $record->inspection?->isFinalApproved())
                    ->schema(fn (HsseInspectionItem $record): array => [
                        Section::make('Hasil Pemeriksaan')
                            ->schema($this->resultFields($record))
                            ->columns(2),
                    ]),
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
