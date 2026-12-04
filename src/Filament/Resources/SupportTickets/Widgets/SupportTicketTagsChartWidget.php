<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Widgets;

use Filament\Support\Facades\FilamentColor;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Number;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\SupportTicketResource;
use Pimeo\FilamentAssistance\Services\SupportTicketStatistics;
use Pimeo\FilamentAssistance\Support\SupportTicketTags;

/**
 * Share of tickets per tag (horizontal bars, in %). A ticket may hold several
 * tags, so bars are not meant to add up to 100 %.
 */
class SupportTicketTagsChartWidget extends ChartWidget
{
    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = null;

    public ?string $filter = 'all';

    /** @var array{total: int, tags: array<string, array{count: int, percent: float}>, untagged: array{count: int, percent: float}}|null */
    private ?array $shares = null;

    public static function canView(): bool
    {
        return SupportTicketTags::options() !== [];
    }

    public function getHeading(): string
    {
        return __('filament-assistance::assistance.stats.tags.heading');
    }

    public function getDescription(): string
    {
        return trans_choice('filament-assistance::assistance.stats.tags.description', $this->shares()['total'], [
            'count' => $this->shares()['total'],
        ]);
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, string>
     */
    protected function getFilters(): array
    {
        return [
            'all' => __('filament-assistance::assistance.stats.tags.filters.all'),
            'active' => __('filament-assistance::assistance.stats.tags.filters.active'),
            'closed' => __('filament-assistance::assistance.stats.tags.filters.closed'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $shares = $this->shares();
        $labels = [];
        $values = [];
        $colors = [];

        foreach ($shares['tags'] as $tag => $share) {
            $labels[] = $this->label(SupportTicketTags::label($tag), $share);
            $values[] = $share['percent'];
            $colors[] = $this->color(SupportTicketTags::color($tag));
        }

        $labels[] = $this->label(__('filament-assistance::assistance.stats.tags.untagged'), $shares['untagged']);
        $values[] = $shares['untagged']['percent'];
        $colors[] = $this->color('gray');

        return [
            'labels' => $labels,
            'datasets' => [[
                'label' => __('filament-assistance::assistance.stats.tags.dataset'),
                'data' => $values,
                'backgroundColor' => $colors,
                'borderColor' => $colors,
                'borderRadius' => 4,
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => ['min' => 0, 'max' => 100, 'ticks' => ['stepSize' => 25]],
            ],
        ];
    }

    /**
     * @param  array{count: int, percent: float}  $share
     */
    private function label(string $name, array $share): string
    {
        return sprintf(
            '%s — %s (%d)',
            $name,
            Number::percentage($share['percent'], maxPrecision: 1, locale: app()->getLocale()),
            $share['count'],
        );
    }

    private function color(string $name): string
    {
        return FilamentColor::getColor($name)[500] ?? FilamentColor::getColor('gray')[500] ?? '#9ca3af';
    }

    /**
     * @return array{total: int, tags: array<string, array{count: int, percent: float}>, untagged: array{count: int, percent: float}}
     */
    private function shares(): array
    {
        $scope = in_array($this->filter, ['active', 'closed'], true) ? $this->filter : 'all';

        return $this->shares ??= SupportTicketStatistics::for(SupportTicketResource::getEloquentQuery())->tagShares($scope);
    }

    public function updatedFilter(): void
    {
        $this->shares = null;
    }
}
