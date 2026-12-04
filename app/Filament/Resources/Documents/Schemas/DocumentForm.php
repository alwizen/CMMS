<?php

namespace App\Filament\Resources\Documents\Schemas;

use App\Forms\Components\DirectR2Upload;
use App\Models\Document;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Support\Documents\DocumentStorage;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Document Information')
                    ->schema([
                        Select::make('document_type')
                            ->label('Document Type')
                            ->options(Document::TYPES)
                            ->required()
                            ->live()
                            ->placeholder('Select document type'),
                        TextInput::make('title')
                            ->label('Title')
                            ->required()
                            ->maxLength(150)
                            ->placeholder('e.g., Pump Calibration Certificate'),
                        Select::make('equipment_type_id')
                            ->label('Equipment Type')
                            ->options(EquipmentType::pluck('name', 'id'))
                            ->searchable()
                            ->nullable()
                            ->live()
                            ->placeholder('Select equipment type (optional)')
                            ->afterStateUpdated(fn (Set $set) => $set('equipment_id', null))
                            ->dehydrated(false)
                            ->afterStateHydrated(function (Select $component, $record): void {
                                $component->state($record?->equipment?->equipment_type_id);
                            }),
                        Select::make('equipment_id')
                            ->label('Equipment')
                            ->options(fn (Get $get) => Equipment::query()
                                ->where('equipment_type_id', $get('equipment_type_id'))
                                ->pluck('tag_number', 'id'))
                            ->searchable()
                            ->nullable()
                            ->visible(fn (Get $get): bool => filled($get('equipment_type_id')))
                            ->placeholder('Select equipment (optional)'),
                        TextInput::make('revision')
                            ->label('Revision')
                            ->nullable()
                            ->placeholder('e.g., Rev. 02'),
                        TextInput::make('issuer')
                            ->label('Issuer')
                            ->nullable()
                            ->placeholder('e.g., PT Surveyor Indonesia'),
                    ])
                    ->columns(2),

                Section::make('Validity')
                    ->schema([
                        DatePicker::make('issue_date')
                            ->label('Issue Date')
                            ->nullable(),
                        DatePicker::make('expiry_date')
                            ->label('Expiry Date')
                            ->nullable()
                            ->required(fn (Get $get): bool => in_array($get('document_type'), Document::EXPIRABLE_TYPES, true))
                            ->helperText('Required for certification and inspection report documents.'),
                    ])
                    ->columns(2),

                Section::make('File & Notes')
                    ->schema([
                        DirectR2Upload::make('file_path')
                            ->label('Document File')
                            ->rules(fn (): array => [
                                function (string $attribute, mixed $value, Closure $fail): void {
                                    if (blank($value)) {
                                        return;
                                    }

                                    $error = DocumentStorage::validationError((string) $value);

                                    if ($error !== null) {
                                        $fail($error);
                                    }
                                },
                            ])
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Description')
                            ->nullable()
                            ->placeholder('Enter document description or notes...')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
