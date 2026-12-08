<?php

namespace App\Filament\Resources\HsseChecklistItems;

use App\Filament\Concerns\GloballySearchable;
use App\Filament\Resources\HsseChecklistItems\Pages\CreateHsseChecklistItem;
use App\Filament\Resources\HsseChecklistItems\Pages\EditHsseChecklistItem;
use App\Filament\Resources\HsseChecklistItems\Pages\ListHsseChecklistItems;
use App\Filament\Resources\HsseChecklistItems\Schemas\HsseChecklistItemForm;
use App\Filament\Resources\HsseChecklistItems\Tables\HsseChecklistItemsTable;
use App\Models\HsseChecklistItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HsseChecklistItemResource extends Resource
{
    use GloballySearchable;

    protected static ?string $model = HsseChecklistItem::class;

    protected static ?string $slug = 'hsse-checklist-items';

    protected static ?string $navigationLabel = 'Item Checklist HSSE';

    protected static ?string $modelLabel = 'Item Checklist HSSE';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'HSSE';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return HsseChecklistItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HsseChecklistItemsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHsseChecklistItems::route('/'),
            'create' => CreateHsseChecklistItem::route('/create'),
            'edit' => EditHsseChecklistItem::route('/{record}/edit'),
        ];
    }
}
