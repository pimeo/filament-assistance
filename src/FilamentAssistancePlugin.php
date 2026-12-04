<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Auth;
use Pimeo\FilamentAssistance\Filament\Resources\FaqCategories\FaqCategoryResource;
use Pimeo\FilamentAssistance\Filament\Resources\FaqItems\FaqItemResource;
use Pimeo\FilamentAssistance\Filament\Resources\ReleaseNotes\ReleaseNoteResource;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\SupportTicketResource;
use UnitEnum;

class FilamentAssistancePlugin implements Plugin
{
    use EvaluatesClosures;

    public const ID = 'filament-assistance';

    protected bool|Closure $hasFloatingHub = true;

    protected bool|Closure $hasFaq = true;

    protected bool|Closure $hasReleaseNotes = true;

    protected bool|Closure $hasRecordings = true;

    protected bool|Closure $registersResources = true;

    protected bool|Closure $hasTicketStats = true;

    protected string|Closure|null $brandName = null;

    protected string|Closure|null $helpCenterUrl = null;

    protected string|UnitEnum|Closure|null $navigationGroup = null;

    protected ?int $navigationSort = null;

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(self::ID);

        return $plugin;
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        FilamentAssistance::setPanelId($panel->getId());

        if ($this->evaluate($this->registersResources)) {
            $panel->resources(array_values(array_filter([
                SupportTicketResource::class,
                $this->hasFaq() ? FaqCategoryResource::class : null,
                $this->hasFaq() ? FaqItemResource::class : null,
                $this->hasReleaseNotes() ? ReleaseNoteResource::class : null,
            ])));
        }

        if ($this->evaluate($this->hasFloatingHub)) {
            $panel->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => Auth::check() && FilamentAssistance::access()->canUseAssistance(Auth::user())
                    ? view('filament-assistance::hub-persist')->render()
                    : '',
            );
        }
    }

    public function boot(Panel $panel): void {}

    // ---------------------------------------------------------------- config

    public function floatingHub(bool|Closure $condition = true): static
    {
        $this->hasFloatingHub = $condition;

        return $this;
    }

    public function faq(bool|Closure $condition = true): static
    {
        $this->hasFaq = $condition;

        return $this;
    }

    public function releaseNotes(bool|Closure $condition = true): static
    {
        $this->hasReleaseNotes = $condition;

        return $this;
    }

    public function recordings(bool|Closure $condition = true): static
    {
        $this->hasRecordings = $condition;

        return $this;
    }

    /** Statistics widget shown above the ticket list. */
    public function ticketStats(bool|Closure $condition = true): static
    {
        $this->hasTicketStats = $condition;

        return $this;
    }

    /** Set to false to register the resources yourself (e.g. subclasses). */
    public function resources(bool|Closure $condition = true): static
    {
        $this->registersResources = $condition;

        return $this;
    }

    /** Name shown in the hub header (defaults to the panel brand / app name). */
    public function brandName(string|Closure|null $name): static
    {
        $this->brandName = $name;

        return $this;
    }

    /** External documentation link shown on the hub home & FAQ screens. Null hides it. */
    public function helpCenterUrl(string|Closure|null $url): static
    {
        $this->helpCenterUrl = $url;

        return $this;
    }

    public function navigationGroup(string|UnitEnum|Closure|null $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function navigationSort(?int $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    // --------------------------------------------------------------- getters

    public function hasFaq(): bool
    {
        return (bool) $this->evaluate($this->hasFaq);
    }

    public function hasReleaseNotes(): bool
    {
        return (bool) $this->evaluate($this->hasReleaseNotes);
    }

    public function hasTicketStats(): bool
    {
        return (bool) $this->evaluate($this->hasTicketStats);
    }

    public function hasRecordings(): bool
    {
        return (bool) $this->evaluate($this->hasRecordings);
    }

    public function getBrandName(): string
    {
        return (string) ($this->evaluate($this->brandName) ?? config('app.name'));
    }

    public function getHelpCenterUrl(): ?string
    {
        return $this->evaluate($this->helpCenterUrl);
    }

    public function getNavigationGroup(): string|UnitEnum|null
    {
        return $this->evaluate($this->navigationGroup) ?? __('filament-assistance::assistance.navigation.group');
    }

    public function getNavigationSort(): ?int
    {
        return $this->navigationSort;
    }
}
