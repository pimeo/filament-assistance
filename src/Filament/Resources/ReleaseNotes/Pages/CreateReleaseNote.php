<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\ReleaseNotes\Pages;

use Filament\Resources\Pages\CreateRecord;
use Pimeo\FilamentAssistance\Filament\Resources\ReleaseNotes\ReleaseNoteResource;

class CreateReleaseNote extends CreateRecord
{
    protected static string $resource = ReleaseNoteResource::class;
}
