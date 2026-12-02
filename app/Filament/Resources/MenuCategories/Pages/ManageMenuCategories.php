<?php

namespace App\Filament\Resources\MenuCategories\Pages;

use App\Filament\Resources\MenuCategories\MenuCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMenuCategories extends ManageRecords
{
    protected static string $resource = MenuCategoryResource::class;

    protected ?string $subheading = 'Groups organise the menu, for example "Coffee & Tea". Drag to change the order.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New group')->modalHeading('Add a new menu group')->createAnother(false)];
    }
}
