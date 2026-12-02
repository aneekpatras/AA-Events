<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected ?string $subheading = 'People who can log in to this control panel.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add a person')->modalHeading('Add a staff member or admin')->createAnother(false)];
    }
}
