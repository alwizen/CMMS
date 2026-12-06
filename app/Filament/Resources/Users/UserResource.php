<?php

namespace App\Filament\Resources\Users;

use App\Filament\Concerns\GloballySearchable;
use App\Filament\Concerns\SoftDeletableResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Support\SoftDeleteActions;
use App\Models\Regu;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    use GloballySearchable;
    use SoftDeletableResource;

    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'Pengguna';

    protected static string|UnitEnum|null $navigationGroup = 'User & Permission';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true),
                DateTimePicker::make('email_verified_at'),
                TextInput::make('employee_number'),
                TextInput::make('phone')
                    ->tel(),
                Select::make('fungsi')
                    ->label('Fungsi')
                    ->options(User::FUNGSI)
                    ->nullable()
                    ->searchable()
                    ->placeholder('Pilih fungsi'),
                Select::make('regu_id')
                    ->label('Regu (HSSE)')
                    ->options(fn (): array => Regu::options())
                    ->nullable()
                    ->searchable()
                    ->placeholder('Pilih regu')
                    ->helperText('Khusus petugas HSSE. Semua anggota regu boleh mengisi checklist equipment regu.'),
                Toggle::make('status')
                    ->required(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name'),
                TextEntry::make('email')
                    ->label('Email address'),
                TextEntry::make('email_verified_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('employee_number')
                    ->placeholder('-'),
                TextEntry::make('phone')
                    ->placeholder('-'),
                TextEntry::make('fungsi')
                    ->placeholder('-'),
                TextEntry::make('regu.name')
                    ->label('Regu')
                    ->placeholder('-'),
                IconEntry::make('status')
                    ->boolean(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->paginated([25, 50])
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('roles.name')
                    ->searchable()
                    ->badge()
                    // ->icon('heroicon-o-shield-check')
                    ->grow(false),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('employee_number')
                    ->searchable(),
                TextColumn::make('phone')
                    ->searchable(),
                TextColumn::make('fungsi')
                    ->label('Fungsi')
                    ->badge()
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('regu.name')
                    ->label('Regu')
                    ->badge()
                    ->placeholder('-')
                    ->sortable(),
                IconColumn::make('status')
                    ->boolean(),
            ])
            ->filters([
                SoftDeleteActions::trashedFilter(),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('SetRole')
                        ->icon('heroicon-m-adjustments-vertical')
                        ->schema([
                            Select::make('role')
                                ->relationship('roles', 'name')
                                // ->multiple()
                                ->required()
                                ->searchable()
                                ->preload()
                                ->optionsLimit(10)
                                ->getOptionLabelFromRecordUsing(fn ($record) => $record->name),
                        ]),
                    ViewAction::make(),
                    EditAction::make(),
                    ...SoftDeleteActions::recordActions(),
                ])
                    ->icon('heroicon-o-adjustments-horizontal'),
            ])
            ->toolbarActions([
                ...SoftDeleteActions::toolbarActions(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
