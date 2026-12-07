<?php

namespace App\Filament\Resources\RelationManagers;

use App\Filament\Support\AuditLogTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

/**
 * Tab "Riwayat Aktivitas" untuk record yang memakai trait LogsActivity.
 * Satu relation manager dipakai ulang karena semua model memakai relasi
 * `auditLogs`.
 */
class ActivityHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'auditLogs';

    protected static ?string $title = 'Riwayat Aktivitas';

    protected static bool $isLazy = false;

    public function table(Table $table): Table
    {
        return AuditLogTable::configure($table)
            ->emptyStateHeading('Belum ada aktivitas')
            ->emptyStateDescription('Perubahan pada record ini akan tercatat di sini.');
    }
}
