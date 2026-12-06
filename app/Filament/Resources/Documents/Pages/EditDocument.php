<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Filament\Support\SoftDeleteActions;
use App\Support\Documents\DocumentStorage;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDocument extends EditRecord
{
    protected static string $resource = DocumentResource::class;

    protected ?string $previousFilePath = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ...SoftDeleteActions::restoreActions(),
        ];
    }

    protected function beforeSave(): void
    {
        $this->previousFilePath = $this->getRecord()->file_path;
    }

    protected function afterSave(): void
    {
        $current = $this->getRecord()->file_path;

        if ($this->previousFilePath !== null && $this->previousFilePath !== $current) {
            DocumentStorage::delete($this->previousFilePath);
        }
    }
}
