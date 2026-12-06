<?php

namespace App\Filament\Resources\HsseEquipments\Pages;

use App\Filament\Resources\HsseEquipments\HsseEquipmentResource;
use App\Filament\Support\SoftDeleteActions;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHsseEquipment extends EditRecord
{
    protected static string $resource = HsseEquipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ...SoftDeleteActions::restoreActions(),
        ];
    }
}
