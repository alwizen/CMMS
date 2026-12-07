<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Concerns\GloballySearchable;
use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Support\AuditLogTable;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Resource global untuk melihat seluruh perubahan data yang tercatat di
 * audit_logs, lintas model. Read-only, khusus super admin.
 */
class AuditLogResource extends Resource
{
    use GloballySearchable;

    protected static ?string $model = AuditLog::class;

    protected static ?string $navigationLabel = 'Aktivitas Perubahan';

    protected static ?string $modelLabel = 'Aktivitas Perubahan';

    protected static ?string $pluralModelLabel = 'Aktivitas Perubahan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->hasRole('super_admin');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return AuditLogTable::configure($table, withRecord: true)
            ->emptyStateHeading('Belum ada aktivitas')
            ->emptyStateDescription('Setiap perubahan pada data akan tercatat di sini.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
        ];
    }
}
