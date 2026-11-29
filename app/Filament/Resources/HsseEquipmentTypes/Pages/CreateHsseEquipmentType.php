<?php

namespace App\Filament\Resources\HsseEquipmentTypes\Pages;

use App\Filament\Resources\HsseEquipmentTypes\HsseEquipmentTypeResource;
use App\Support\Code;
use Filament\Resources\Pages\CreateRecord;

class CreateHsseEquipmentType extends CreateRecord
{
    protected static string $resource = HsseEquipmentTypeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (blank($data['code'] ?? null)) {
            $data['code'] = Code::fromName($data['name'] ?? null);
        }

        return $data;
    }
}
