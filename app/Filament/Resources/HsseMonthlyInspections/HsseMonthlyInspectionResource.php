<?php

namespace App\Filament\Resources\HsseMonthlyInspections;

use App\Filament\Concerns\GloballySearchable;
use App\Filament\Concerns\SoftDeletableResource;
use App\Filament\Resources\HsseMonthlyInspections\Pages\ListHsseMonthlyInspections;
use App\Filament\Resources\HsseMonthlyInspections\Pages\ViewHsseMonthlyInspection;
use App\Filament\Resources\HsseMonthlyInspections\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\HsseMonthlyInspections\Schemas\HsseMonthlyInspectionInfolist;
use App\Filament\Resources\HsseMonthlyInspections\Tables\HsseMonthlyInspectionsTable;
use App\Filament\Resources\RelationManagers\ActivityHistoryRelationManager;
use App\Models\HsseMonthlyInspection;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class HsseMonthlyInspectionResource extends Resource
{
    use GloballySearchable;
    use SoftDeletableResource;

    protected static ?string $model = HsseMonthlyInspection::class;

    protected static ?string $navigationLabel = 'Inspection Bulanan';

    protected static ?string $modelLabel = 'Inspection Bulanan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'HSSE';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        // Inspection dibuat lewat aksi Generate (bulanan), bukan create manual.
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withProgressCounts();
    }

    public static function table(Table $table): Table
    {
        return HsseMonthlyInspectionsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return HsseMonthlyInspectionInfolist::configure($schema);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            ActivityHistoryRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHsseMonthlyInspections::route('/'),
            'view' => ViewHsseMonthlyInspection::route('/{record}'),
        ];
    }
}
