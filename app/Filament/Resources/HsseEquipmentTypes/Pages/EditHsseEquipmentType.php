<?php

namespace App\Filament\Resources\HsseEquipmentTypes\Pages;

use App\Filament\Resources\HsseEquipmentTypes\HsseEquipmentTypeResource;
use App\Filament\Support\SoftDeleteActions;
use App\Support\Code;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHsseEquipmentType extends EditRecord
{
    protected static string $resource = HsseEquipmentTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ...SoftDeleteActions::restoreActions(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (blank($data['code'] ?? null)) {
            $data['code'] = Code::fromName($data['name'] ?? null);
        }

        return $data;
    }
}
