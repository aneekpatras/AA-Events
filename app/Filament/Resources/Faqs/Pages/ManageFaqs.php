<?php

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Resources\Faqs\FaqResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFaqs extends ManageRecords
{
    protected static string $resource = FaqResource::class;

    protected ?string $subheading = 'Questions customers often ask. Shown on your home page. Drag to change the order.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New question')->modalHeading('Add a question and answer')->createAnother(false)];
    }
}
