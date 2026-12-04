<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Pages;

use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\SupportTicketResource;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Widgets\SupportTicketStatsWidget;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Widgets\SupportTicketTagsChartWidget;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Services\SupportTicketStatistics;

class ListSupportTickets extends ListRecords
{
    protected static string $resource = SupportTicketResource::class;

    /** Per-request cache shared by every tab badge (one grouped query). */
    private ?SupportTicketStatistics $statistics = null;

    /**
     * "all" lists every ticket still in progress (closed ones live in their own tab).
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $t = fn (string $key): string => __('filament-assistance::assistance.unread.tabs.'.$key);

        $tabs = [
            'all' => Tab::make($t('all'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->active())
                ->badge(fn (): int => $this->statistics()->activeCount())
                ->badgeColor('gray'),
            'unread' => Tab::make($t('unread'))
                ->icon(Heroicon::OutlinedEnvelope)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->unreadFor(auth()->user()))
                ->badge(fn (): ?int => $this->unreadCount() ?: null)
                ->badgeColor('primary'),
        ];

        foreach (SupportTicketStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withStatus($status))
                ->badge(fn (): int => $this->statistics()->count($status))
                ->badgeColor($status->getColor());
        }

        return $tabs;
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return (SupportTicketResource::assistancePlugin()?->hasTicketStats() ?? true)
            ? [SupportTicketStatsWidget::class, SupportTicketTagsChartWidget::class]
            : [];
    }

    private function statistics(): SupportTicketStatistics
    {
        return $this->statistics ??= SupportTicketStatistics::for(SupportTicketResource::getEloquentQuery());
    }

    private function unreadCount(): int
    {
        /** @var Builder<SupportTicket> $query */
        $query = SupportTicketResource::getEloquentQuery();

        return $query->unreadFor(auth()->user())->count();
    }
}
