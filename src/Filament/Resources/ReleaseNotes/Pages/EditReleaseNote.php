<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\ReleaseNotes\Pages;

use Filament\Resources\Pages\EditRecord;
use Pimeo\FilamentAssistance\Filament\Resources\ReleaseNotes\ReleaseNoteResource;

class EditReleaseNote extends EditRecord
{
    protected static string $resource = ReleaseNoteResource::class;
}
