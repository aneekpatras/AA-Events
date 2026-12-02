<?php

namespace App\Filament\Resources\DiscountTiers\Pages;

use App\Filament\Resources\DiscountTiers\DiscountTierResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDiscountTiers extends ManageRecords
{
    protected static string $resource = DiscountTierResource::class;

    protected ?string $subheading = 'Discounts for big orders. They are applied automatically in the customer\'s price estimate.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New discount')->modalHeading('Add a bulk discount')->createAnother(false)];
    }
}
