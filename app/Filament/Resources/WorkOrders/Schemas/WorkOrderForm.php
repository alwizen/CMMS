<?php

namespace App\Filament\Resources\WorkOrders\Schemas;

use App\Models\Activity;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\MaintenanceRequest;
use App\Models\User;
use App\Models\WorkOrder;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WorkOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('General Information')
                    ->schema([
                        TextInput::make('work_order_number')
                            ->label('Work Order Number')
                            ->disabled()
                            ->dehydrated(false),
                        Select::make('equipment_type_id')
                            ->label('Equipment Type')
                            ->options(EquipmentType::pluck('name', 'id'))
                            ->default(fn (?WorkOrder $record) => $record?->equipment?->equipment_type_id)
                            ->required()
                            ->placeholder('Select equipment type')
                            ->dehydrated(false)
                            ->reactive()
                            ->afterStateUpdated(function ($set) {
                                $set('equipment_id', null);
                                $set('interval', null);
                            }),
                        Select::make('equipment_id')
                            ->label('Equipment')
                            ->options(fn ($get) => Equipment::where('equipment_type_id', $get('equipment_type_id'))->pluck('tag_number', 'id'))
                            ->required()
                            ->placeholder('Select equipment')
                            ->visible(fn ($get) => filled($get('equipment_type_id'))),
                        Select::make('classification')
                            ->label('Classification')
                            ->options(WorkOrder::CLASSIFICATIONS)
                            ->required()
                            ->placeholder('Select classification'),
                        Select::make('interval')
                            ->label('Interval')
                            ->options(fn ($get) => Activity::query()
                                ->where('equipment_type_id', $get('equipment_type_id'))
                                ->whereNotNull('interval')
                                ->distinct()
                                ->pluck('interval')
                                ->mapWithKeys(fn ($interval) => [$interval => Activity::INTERVALS[$interval] ?? $interval]))
                            ->nullable()
                            ->placeholder('Select interval'),
                        Select::make('status')
                            ->label('Status')
                            ->options(WorkOrder::STATUSES)
                            ->default('Pending')
                            ->required()
                            ->placeholder('Select status'),
                    ])
                    ->columns(2),

                Section::make('Related Records')
                    ->schema([
                        Select::make('maintenance_request_id')
                            ->label('Maintenance Request')
                            ->options(MaintenanceRequest::pluck('request_number', 'id'))
                            ->nullable()
                            ->placeholder('Select maintenance request'),
                    ])
                    ->columns(2),

                Section::make('Personnel & Schedule')
                    ->schema([
                        Select::make('issued_by')
                            ->label('Issued By')
                            ->options(User::pluck('name', 'id'))
                            ->default(fn () => auth()->id())
                            ->required()
                            ->placeholder('Select issuer'),
                        Select::make('fungsi')
                            ->label('Fungsi')
                            ->options(User::FUNGSI)
                            ->searchable()
                            ->nullable()
                            ->placeholder('Pilih fungsi')
                            ->helperText('WO dibagikan ke semua user pada fungsi ini.'),
                        Select::make('technician_coordinator_id')
                            ->label('Performed By')
                            ->options(User::technicianCoordinatorOptions())
                            ->searchable()
                            ->nullable()
                            ->hidden()
                            ->placeholder('Terisi otomatis saat mulai dikerjakan')
                            ->helperText('Diisi otomatis oleh user yang memulai pengerjaan.'),
                        DateTimePicker::make('start_at')
                            ->label('Start At')
                            ->required(),
                        DateTimePicker::make('finish_at')
                            ->label('Finish At')
                            ->nullable(),
                        Textarea::make('note')
                            ->label('Note')
                            ->nullable()
                            ->placeholder('Enter work order notes...'),
                    ])
                    ->columns(2),
            ]);
    }
}
