<?php

namespace App\Filament\Resources\HsseEquipments\Pages;

use App\Filament\Imports\HsseEquipmentImporter;
use App\Filament\Resources\HsseEquipments\HsseEquipmentResource;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Support\HsseMaintenanceEquipmentImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

class ListHsseEquipments extends ListRecords
{
    protected static string $resource = HsseEquipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make()
                ->label('Import CSV')
                ->importer(HsseEquipmentImporter::class),
            Action::make('importFromMaintenance')
                ->label('Import eqp MOS')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('primary')
                ->modalHeading('Import Equipment dari MOS')
                ->modalDescription('Pilih tipe equipment MOS lalu centang equipment yang akan disalin ke HSSE. Data tipe & equipment yang sudah ada akan diperbarui, bukan diduplikasi.')
                ->visible(fn (): bool => auth()->user()?->can('Create:HsseEquipment')
                    && auth()->user()?->can('Create:HsseEquipmentType'))
                ->schema([
                    Select::make('equipment_type_id')
                        ->label('Tipe Equipment (Maintenance)')
                        ->options(fn (): array => EquipmentType::query()
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('equipment_ids', [])),
                    CheckboxList::make('equipment_ids')
                        ->label('Equipment yang masuk HSSE')
                        ->options(fn (Get $get): array => Equipment::query()
                            ->where('equipment_type_id', $get('equipment_type_id'))
                            ->orderBy('tag_number')
                            ->pluck('tag_number', 'id')
                            ->all())
                        ->columns(2)
                        ->searchable()
                        ->bulkToggleable()
                        ->required()
                        ->visible(fn (Get $get): bool => filled($get('equipment_type_id')))
                        ->helperText('Centang equipment yang akan disalin ke HSSE.'),
                ])
                ->action(function (array $data): void {
                    $equipmentType = EquipmentType::find($data['equipment_type_id']);

                    if ($equipmentType === null) {
                        return;
                    }

                    $result = app(HsseMaintenanceEquipmentImporter::class)->import(
                        $equipmentType,
                        $data['equipment_ids'] ?? [],
                    );

                    Notification::make()
                        ->title('Import dari Maintenance selesai')
                        ->body("Tipe {$result['type']->name}: {$result['created']} equipment baru, {$result['updated']} diperbarui.")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
