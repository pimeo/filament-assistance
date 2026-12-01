<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\FaqItems\Pages;

use Filament\Resources\Pages\ListRecords;
use Pimeo\FilamentAssistance\Filament\Resources\FaqItems\FaqItemResource;

class ListFaqItems extends ListRecords
{
    protected static string $resource = FaqItemResource::class;
}
