<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance;

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Pimeo\FilamentAssistance\Console\PurgeAttachmentsCommand;
use Pimeo\FilamentAssistance\Contracts\AssistanceAccess;
use Pimeo\FilamentAssistance\Livewire\AssistanceHub;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Policies\SupportMessagePolicy;
use Pimeo\FilamentAssistance\Policies\SupportTicketPolicy;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentAssistanceServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-assistance';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations()
            ->hasRoutes('web')
            ->hasMigrations([
                'create_filament_assistance_tables',
                'create_support_ticket_reads_table',
                'add_tags_and_rich_messages_to_support_tables',
                'add_closed_at_to_support_tickets_table',
            ])
            ->hasCommand(PurgeAttachmentsCommand::class)
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->publishConfigFile()
                    ->publishMigrations()
                    ->askToRunMigrations();
            });
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(AssistanceAccess::class, fn ($app) => $app->make(
            config('filament-assistance.access') ?? Access\RoleAttributeAccess::class
        ));
    }

    public function packageBooted(): void
    {
        Gate::policy(SupportTicket::class, SupportTicketPolicy::class);
        Gate::policy(SupportMessage::class, SupportMessagePolicy::class);

        Livewire::component('filament-assistance-hub', AssistanceHub::class);
    }
}
