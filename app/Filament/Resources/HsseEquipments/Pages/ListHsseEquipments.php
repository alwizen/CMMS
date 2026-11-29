<?php

namespace App\Filament\Resources\HsseEquipments\Pages;

use App\Filament\Imports\HsseEquipmentImporter;
use App\Filament\Resources\HsseEquipments\HsseEquipmentResource;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;

class ListHsseEquipments extends ListRecords
{
    protected static string $resource = HsseEquipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make()
                ->label('Import CSV')
                ->importer(HsseEquipmentImporter::class),
            CreateAction::make(),
        ];
    }
}
