<?php

namespace App\Filament\Resources\MenuItems\Pages;

use App\Filament\Resources\MenuItems\MenuItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMenuItems extends ManageRecords
{
    protected static string $resource = MenuItemResource::class;

    protected ?string $subheading = 'Your drinks and their prices. Click a price to change it, or use the switch to hide a drink.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New drink')->modalHeading('Add a new drink')->createAnother(false)];
    }
}
