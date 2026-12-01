<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance;

use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Pimeo\FilamentAssistance\Contracts\AssistanceAccess;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\SupportTicketResource;
use Pimeo\FilamentAssistance\Models\SupportTicket;

/**
 * Static entry point shared by services, mails, views and the Filament plugin.
 */
final class FilamentAssistance
{
    private static ?string $panelId = null;

    public static function access(): AssistanceAccess
    {
        return app(AssistanceAccess::class);
    }

    /**
     * @return class-string<Model&Authenticatable>
     */
    public static function userModel(): string
    {
        return config('filament-assistance.user_model')
            ?? config('auth.providers.users.model')
            ?? 'App\\Models\\User';
    }

    public static function setPanelId(?string $panelId): void
    {
        self::$panelId = $panelId;
    }

    public static function panelId(): ?string
    {
        return config('filament-assistance.panel') ?? self::$panelId;
    }

    public static function plugin(): ?FilamentAssistancePlugin
    {
        $panelId = self::panelId();
        if ($panelId === null) {
            return null;
        }

        $panel = Filament::getPanel($panelId);

        return $panel?->hasPlugin(FilamentAssistancePlugin::ID)
            ? $panel->getPlugin(FilamentAssistancePlugin::ID)
            : null;
    }

    public static function ticketUrl(SupportTicket|int $ticket): ?string
    {
        $panelId = self::panelId();
        if ($panelId === null) {
            return null;
        }

        return SupportTicketResource::getUrl('view', ['record' => $ticket], panel: $panelId);
    }

    public static function attachmentsDisk(): string
    {
        return (string) config('filament-assistance.attachments.disk', 'local');
    }

    public static function maxUploadKb(): int
    {
        return (int) config('filament-assistance.attachments.max_size_kb', 15 * 1024);
    }

    public static function routeName(string $name): string
    {
        return config('filament-assistance.routes.name', 'assistance.').$name;
    }
}
