<?php

namespace App\Filament\Resources\Regus\RelationManagers;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Anggota regu HSSE. Semua anggota boleh mengisi checklist equipment regu ini.
 *
 * Relasi `users` adalah HasMany (user memiliki `regu_id`), sehingga
 * penambahan/penghapusan anggota dilakukan dengan mengubah `regu_id` user,
 * bukan Attach/Detach (yang khusus BelongsToMany).
 */
class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $title = 'Anggota Regu';

    protected static ?string $modelLabel = 'anggota';

    protected static bool $isLazy = false;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        static::skipAuthorization();

        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee_number')
                    ->label('NIK')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('fungsi')
                    ->label('Fungsi')
                    ->badge()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge()
                    ->placeholder('-'),
            ])
            ->headerActions([
                Action::make('addMember')
                    ->label('Tambah Anggota')
                    ->icon('heroicon-o-user-plus')
                    ->color('primary')
                    ->modalHeading('Tambah Anggota Regu')
                    ->modalDescription('Pilih petugas untuk dimasukkan ke regu ini. Petugas yang sudah punya regu lain akan dipindahkan.')
                    ->form([
                        Select::make('user_ids')
                            ->label('Petugas')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->options(fn (): array => User::query()
                                ->where('status', true)
                                ->where(function ($query): void {
                                    $query->whereNull('regu_id')
                                        ->orWhere('regu_id', '!=', $this->getOwnerRecord()->getKey());
                                })
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all()),
                    ])
                    ->action(function (array $data): void {
                        $ids = array_filter($data['user_ids'] ?? []);

                        if ($ids === []) {
                            return;
                        }

                        User::query()
                            ->whereIn('id', $ids)
                            ->update(['regu_id' => $this->getOwnerRecord()->getKey()]);

                        Notification::make()
                            ->title('Anggota ditambahkan')
                            ->body(count($ids).' petugas dimasukkan ke '.$this->getOwnerRecord()->name.'.')
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('removeMember')
                    ->label('Keluarkan')
                    ->icon('heroicon-o-user-minus')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Keluarkan Anggota')
                    ->modalDescription('Petugas akan dilepas dari regu ini.')
                    ->action(function (User $record): void {
                        $record->forceFill(['regu_id' => null])->save();

                        Notification::make()
                            ->title('Anggota dikeluarkan')
                            ->success()
                            ->send();
                    }),
            ])
            ->emptyStateHeading('Belum ada anggota')
            ->emptyStateDescription('Tambahkan petugas HSSE ke regu ini.');
    }
}
