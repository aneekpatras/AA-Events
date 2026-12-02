<?php

namespace App\Filament\Resources\PaymentAccounts\Pages;

use App\Filament\Resources\PaymentAccounts\PaymentAccountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePaymentAccounts extends ManageRecords
{
    protected static string $resource = PaymentAccountResource::class;

    protected ?string $subheading = 'The accounts customers can send the advance to. Drag to reorder, switch off to hide. Replace any "DUMMY" sample before you go live.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New account')->modalHeading('Add a payment account')->createAnother(false)
            ->mutateDataUsing(fn (array $data) => $data + ['sort_order' => (int) \App\Models\PaymentAccount::max('sort_order') + 1])];
    }
}
