<?php

namespace App\Filament\Resources\PaymentAccounts;

use App\Filament\Resources\PaymentAccounts\Pages\ManagePaymentAccounts;
use App\Models\PaymentAccount;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Where customers send the advance. Shown on the thank-you page and in emails (only when drinks were chosen). */
class PaymentAccountResource extends Resource
{
    protected static ?string $model = PaymentAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Payment accounts';

    protected static ?string $modelLabel = 'payment account';

    protected static ?string $pluralModelLabel = 'payment accounts';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->label('Kind of account')->options(PaymentAccount::TYPES)->required()->native(false)->default('bank')
                ->helperText('Bank account, JazzCash, Easypaisa or something else.'),
            TextInput::make('bank_name')->label('Bank or wallet name')->required()->maxLength(80)->helperText('Example: Meezan Bank, JazzCash.'),
            TextInput::make('account_title')->label('Account title (name on the account)')->required()->maxLength(120)->helperText('The name the customer will see when they send money.'),
            TextInput::make('account_number')->label('Account or mobile number')->required()->maxLength(60)->helperText('Customers get a Copy button for this number.'),
            TextInput::make('iban')->label('IBAN (optional)')->maxLength(40)->helperText('Leave empty if you do not use one.'),
            FileUpload::make('qr_path')->label('QR code picture (optional)')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->disk('public')->directory('payments')->visibility('public')->maxSize(5120)
                ->helperText('JPG, PNG or WebP. Customers can tap it to make it bigger.'),
            Toggle::make('is_active')->label('Show this account to customers')->default(true)->helperText('Switch off to hide it without deleting it.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')->defaultSort('sort_order')
            ->columns([
                TextColumn::make('bank_name')->label('Account')->weight('bold')->description(fn (PaymentAccount $r) => $r->typeLabel().' · '.$r->account_number),
                TextColumn::make('account_title')->label('Account title')->wrap()
                    ->color(fn (PaymentAccount $r) => $r->isDummy() ? 'danger' : null)
                    ->description(fn (PaymentAccount $r) => $r->isDummy() ? 'Sample details: replace them before launch.' : null),
                ImageColumn::make('qr_path')->label('QR')->disk('public')->height(40),
                ToggleColumn::make('is_active')->label('Shown'),
            ])
            ->recordActions([EditAction::make()->button()->color('gray'), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->emptyStateIcon(Heroicon::OutlinedBuildingLibrary)
            ->emptyStateHeading('No payment accounts yet')
            ->emptyStateDescription('Press "New account" so customers know where to send the advance. Drag the rows to change the order.');
    }

    public static function getPages(): array
    {
        return ['index' => ManagePaymentAccounts::route('/')];
    }
}
