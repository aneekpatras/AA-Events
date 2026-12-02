<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Enums\BookingStatus;
use App\Enums\EventType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Status and private notes')->columns(2)->schema([
                Select::make('status')->label('Status')->required()->native(false)
                    ->options(collect(BookingStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])->all())
                    ->helperText('Choosing "Confirmed" or "Cancelled" sends an email to the customer when you save.'),
                Textarea::make('internal_notes')->label('Your private notes')->rows(3)
                    ->helperText('Only you and your staff can see this. Example: "Advance paid Rs. 5,000 on 3 Dec."'),
            ]),
            Section::make('Advance payment')->columns(3)->schema([
                Toggle::make('advance_received')->label('Advance received')->inline(false)
                    ->helperText('Switch on when the customer has paid the advance. This does not change the booking status.'),
                DatePicker::make('advance_received_at')->label('Date received')->helperText('Optional.'),
                TextInput::make('advance_note')->label('Note about the payment')->maxLength(200)->helperText('Example: "JazzCash, receipt on WhatsApp".'),
            ]),
            Section::make('Customer')->columns(3)->schema([
                TextInput::make('name')->label('Name')->required()->minLength(2)->maxLength(60)
                    ->rule(fn (?\Illuminate\Database\Eloquent\Model $record) => \App\Rules\Fields::onlyIfChanged($record, 'name', new class implements \Illuminate\Contracts\Validation\ValidationRule {
                        public function validate(string $attribute, mixed $value, \Closure $fail): void
                        {
                            if (! preg_match(\App\Rules\Fields::NAME_REGEX, (string) $value)) {
                                $fail('The name can only have letters, spaces, dots, apostrophes and hyphens.');
                            }
                        }
                    })),
                TextInput::make('phone')->label('Phone / WhatsApp')->required()->maxLength(25)->helperText('Mobile number, for example 03011234567 (saved in this format).')
                    ->rule(fn (?\Illuminate\Database\Eloquent\Model $record) => \App\Rules\Fields::onlyIfChanged($record, 'phone', new \App\Rules\PakistaniPhone))
                    ->dehydrateStateUsing(fn ($state) => \App\Rules\PakistaniPhone::normalize((string) $state) ?: $state),
                TextInput::make('email')->label('Email')->email()->maxLength(100)->helperText('Optional. Emails are sent only when this is filled in.'),
            ]),
            Section::make('Event')->columns(3)->schema([
                DatePicker::make('event_date')->label('Event date')->required(),
                Select::make('event_type')->label('Event type')->options(EventType::options())->required()->native(false),
                TextInput::make('event_type_other')->label('If "Other", what kind?')->maxLength(60),
                TextInput::make('area')->label('Area')->required()->maxLength(60),
                TextInput::make('venue')->label('Venue / address')->required()->maxLength(200)->columnSpan(2),
                TextInput::make('guests')->label('Guests')->numeric()->integer()->minValue(1)->maxValue(50000)->required(),
                Textarea::make('notes')->label('Customer\'s notes')->rows(3)->columnSpan(2)
                    ->helperText('What the customer wrote on the form. The drinks list and price cannot be changed here: talk to the customer on WhatsApp.'),
            ]),
        ]);
    }
}
