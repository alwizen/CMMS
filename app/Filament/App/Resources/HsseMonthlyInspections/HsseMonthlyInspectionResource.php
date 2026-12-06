<?php

namespace App\Filament\App\Resources\HsseMonthlyInspections;

use App\Filament\App\Resources\HsseMonthlyInspections\Pages\ListHsseMonthlyInspections;
use App\Filament\App\Resources\HsseMonthlyInspections\Pages\ViewHsseMonthlyInspection;
use App\Filament\App\Resources\HsseMonthlyInspections\RelationManagers\ItemsRelationManager;
use App\Filament\App\Resources\HsseMonthlyInspections\Tables\HsseMonthlyInspectionsTable;
use App\Filament\Concerns\GloballySearchable;
use App\Filament\Resources\HsseMonthlyInspections\Schemas\HsseMonthlyInspectionInfolist;
use App\Models\HsseMonthlyInspection;
use App\Support\HsseVisibility;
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

    protected static ?string $model = HsseMonthlyInspection::class;

    protected static ?string $navigationLabel = 'Inspection Bulanan';

    protected static ?string $modelLabel = 'Inspection Bulanan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'HSSE';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canView($record): bool
    {
        return parent::canView($record)
            && $record instanceof HsseMonthlyInspection
            && HsseVisibility::canViewInspection($record, auth()->user());
    }

    public static function getEloquentQuery(): Builder
    {
        return HsseVisibility::scopeInspections(
            parent::getEloquentQuery()->withProgressCounts(),
            auth()->user(),
        );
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
