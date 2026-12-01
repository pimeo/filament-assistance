<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Concerns;

use Filament\Facades\Filament;
use Pimeo\FilamentAssistance\FilamentAssistancePlugin;
use UnitEnum;

trait BelongsToAssistancePlugin
{
    public static function assistancePlugin(): ?FilamentAssistancePlugin
    {
        $panel = Filament::getCurrentPanel();

        return $panel?->hasPlugin(FilamentAssistancePlugin::ID)
            ? $panel->getPlugin(FilamentAssistancePlugin::ID)
            : null;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return static::assistancePlugin()?->getNavigationGroup()
            ?? __('filament-assistance::assistance.navigation.group');
    }

    public static function getNavigationSort(): ?int
    {
        $base = static::assistancePlugin()?->getNavigationSort();

        return $base === null ? static::$navigationSort : $base + (int) static::$navigationSort;
    }
}
