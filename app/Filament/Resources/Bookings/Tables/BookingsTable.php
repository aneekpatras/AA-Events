<?php

namespace App\Filament\Resources\Bookings\Tables;

use App\Enums\BookingStatus;
use App\Enums\EventType;
use App\Filament\Support\BookingActions;
use App\Models\Booking;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->label('Booking no.')->weight('bold')->searchable()->copyable()->sortable()->visibleFrom('md'),
                TextColumn::make('name')->label('Customer')->searchable()->weight('bold')->description(fn (Booking $r) => $r->phone.' · '.$r->reference)->sortable(),
                TextColumn::make('event_date')->label('Event date')->date('D, d M Y')->sortable(),
                TextColumn::make('event_type')->label('Event')->formatStateUsing(fn (string $state, Booking $r) => $r->eventTypeLabel())->toggleable()->visibleFrom('md'),
                TextColumn::make('area')->label('Area')->toggleable()->searchable()->visibleFrom('lg'),
                TextColumn::make('total_cups')->label('Cups')->alignCenter()->sortable()->visibleFrom('lg'),
                TextColumn::make('has_estimate')->label('Type')->badge()->visibleFrom('md')
                    ->formatStateUsing(fn ($state) => $state ? 'With estimate' : 'Enquiry')->color(fn ($state) => $state ? 'info' : 'warning'),
                TextColumn::make('estimated_total')->label('Estimate')->formatStateUsing(fn ($state) => $state === null ? '-' : 'Rs. '.number_format($state))->sortable()->visibleFrom('md'),
                TextColumn::make('advance_amount')->label('Advance requested')->visibleFrom('lg')->toggleable()
                    ->formatStateUsing(fn ($state, Booking $r) => $state === null ? '-' : 'Rs. '.number_format($state).($r->advance_received ? ' (received)' : ''))
                    ->color(fn (Booking $r) => $r->advance_received ? 'success' : null),
                TextColumn::make('status')->label('Status')->badge()->sortable(),
                TextColumn::make('customer_confirmed_at')->label('Customer confirmed')->badge()->sortable()->toggleable()
                    ->formatStateUsing(fn ($state) => $state ? 'Yes, '.\Illuminate\Support\Carbon::parse($state)->format('d M, h:i A') : 'Not yet')
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
                TextColumn::make('created_at')->label('Received')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->searchPlaceholder('Search name, phone, booking no. or venue…')
            ->searchable()
            ->filters([
                SelectFilter::make('status')->label('Status')->multiple()->options(collect(BookingStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])->all()),
                \Filament\Tables\Filters\TernaryFilter::make('customer_confirmed_at')->label('Customer confirmed')->nullable()
                    ->placeholder('All bookings')->trueLabel('Customer has confirmed')->falseLabel('Not confirmed yet'),
                \Filament\Tables\Filters\TernaryFilter::make('has_estimate')->label('Enquiry or estimate')
                    ->placeholder('All bookings')->trueLabel('With estimate')->falseLabel('Enquiries (no drinks)'),
                \Filament\Tables\Filters\TernaryFilter::make('advance_received')->label('Advance received')
                    ->placeholder('All bookings')->trueLabel('Advance received')->falseLabel('Advance not received yet')
                    ->queries(true: fn (Builder $q) => $q->where('advance_received', true),
                        false: fn (Builder $q) => $q->where('advance_received', false)->whereNotNull('advance_amount')),
                SelectFilter::make('event_type')->label('Event type')->options(EventType::options()),
                Filter::make('event_date')->label('Event date')
                    ->schema([
                        DatePicker::make('from')->label('Events from')->helperText('Leave empty to see all dates.'),
                        DatePicker::make('until')->label('Events until'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('event_date', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('event_date', '<=', $d))),
            ])
            ->recordActions([
                BookingActions::setPrice()->button(),
                BookingActions::confirm()->button(),
                ViewAction::make()->label('Open')->icon(Heroicon::OutlinedEye)->button()->color('gray'),
                ActionGroup::make([
                    BookingActions::whatsapp(),
                    BookingActions::emailPayment(),
                    BookingActions::complete(),
                    BookingActions::cancel(),
                    EditAction::make()->label('Edit details'),
                ])->label('More')->icon(Heroicon::OutlinedEllipsisVertical)->button()->color('gray'),
            ])
            ->recordActionsPosition(\Filament\Tables\Enums\RecordActionsPosition::BeforeCells) // buttons first, so they are visible on a phone without scrolling
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading('No bookings yet')
            ->emptyStateDescription('When someone books an event on your website, it will appear here. You will also get an email.')
            ->paginated([10, 25, 50]);
    }
}
