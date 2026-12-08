<?php

namespace App\Filament\Resources\HsseEquipmentTypes\RelationManagers;

use App\Models\HsseChecklistItem;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ChecklistItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'checklistItems';

    protected static ?string $title = 'Item Checklist';

    protected static ?string $modelLabel = 'item checklist';

    protected static bool $isLazy = false;

    /**
     * Item checklist dikelola bersama tipe equipment-nya. Akses sudah dibatasi
     * oleh resource induk, jadi lewati otorisasi per-aksi agar tombol
     * tambah/ubah/hapus selalu tersedia bagi pengelola master data.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        static::skipAuthorization();

        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Item')
                    ->required()
                    ->placeholder('e.g., RETAKAN, KOROSI, CAT, GREASING'),
                Select::make('type')
                    ->label('Tipe')
                    ->options(HsseChecklistItem::TYPES)
                    ->default('inspection')
                    ->required(),
                Select::make('answer_type')
                    ->label('Tipe Jawaban')
                    ->options(HsseChecklistItem::ANSWER_TYPES)
                    ->default('qualitative')
                    ->required(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ])
            ->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Item')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => HsseChecklistItem::TYPES[$state] ?? ucfirst(str_replace('_', ' ', $state))),
                TextColumn::make('answer_type')
                    ->label('Tipe Jawaban')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => HsseChecklistItem::ANSWER_TYPES[$state] ?? ucfirst($state)),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada item checklist')
            ->emptyStateDescription('Tambahkan sub-kolom pemeriksaan sesuai form HSSE, mis. RETAKAN, KOROSI, CAT.');
    }
}
