<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

/** Only the owner sees this: add staff members and set their passwords. */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Staff & admins';

    protected static ?string $modelLabel = 'person';

    protected static ?string $pluralModelLabel = 'staff & admins';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Name')->required()->maxLength(100),
            TextInput::make('email')->label('Email (used to log in)')->email()->required()->unique(ignoreRecord: true)
                ->helperText('The 6-digit login code is sent to this email, so it must be a real inbox this person can open.'),
            Select::make('role')->label('What can this person do?')->required()->native(false)->default(UserRole::Staff->value)
                ->options(collect(UserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all())
                ->helperText('Staff can look at bookings, change their status and edit content, but cannot delete anything or change Settings.'),
            TextInput::make('password')->label('Password')->password()->revealable()
                ->required(fn (string $operation) => $operation === 'create')->minLength(10)
                ->dehydrated(fn ($state) => filled($state))->dehydrateStateUsing(fn ($state) => Hash::make($state))
                ->helperText(fn (string $operation) => $operation === 'create' ? 'At least 10 letters or numbers.' : 'Leave empty to keep the current password.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->weight('bold')->searchable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('role')->label('Role')->badge()->formatStateUsing(fn ($state) => $state instanceof UserRole ? ($state === UserRole::SuperAdmin ? 'Owner' : 'Staff') : $state)
                    ->color(fn ($state) => $state === UserRole::SuperAdmin ? 'primary' : 'gray'),
            ])
            ->recordActions([EditAction::make()->button()->color('gray'), DeleteAction::make()])
            ->emptyStateHeading('No people yet');
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
