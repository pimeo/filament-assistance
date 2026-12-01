<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\FaqCategories\Pages;

use Filament\Resources\Pages\EditRecord;
use Pimeo\FilamentAssistance\Filament\Resources\FaqCategories\FaqCategoryResource;

class EditFaqCategory extends EditRecord
{
    protected static string $resource = FaqCategoryResource::class;
}
