<?php

namespace App\Filament\Resources\HsseChecklistItems\Pages;

use App\Filament\Resources\HsseChecklistItems\HsseChecklistItemResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHsseChecklistItem extends EditRecord
{
    protected static string $resource = HsseChecklistItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
