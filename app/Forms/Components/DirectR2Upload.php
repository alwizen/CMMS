<?php

namespace App\Forms\Components;

use App\Support\Documents\DocumentStorage;
use Filament\Forms\Components\Field;
use Illuminate\Support\Facades\URL;

class DirectR2Upload extends Field
{
    protected string $view = 'forms.components.direct-r2-upload';

    protected function setUp(): void
    {
        parent::setUp();

        $this->dehydrated(true);
    }

    public function getMaxSizeBytes(): int
    {
        return DocumentStorage::maxBytes();
    }

    public function getMaxSizeMb(): int
    {
        return (int) round($this->getMaxSizeBytes() / 1024 / 1024);
    }

    public function getUploadUrl(): string
    {
        return route('documents.upload-url');
    }

    /**
     * @return array<int, string>
     */
    public function getExtensions(): array
    {
        return DocumentStorage::extensions();
    }

    public function getAccept(): string
    {
        return implode(',', array_map(
            fn (string $extension): string => '.'.$extension,
            $this->getExtensions(),
        ));
    }

    public function getExistingFileName(): ?string
    {
        $path = $this->getState();

        return blank($path) ? null : basename((string) $path);
    }

    public function getExistingFileUrl(): ?string
    {
        $record = $this->getRecord();

        if (blank($record?->getKey()) || blank($record->file_path)) {
            return null;
        }

        return URL::temporarySignedRoute(
            'documents.file',
            now()->addMinutes(30),
            ['document' => $record->getKey()],
        );
    }
}
