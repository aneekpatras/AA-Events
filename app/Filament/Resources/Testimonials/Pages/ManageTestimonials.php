<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTestimonials extends ManageRecords
{
    protected static string $resource = TestimonialResource::class;

    protected ?string $subheading = 'What happy customers say about you. Shown on your home page.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New review')->modalHeading('Add a customer review')->createAnother(false)];
    }
}
