<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\FaqCategories\Pages;

use Filament\Resources\Pages\CreateRecord;
use Pimeo\FilamentAssistance\Filament\Resources\FaqCategories\FaqCategoryResource;

class CreateFaqCategory extends CreateRecord
{
    protected static string $resource = FaqCategoryResource::class;
}
