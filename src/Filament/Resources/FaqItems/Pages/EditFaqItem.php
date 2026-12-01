<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\FaqItems\Pages;

use Filament\Resources\Pages\EditRecord;
use Pimeo\FilamentAssistance\Filament\Resources\FaqItems\FaqItemResource;

class EditFaqItem extends EditRecord
{
    protected static string $resource = FaqItemResource::class;
}
