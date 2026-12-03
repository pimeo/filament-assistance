<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Support;

use Illuminate\Support\Str;

/**
 * Ticket tags, configured in filament-assistance.tags (key => Filament color).
 */
final class SupportTicketTags
{
    /**
     * @return array<string, string> key => label
     */
    public static function options(): array
    {
        return collect(array_keys(self::colors()))
            ->mapWithKeys(fn (string $key): array => [$key => self::label($key)])
            ->all();
    }

    public static function label(string $key): string
    {
        $translationKey = 'filament-assistance::assistance.tags.'.$key;
        $label = __($translationKey);

        return $label === $translationKey ? Str::headline($key) : $label;
    }

    public static function color(string $key): string
    {
        return self::colors()[$key] ?? 'gray';
    }

    /**
     * Keeps known tags only, in configuration order, without duplicates.
     *
     * @param  iterable<mixed>|null  $tags
     * @return list<string>
     */
    public static function normalize(?iterable $tags): array
    {
        $given = collect($tags ?? [])->map(fn (mixed $tag): string => (string) $tag)->all();

        return array_values(array_filter(array_keys(self::colors()), fn (string $key): bool => in_array($key, $given, true)));
    }

    /**
     * @return array<string, string>
     */
    private static function colors(): array
    {
        return array_map('strval', (array) config('filament-assistance.tags', []));
    }
}
