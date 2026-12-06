<?php

namespace App\Filament\Resources\HsseEquipmentTypes;

use App\Filament\Concerns\GloballySearchable;
use App\Filament\Concerns\SoftDeletableResource;
use App\Filament\Resources\HsseEquipmentTypes\Pages\CreateHsseEquipmentType;
use App\Filament\Resources\HsseEquipmentTypes\Pages\EditHsseEquipmentType;
use App\Filament\Resources\HsseEquipmentTypes\Pages\ListHsseEquipmentTypes;
use App\Filament\Resources\HsseEquipmentTypes\RelationManagers\ChecklistItemsRelationManager;
use App\Filament\Resources\HsseEquipmentTypes\Schemas\HsseEquipmentTypeForm;
use App\Filament\Resources\HsseEquipmentTypes\Tables\HsseEquipmentTypesTable;
use App\Models\HsseEquipmentType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HsseEquipmentTypeResource extends Resource
{
    use GloballySearchable;
    use SoftDeletableResource;

    protected static ?string $model = HsseEquipmentType::class;

    protected static ?string $navigationLabel = 'Tipe Equipment HSSE';

    protected static ?string $modelLabel = 'Tipe Equipment HSSE';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'HSSE';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return HsseEquipmentTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HsseEquipmentTypesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ChecklistItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHsseEquipmentTypes::route('/'),
            'create' => CreateHsseEquipmentType::route('/create'),
            'edit' => EditHsseEquipmentType::route('/{record}/edit'),
        ];
    }
}
