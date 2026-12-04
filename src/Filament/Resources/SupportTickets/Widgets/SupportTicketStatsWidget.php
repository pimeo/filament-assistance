<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Widgets;

use Carbon\CarbonInterval;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\SupportTicketResource;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Services\SupportTicketStatistics;
use Pimeo\FilamentAssistance\Support\SupportTicketTags;

/**
 * Figures over the tickets the current user may see (all tickets for agents,
 * their own tickets otherwise), independent of the active tab and filters.
 */
class SupportTicketStatsWidget extends StatsOverviewWidget
{
    /** Window, in days, of the "new tickets" figure and its sparkline. */
    public const RECENT_DAYS = 7;

    /** Not-closed tickets without activity for this many days are flagged. */
    public const INACTIVE_DAYS = 7;

    /** Window, in days, of the average first response time. */
    public const RESPONSE_WINDOW_DAYS = 30;

    /** Tag counted by the "bugs" figure, when configured. */
    public const BUG_TAG = 'bug';

    protected ?string $pollingInterval = '60s';

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $stats = SupportTicketStatistics::for(SupportTicketResource::getEloquentQuery());
        $isAgent = FilamentAssistance::access()->isAgent(auth()->user());
        $t = fn (string $key, array $replace = []): string => __('filament-assistance::assistance.stats.'.$key, $replace);

        return array_values(array_filter([
            $this->statusStat($stats, SupportTicketStatus::Open, Heroicon::OutlinedInboxArrowDown),
            $this->statusStat($stats, SupportTicketStatus::Pending, Heroicon::OutlinedClock),
            $this->statusStat($stats, SupportTicketStatus::AwaitingCustomer, Heroicon::OutlinedChatBubbleLeftEllipsis),

            Stat::make($t('to_close'), Number::format($stats->activeCount()))
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->description($isAgent
                    ? $t('to_close_unassigned', ['count' => $stats->unassignedActiveCount()])
                    : $t('to_close_description'))
                ->descriptionIcon($isAgent ? Heroicon::OutlinedUserMinus : null)
                ->color($stats->activeCount() > 0 ? 'primary' : 'success'),

            $this->closedRateStat($stats),
            $this->recentStat($stats),
            $this->closedRecentlyStat($stats),
            $this->firstResponseStat($stats),
            $this->resolutionStat($stats),

            Stat::make($t('unanswered'), Number::format($unanswered = $stats->unansweredActiveCount()))
                ->icon(Heroicon::OutlinedChatBubbleOvalLeft)
                ->description($t('unanswered_description'))
                ->color($unanswered > 0 ? 'danger' : 'success'),

            Stat::make($t('inactive', ['days' => self::INACTIVE_DAYS]), Number::format($inactive = $stats->inactiveActiveCount(self::INACTIVE_DAYS)))
                ->icon(Heroicon::OutlinedPauseCircle)
                ->description($t('inactive_description'))
                ->color($inactive > 0 ? 'warning' : 'success'),

            $this->bugStat($stats),
        ]));
    }

    private function statusStat(SupportTicketStatistics $stats, SupportTicketStatus $status, Heroicon $icon): Stat
    {
        return Stat::make($status->getLabel(), Number::format($stats->count($status)))
            ->icon($icon)
            ->description(__('filament-assistance::assistance.stats.status_description.'.$status->value))
            ->color($status->getColor());
    }

    private function closedRateStat(SupportTicketStatistics $stats): Stat
    {
        $rate = $stats->closedRate();

        return Stat::make(
            __('filament-assistance::assistance.stats.closed_rate'),
            $rate === null ? '—' : Number::percentage($rate, maxPrecision: 1, locale: app()->getLocale()),
        )
            ->icon(Heroicon::OutlinedCheckCircle)
            ->description(__('filament-assistance::assistance.stats.closed_rate_description', [
                'closed' => $stats->count(SupportTicketStatus::Closed),
                'total' => $stats->total(),
            ]))
            ->color(match (true) {
                $rate === null => 'gray',
                $rate >= 75 => 'success',
                $rate >= 40 => 'warning',
                default => 'danger',
            });
    }

    private function recentStat(SupportTicketStatistics $stats): Stat
    {
        $perDay = $stats->createdPerDay(self::RECENT_DAYS);
        $current = array_sum($perDay);
        $diff = $current - $stats->createdInPreviousDays(self::RECENT_DAYS);

        return Stat::make(__('filament-assistance::assistance.stats.recent', ['days' => self::RECENT_DAYS]), Number::format($current))
            ->icon(Heroicon::OutlinedSparkles)
            ->description(__('filament-assistance::assistance.stats.recent_trend', [
                'diff' => ($diff > 0 ? '+' : '').$diff,
                'days' => self::RECENT_DAYS,
            ]))
            ->descriptionIcon(match (true) {
                $diff > 0 => Heroicon::ArrowTrendingUp,
                $diff < 0 => Heroicon::ArrowTrendingDown,
                default => Heroicon::Minus,
            })
            // More incoming tickets is bad news for the backlog.
            ->descriptionColor(match (true) {
                $diff > 0 => 'danger',
                $diff < 0 => 'success',
                default => 'gray',
            })
            ->chart($perDay)
            ->chartColor('primary');
    }

    private function closedRecentlyStat(SupportTicketStatistics $stats): Stat
    {
        $perDay = $stats->closedPerDay(self::RECENT_DAYS);
        $closed = array_sum($perDay);
        // Net flow: positive when the backlog shrinks.
        $net = $closed - $stats->createdInLastDays(self::RECENT_DAYS);

        return Stat::make(__('filament-assistance::assistance.stats.closed_recently', ['days' => self::RECENT_DAYS]), Number::format($closed))
            ->icon(Heroicon::OutlinedArchiveBox)
            ->description(__('filament-assistance::assistance.stats.closed_recently_net', ['net' => ($net > 0 ? '+' : '').$net]))
            ->descriptionIcon(match (true) {
                $net > 0 => Heroicon::ArrowTrendingDown,
                $net < 0 => Heroicon::ArrowTrendingUp,
                default => Heroicon::Minus,
            })
            ->descriptionColor(match (true) {
                $net > 0 => 'success',
                $net < 0 => 'danger',
                default => 'gray',
            })
            ->chart($perDay)
            ->chartColor('success');
    }

    private function resolutionStat(SupportTicketStatistics $stats): Stat
    {
        ['seconds' => $seconds, 'count' => $count] = $stats->averageResolution(self::RESPONSE_WINDOW_DAYS);

        return Stat::make(
            __('filament-assistance::assistance.stats.resolution'),
            $seconds === null ? '—' : $this->formatDuration($seconds),
        )
            ->icon(Heroicon::OutlinedFlag)
            ->description($count === 0
                ? __('filament-assistance::assistance.stats.resolution_none', ['days' => self::RESPONSE_WINDOW_DAYS])
                : trans_choice('filament-assistance::assistance.stats.resolution_description', $count, [
                    'count' => $count,
                    'days' => self::RESPONSE_WINDOW_DAYS,
                ]))
            ->color(match (true) {
                $seconds === null => 'gray',
                $seconds <= 2 * 86400 => 'success',
                $seconds <= 7 * 86400 => 'warning',
                default => 'danger',
            });
    }

    private function firstResponseStat(SupportTicketStatistics $stats): Stat
    {
        ['seconds' => $seconds, 'count' => $count] = $stats->averageFirstResponse(self::RESPONSE_WINDOW_DAYS);

        return Stat::make(
            __('filament-assistance::assistance.stats.first_response'),
            $seconds === null ? '—' : $this->formatDuration($seconds),
        )
            ->icon(Heroicon::OutlinedBolt)
            ->description($count === 0
                ? __('filament-assistance::assistance.stats.first_response_none', ['days' => self::RESPONSE_WINDOW_DAYS])
                : trans_choice('filament-assistance::assistance.stats.first_response_description', $count, [
                    'count' => $count,
                    'days' => self::RESPONSE_WINDOW_DAYS,
                ]))
            ->color(match (true) {
                $seconds === null => 'gray',
                $seconds <= 4 * 3600 => 'success',
                $seconds <= 24 * 3600 => 'warning',
                default => 'danger',
            });
    }

    private function bugStat(SupportTicketStatistics $stats): ?Stat
    {
        if (! array_key_exists(self::BUG_TAG, SupportTicketTags::options())) {
            return null;
        }

        $count = $stats->activeCountWithTag(self::BUG_TAG);

        return Stat::make(__('filament-assistance::assistance.stats.bugs'), Number::format($count))
            ->icon(Heroicon::OutlinedBugAnt)
            ->description(__('filament-assistance::assistance.stats.bugs_description', ['tag' => SupportTicketTags::label(self::BUG_TAG)]))
            ->color($count > 0 ? 'danger' : 'success');
    }

    private function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return __('filament-assistance::assistance.stats.less_than_a_minute');
        }

        return CarbonInterval::seconds($seconds)
            ->cascade()
            ->locale(app()->getLocale())
            ->forHumans(['short' => true, 'parts' => 2]);
    }
}
