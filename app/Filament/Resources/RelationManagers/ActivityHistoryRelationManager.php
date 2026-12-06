<?php

namespace App\Filament\Resources\RelationManagers;

use App\Models\AuditLog;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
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
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('event')
                    ->label('Aksi')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => AuditLog::EVENTS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'info',
                        'deleted' => 'danger',
                        'restored' => 'warning',
                        'force_deleted' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('user_name')
                    ->label('Oleh')
                    ->placeholder('Sistem'),
                TextColumn::make('changed_fields')
                    ->label('Field berubah')
                    ->state(fn (AuditLog $record): string => implode(', ', $record->changed_fields ?? []))
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('event')
                    ->label('Aksi')
                    ->options(AuditLog::EVENTS),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Lihat perubahan')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading('Detail Perubahan')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (AuditLog $record) => view('filament.audit-log-diff', [
                        'log' => $record,
                    ])),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Belum ada aktivitas')
            ->emptyStateDescription('Perubahan pada record ini akan tercatat di sini.');
    }
}
