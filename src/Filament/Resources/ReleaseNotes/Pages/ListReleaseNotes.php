<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\ReleaseNotes\Pages;

use Filament\Resources\Pages\ListRecords;
use Pimeo\FilamentAssistance\Filament\Resources\ReleaseNotes\ReleaseNoteResource;

class ListReleaseNotes extends ListRecords
{
    protected static string $resource = ReleaseNoteResource::class;
}
