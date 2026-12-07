<?php

namespace App\Filament\Support;

use App\Models\AuditLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Konfigurasi tabel riwayat aktivitas. Dipakai bersama oleh tab Riwayat
 * Aktivitas di resource dan resource global Aktivitas Perubahan.
 */
class AuditLogTable
{
    public static function configure(Table $table, bool $withRecord = false): Table
    {
        $columns = [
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
        ];

        if ($withRecord) {
            $columns[] = TextColumn::make('auditable_type')
                ->label('Record')
                ->state(fn (AuditLog $record): string => class_basename($record->auditable_type).' #'.$record->auditable_id)
                ->searchable(query: fn (Builder $query, string $search): Builder => $query
                    ->where(function (Builder $query) use ($search): void {
                        $query->where('auditable_type', 'like', "%{$search}%")
                            ->orWhere('auditable_id', 'like', "%{$search}%");
                    }));
        }

        $columns = array_merge($columns, [
            TextColumn::make('user_name')
                ->label('Oleh')
                ->placeholder('Sistem')
                ->searchable(),
            TextColumn::make('changed_fields')
                ->label('Field')
                ->state(fn (AuditLog $record): string => implode(', ', $record->changed_fields ?? []))
                ->limit(60)
                ->wrap(),
            TextColumn::make('old_values')
                ->label('Sebelum')
                ->state(fn (AuditLog $record): array => collect($record->diffRows())
                    ->map(fn (array $row): string => $row['old'] !== '' ? $row['old'] : '-')
                    ->all())
                ->listWithLineBreaks()
                ->wrap()
                ->placeholder('-'),
            TextColumn::make('new_values')
                ->label('Sesudah')
                ->state(fn (AuditLog $record): array => collect($record->diffRows())
                    ->map(fn (array $row): string => $row['new'] !== '' ? $row['new'] : '-')
                    ->all())
                ->listWithLineBreaks()
                ->wrap()
                ->placeholder('-'),
            TextColumn::make('ip_address')
                ->label('IP')
                ->placeholder('-')
                ->searchable(),
        ]);

        return $table
            ->columns($columns)
            ->filters([
                SelectFilter::make('event')
                    ->label('Aksi')
                    ->options(AuditLog::EVENTS),
                SelectFilter::make('auditable_type')
                    ->label('Tipe Record')
                    ->options(fn (): array => static::recordTypeOptions()),
            ])
            ->defaultSort('id', 'desc');
    }

    /**
     * @return array<string, string>
     */
    protected static function recordTypeOptions(): array
    {
        return AuditLog::query()
            ->select('auditable_type')
            ->distinct()
            ->pluck('auditable_type')
            ->mapWithKeys(fn (string $type): array => [$type => class_basename($type)])
            ->all();
    }
}
