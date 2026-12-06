<?php

namespace App\Filament\Resources\HousekeepingManpowers\Pages;

use App\Filament\Resources\HousekeepingManpowers\HousekeepingManpowerResource;
use App\Filament\Support\SoftDeleteActions;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHousekeepingManpower extends EditRecord
{
    protected static string $resource = HousekeepingManpowerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ...SoftDeleteActions::restoreActions(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
