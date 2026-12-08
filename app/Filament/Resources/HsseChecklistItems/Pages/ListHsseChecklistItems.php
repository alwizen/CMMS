<?php

namespace App\Filament\Resources\HsseChecklistItems\Pages;

use App\Filament\Imports\HsseChecklistItemImporter;
use App\Filament\Resources\HsseChecklistItems\HsseChecklistItemResource;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;

class ListHsseChecklistItems extends ListRecords
{
    protected static string $resource = HsseChecklistItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make()
                ->label('Import CSV')
                ->importer(HsseChecklistItemImporter::class),
            CreateAction::make(),
        ];
    }
}
