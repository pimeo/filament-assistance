<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\FaqItems\Pages;

use Filament\Resources\Pages\CreateRecord;
use Pimeo\FilamentAssistance\Filament\Resources\FaqItems\FaqItemResource;

class CreateFaqItem extends CreateRecord
{
    protected static string $resource = FaqItemResource::class;
}
