<?php

namespace App\Filament\Resources\HsseEquipmentTypes\Pages;

use App\Filament\Imports\HsseEquipmentTypeImporter;
use App\Filament\Resources\HsseEquipmentTypes\HsseEquipmentTypeResource;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;

class ListHsseEquipmentTypes extends ListRecords
{
    protected static string $resource = HsseEquipmentTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make()
                ->label('Import CSV')
                ->importer(HsseEquipmentTypeImporter::class),
            CreateAction::make(),
        ];
    }
}
