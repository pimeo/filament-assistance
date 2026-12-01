<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Concerns;

use Pimeo\FilamentAssistance\FilamentAssistance;

trait ManagedByContentManagers
{
    public static function canAccess(): bool
    {
        return FilamentAssistance::access()->canManageContent(auth()->user());
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }
}
