<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\FaqCategories\Pages;

use Filament\Resources\Pages\ListRecords;
use Pimeo\FilamentAssistance\Filament\Resources\FaqCategories\FaqCategoryResource;

class ListFaqCategories extends ListRecords
{
    protected static string $resource = FaqCategoryResource::class;
}
