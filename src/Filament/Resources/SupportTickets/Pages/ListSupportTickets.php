<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Pages;

use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\SupportTicketResource;
use Pimeo\FilamentAssistance\Models\SupportTicket;

class ListSupportTickets extends ListRecords
{
    protected static string $resource = SupportTicketResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $t = fn (string $key): string => __('filament-assistance::assistance.unread.tabs.'.$key);

        return [
            'all' => Tab::make($t('all')),
            'unread' => Tab::make($t('unread'))
                ->icon(Heroicon::OutlinedEnvelope)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->unreadFor(auth()->user()))
                ->badge(fn (): ?int => $this->unreadCount() ?: null)
                ->badgeColor('primary'),
        ];
    }

    private function unreadCount(): int
    {
        /** @var Builder<SupportTicket> $query */
        $query = SupportTicketResource::getEloquentQuery();

        return $query->unreadFor(auth()->user())->count();
    }
}
