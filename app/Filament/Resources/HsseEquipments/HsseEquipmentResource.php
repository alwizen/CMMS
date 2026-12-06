<?php

namespace App\Filament\Resources\HsseEquipments;

use App\Filament\Concerns\GloballySearchable;
use App\Filament\Concerns\SoftDeletableResource;
use App\Filament\Resources\HsseEquipments\Pages\CreateHsseEquipment;
use App\Filament\Resources\HsseEquipments\Pages\EditHsseEquipment;
use App\Filament\Resources\HsseEquipments\Pages\ListHsseEquipments;
use App\Filament\Resources\HsseEquipments\Schemas\HsseEquipmentForm;
use App\Filament\Resources\HsseEquipments\Tables\HsseEquipmentsTable;
use App\Models\HsseEquipment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HsseEquipmentResource extends Resource
{
    use GloballySearchable;
    use SoftDeletableResource;

    protected static ?string $model = HsseEquipment::class;

    protected static ?string $slug = 'hsse-equipments';

    protected static ?string $navigationLabel = 'Equipment HSSE';

    protected static ?string $modelLabel = 'Equipment HSSE';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static string|UnitEnum|null $navigationGroup = 'HSSE';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return HsseEquipmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HsseEquipmentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHsseEquipments::route('/'),
            'create' => CreateHsseEquipment::route('/create'),
            'edit' => EditHsseEquipment::route('/{record}/edit'),
        ];
    }
}
